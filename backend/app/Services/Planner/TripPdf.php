<?php

namespace App\Services\Planner;

use App\Models\Trip;
use Mpdf\Mpdf;

/**
 * Free itinerary PDF. mPDF is pure PHP (no headless browser) and shapes Devanagari,
 * so Hindi place names/notes render correctly.
 */
class TripPdf
{
    public function __construct(private readonly TripService $trips) {}

    public function render(Trip $trip, bool $public = false): string
    {
        $data = $this->trips->present($trip, true, $public);
        $html = view('trips.pdf', ['trip' => $data, 'siteName' => config('tripcash.brand', 'TrivCash'), 'domain' => config('tripcash.domain')])->render();

        $tmp = storage_path('framework/cache/mpdf');
        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 14,
            'margin_bottom' => 16,
            'margin_left' => 14,
            'margin_right' => 14,
            'tempDir' => $tmp,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $mpdf->SetTitle($data['title']);
        $mpdf->SetAuthor(config('tripcash.brand', 'TrivCash'));
        $mpdf->SetFooter('{PAGENO} / {nbpg} · '.config('tripcash.domain'));
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
