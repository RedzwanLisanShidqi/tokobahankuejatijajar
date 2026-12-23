<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class SalesReportExport implements FromView, ShouldAutoSize
{
    public function __construct(
        private array $filters,
        private array $reportData,
        private string $printedAt
    ) {}

    public function view(): View
    {
        return view('pages.laporan.excel', [
            'filters'    => $this->filters,
            'rows'       => $this->reportData['rows'],
            'summary'    => $this->reportData['summary'],
            'printed_at' => $this->printedAt,
        ]);
    }
}
