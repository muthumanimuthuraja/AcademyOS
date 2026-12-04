<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class MockResultExport
{
    public function download(string $programme, object $exam, object $attempt, array $result, array $standings, bool $includeAnswers)
    {
        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ]));
        $pdf->loadHtml(view('mock-tests.report-pdf', compact('programme', 'exam', 'attempt', 'result', 'standings', 'includeAnswers'))->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        $filename = strtolower($programme).'-mock-'.$exam->id.($includeAnswers ? '-solutions' : '-scorecard').'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
