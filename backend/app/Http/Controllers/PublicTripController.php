<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Services\Planner\TripPdf;
use App\Services\Planner\TripService;
use App\Services\Seo\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Read-only shared trips. Private notes, expenses and booking references are never shown. */
class PublicTripController extends Controller
{
    public function show(string $slug, TripService $trips, Seo $seo): View
    {
        $trip = Trip::where('share_slug', $slug)->firstOrFail();
        $data = $trips->present($trip, true, true);
        $seo->title($data['title'])->description('A '.$data['days_count'].'-day '.$data['destination'].' itinerary made with the free TrivCash trip planner.')->noindex();

        return view('trips.public', ['trip' => $data, 'slug' => $slug]);
    }

    public function pdf(string $slug, TripPdf $pdf): Response
    {
        $trip = Trip::where('share_slug', $slug)->firstOrFail();

        return response($pdf->render($trip, true), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.Str::slug($trip->title ?: 'trip').'.pdf"',
        ]);
    }
}
