<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

class CatalogSearch
{
    public static function apply(Builder|EloquentBuilder $query, string $keyword, array $columns): void
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return;
        }

        $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($keyword));
        $query->where(function ($matches) use ($columns, $term): void {
            foreach ($columns as $column) {
                $matches->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", ["%{$term}%"]);
            }
        });

        $conditions = [];
        $bindings = [];
        foreach ([$term, "% {$term}", "{$term} %", "% {$term} %"] as $pattern) {
            foreach ($columns as $column) {
                $conditions[] = "LOWER({$column}) LIKE ? ESCAPE '!'";
                $bindings[] = $pattern;
            }
        }
        $query->orderByRaw('CASE WHEN '.implode(' OR ', $conditions).' THEN 0 ELSE 1 END', $bindings);
    }
}
