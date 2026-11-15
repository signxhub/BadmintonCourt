<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReportExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function __construct(private array $report) {}

    public function array(): array
    {
        $rows = $this->report['rows'];
        if ($this->report['totals']) {
            $rows[] = [];
            foreach ($this->report['totals'] as $k => $v) {
                $rows[] = [$k, $v];
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return $this->report['columns'];
    }

    public function title(): string
    {
        return mb_substr($this->report['title'], 0, 30);
    }
}
