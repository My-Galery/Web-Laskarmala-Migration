<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AnalitikController extends Controller
{
    public function index(): View
    {
        $measurementId = config('services.google_analytics.measurement_id');
        $active = is_string($measurementId)
            && preg_match('/^G-[A-Z0-9]{6,}$/', $measurementId) === 1;

        return view('admin.analitik.index', [
            'measurementId' => $active ? $measurementId : null,
            'trackingActive' => $active,
        ]);
    }
}
