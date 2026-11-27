<?php

namespace App\Exports;

use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReportsExcelExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  list<string>  $headers
     * @param  Closure(mixed): array<int, mixed>  $rowFor
     */
    public function __construct(
        private readonly EloquentBuilder|QueryBuilder $reportQuery,
        private readonly array $headers,
        private readonly Closure $rowFor,
    ) {}

    public function query(): EloquentBuilder|QueryBuilder
    {
        return $this->reportQuery;
    }

    public function headings(): array
    {
        return $this->headers;
    }

    public function map(mixed $row): array
    {
        return array_map(
            fn (mixed $value): mixed => $this->safeCell($value),
            ($this->rowFor)($row),
        );
    }

    private function safeCell(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
