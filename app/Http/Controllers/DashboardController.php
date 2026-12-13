<?php

namespace App\Http\Controllers;

use App\Services\UptimeKuma;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(UptimeKuma $kuma): View
    {
        return view('dashboard', ['statuses' => $kuma->currentStatuses()]);
    }
}
