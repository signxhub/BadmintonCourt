<?php

namespace App\Http\Controllers;

use App\Domain\Reports\ReportBuilder;
use App\Exports\ReportExport;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class ReportController
{
    public function __invoke(Request $request, ReportBuilder $builder)
    {
        abort_unless($request->user()->can('report.export'), 403);
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', ReportBuilder::TYPES)],
            'format' => ['required', 'in:pdf,xlsx'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'user' => ['nullable', 'integer'],
            'filter' => ['nullable', 'string', 'max:30'],
        ]);
        $report = $builder->build($data['type'], Carbon::parse($data['from']), Carbon::parse($data['to']), $data['user'] ?? null, $data['filter'] ?? null);
        $name = 'chapde-'.$data['type'].'-'.$data['from'].'_'.$data['to'];
        Audit::log('report.exported', null, ['type' => $data['type'], 'format' => $data['format']]);

        if ($data['format'] === 'xlsx') {
            return Excel::download(new ReportExport($report), $name.'.xlsx');
        }

        $html = view('reports.pdf', ['report' => $report, 'from' => $data['from'], 'to' => $data['to']])->render();

        return response()->streamDownload(fn () => print (self::pdf($html)), $name.'.pdf', ['Content-Type' => 'application/pdf']);
    }

    /** mPDF with the club's Bangla font so conjuncts render correctly. */
    public static function pdf(string $html): string
    {
        $defaults = (new ConfigVariables)->getDefaults();
        $fonts = (new FontVariables)->getDefaults();
        $mpdf = new Mpdf([
            'mode' => 'utf-8', 'format' => 'A4', 'tempDir' => storage_path('framework/cache/mpdf'),
            'fontDir' => array_merge($defaults['fontDir'], [resource_path('fonts')]),
            'fontdata' => $fonts['fontdata'] + ['hindsiliguri' => [
                'R' => 'HindSiliguri-Regular.ttf', 'B' => 'HindSiliguri-Bold.ttf', 'useOTL' => 0xFF,
            ]],
            'default_font' => 'hindsiliguri',
            'margin_top' => 14, 'margin_bottom' => 14, 'margin_left' => 12, 'margin_right' => 12,
        ]);
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = false;
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
