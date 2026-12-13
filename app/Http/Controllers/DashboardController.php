<?php

namespace App\Http\Controllers;

use App\Enums\ServiceStatus;
use App\Services\UptimeKuma;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(UptimeKuma $kuma): View
    {
        $statuses = $kuma->currentStatuses();

        return view('dashboard', [
            'services' => collect(config()->array('portal.services'))->map(fn (array $service): array => [
                ...$service,
                'status' => isset($service['monitor'])
                    ? $statuses[$service['monitor']] ?? ServiceStatus::Unknown
                    : ServiceStatus::Unknown,
            ]),
        ]);
    }
}
