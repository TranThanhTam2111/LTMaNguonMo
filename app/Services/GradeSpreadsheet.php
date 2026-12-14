<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\StudentGrade;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class GradeSpreadsheet
{
    private const GRADE_SHEET = 'Bảng điểm';
    private const INSTRUCTIONS_SHEET = 'Hướng dẫn';

    private const COLUMNS = ['Mã SV', 'Họ và tên đệm', 'Tên', ...StudentGrade::COMPONENTS];

    public function template(Schedule $schedule, string $semester, Collection $students): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(self::GRADE_SHEET);
        foreach ([...$this->metadata($schedule, $semester), 'Hệ(5,5)'] as $index => $value) {
            $sheet->setCellValueExplicit([1 + $index, 1], $value, DataType::TYPE_STRING);
        }
        $sheet->fromArray(array_values(self::COLUMNS), null, 'A2');
        $sheet->getStyle('A1:F2')->getFont()->setBold(true);
        foreach ($students->values() as $index => $student) {
            $row = $index + 3;
            $sheet->setCellValueExplicit('A'.$row, $student->student_code, DataType::TYPE_STRING);
            $names = preg_split('/\s+/u', trim($student->user->name), -1, PREG_SPLIT_NO_EMPTY);
            $givenName = array_pop($names) ?? '';
            $sheet->setCellValueExplicit('B'.$row, implode(' ', $names), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C'.$row, $givenName, DataType::TYPE_STRING);
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:F{$row}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('FDEADA');
            }
        }
        foreach (['A' => 18, 'B' => 26, 'C' => 16, 'D' => 23, 'E' => 20, 'F' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('D3');

        return response()->streamDownload(function () use ($book): void {
            try {
                (new XlsxWriter($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'bang-diem-lop-'.$schedule->id.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function read(string $path, Schedule $schedule, string $semester, Collection $students): array
    {
        $this->checkArchive($path);
        $reader = (new Xlsx)->setReadDataOnly(true)->setReadEmptyCells(false);
        try {
            $info = array_column($reader->listWorksheetInfo($path), null, 'worksheetName');
            $grades = $info[self::GRADE_SHEET] ?? null;
            if ($grades === null || array_diff(array_keys($info), [self::GRADE_SHEET, self::INSTRUCTIONS_SHEET]) !== []
                || $grades['totalRows'] > max(1000, $students->count()) + 2 || $grades['totalColumns'] > 9) {
                $this->invalid(['File phải có tab Bảng điểm đúng mẫu. Có thể giữ tab Hướng dẫn.']);
            }
            $book = $reader->setLoadSheetsOnly(self::GRADE_SHEET)->load($path);
        } catch (SpreadsheetException) {
            $this->invalid(['Không đọc được file Excel .xlsx. Hãy tải lại mẫu bảng điểm.']);
        }

        try {
            $sheet = $book->getActiveSheet();
            $metadata = $sheet->rangeToArray('A1:E1', null, false, false)[0];
            $share = match (preg_replace('/\s+/u', '', (string) $metadata[4])) {
                'Hệ(5,5)' => 50,
                'Hệ(4,6)' => 40,
                default => $this->invalid(['Dòng 1 (ô E1): Chỉ chấp nhận Hệ(5,5) hoặc Hệ(4,6).']),
            };
            if (array_slice($metadata, 0, 4) !== $this->metadata($schedule, $semester)) {
                $this->invalid(['Dòng 1: Mẫu không khớp môn, lớp hoặc học kỳ của bảng điểm đang mở.']);
            }
            if ($sheet->rangeToArray('A2:F2', null, false, false)[0] !== array_values(self::COLUMNS)) {
                $this->invalid(['Dòng 2: Tiêu đề cột không đúng mẫu bảng điểm.']);
            }

            $studentsByCode = $students->keyBy(fn ($student) => mb_strtoupper($student->student_code));
            $seen = [];
            $records = [];
            $errors = [];
            $fields = array_keys(StudentGrade::COMPONENTS);
            foreach ($sheet->rangeToArray('A3:F'.max(3, $sheet->getHighestDataRow()), null, false, false) as $index => $row) {
                $line = $index + 3;
                $cells = array_map(static fn ($cell) => trim((string) $cell), $row);
                $code = $cells[0];
                $points = array_slice($cells, 3);
                if ($cells === ['', '', '', '', '', '']) {
                    continue;
                }
                $code = mb_strtoupper($code);
                $student = $studentsByCode->get($code);
                if ($student === null) {
                    $errors[] = "Dòng {$line}: Mã sinh viên không thuộc bảng điểm của lớp.";
                    continue;
                }
                if (isset($seen[$code])) {
                    $errors[] = "Dòng {$line}: Trùng mã sinh viên {$code} với dòng {$seen[$code]}.";
                    continue;
                }
                $seen[$code] = $line;

                foreach ($points as $column => $point) {
                    if ($point === '') {
                        continue;
                    }
                    $value = str_replace(',', '.', $point);
                    $field = $fields[$column];
                    if (! preg_match('/\A(?:[0-9](?:\.[0-9])?|10(?:\.0)?)\z/', $value)) {
                        $label = StudentGrade::COMPONENTS[$field];
                        $errors[] = "Dòng {$line} ({$code}): {$label} phải từ 0 đến 10 và tối đa 1 chữ số thập phân.";
                        continue;
                    }
                    $records[$student->id][$field] = $value;
                }
            }
            if ($errors !== []) {
                $this->invalid($errors);
            }
            if ($records === []) {
                $this->invalid(['File chưa có điểm để nhập.']);
            }

            return ['records' => $records, 'midterm_share' => $share];
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function metadata(Schedule $schedule, string $semester): array
    {
        return [
            'Mẫu bảng điểm', 'Mã Môn : '.$schedule->subject->subject_code,
            'Mã Lớp : '.$schedule->schoolClass->class_code, $semester,
        ];
    }

    private function checkArchive(string $path): void
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            $this->invalid(['File phải là bảng điểm Excel .xlsx.']);
        }
        try {
            $size = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $entry = $archive->statIndex($index);
                $size += $entry['size'];
                if ($size > 20 * 1024 * 1024 || $archive->numFiles > 200) {
                    $this->invalid(['File Excel vượt giới hạn dữ liệu cho phép.']);
                }
            }
        } finally {
            $archive->close();
        }
    }

    private function invalid(array $messages): never
    {
        throw ValidationException::withMessages(['workbook' => $messages]);
    }
}
