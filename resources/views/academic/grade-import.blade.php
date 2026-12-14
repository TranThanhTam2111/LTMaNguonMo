<section class="card card-body mb-3">
    <h2 class="h5">Nhập điểm từ Excel</h2>
    <h3 class="h6">Hướng dẫn nhập điểm</h3>
    <ol class="text-secondary mb-3">
        <li>Tải mẫu của lớp. Ở ô <strong>E1</strong>, chọn bằng cách gõ <code>Hệ(5,5)</code> hoặc <code>Hệ(4,6)</code>.</li>
        <li>Giữ nguyên thông tin lớp, tiêu đề cột và mã sinh viên. Nhập điểm từ 0 đến 10, tối đa một chữ số thập phân. Ô trống giữ điểm cũ.</li>
        <li>Lưu file <code>.xlsx</code>, tải lên để <strong>Xem trước</strong>, rồi bấm <strong>Xác nhận lưu điểm</strong>. Nếu có lỗi, sửa theo số dòng được báo và tải lại file.</li>
    </ol>
    <form class="d-flex flex-wrap gap-2 align-items-end" method="post"
        action="{{ route('teacher.records.grades.import', $schedule) }}" enctype="multipart/form-data">
        @csrf
        <a class="btn btn-outline-primary" href="{{ route('teacher.records.grades.template', $schedule) }}">Tải mẫu Excel</a>
        <label class="flex-grow-1">File bảng điểm
            <input type="file" name="workbook" class="form-control" accept=".xlsx" required>
        </label>
        <button class="btn btn-outline-primary">Xem trước</button>
    </form>

    @if ($preview)
        <div class="border-top pt-3 mt-3">
            <p class="mb-2">Xem trước {{ count($preview['records']) }} sinh viên. Điểm và tỷ lệ từ Excel đã hiện trong bảng bên dưới.</p>
            <form method="post" action="{{ route('teacher.records.grades.confirm', $schedule) }}">
                @csrf
                <input type="hidden" name="token" value="{{ $preview['token'] }}">
                <button class="btn btn-primary">Xác nhận lưu điểm</button>
            </form>
        </div>
    @endif
</section>
