<?php

namespace App\Http\Controllers;

use App\Models\Watch;
use Barryvdh\DomPDF\Facade\Pdf;

class WatchReportController
{
    public function __invoke()
    {
        $statuses = [
            'on_hand' => 'On hand',
            'in_transit' => 'In transit',
            'reserved' => 'Reserved',
            'sold' => 'Sold',
        ];
        $groups = Watch::orderBy('brand')->orderBy('name')->orderBy('serial')->get()->groupBy('status');
        $generated = now('Asia/Manila');
        $pdf = Pdf::loadView('reports.inventory', compact('statuses', 'groups', 'generated'))->setPaper('a4', 'landscape');

        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text(727, 563, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 8, [0.30, 0.38, 0.45]);

        return $pdf->download('watch-inventory-'.$generated->format('Y-m-d').'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
