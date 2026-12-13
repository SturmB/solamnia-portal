<?php

namespace App\Services;

use App\Enums\ServiceStatus;
use Illuminate\Support\Facades\Http;

class UptimeKuma
{
    /**
     * The latest state of every monitor on the status page, keyed by monitor id.
     *
     * @return array<int, ServiceStatus>
     */
    public function currentStatuses(): array
    {
        if (blank(config('services.uptimekuma.url'))) {
            return [];
        }

        $response = Http::timeout(config()->integer('services.uptimekuma.timeout'))
            ->get(config()->string('services.uptimekuma.url').'/api/status-page/heartbeat/'.config()->string('services.uptimekuma.status_page'));

        return $response->collect('heartbeatList')
            ->map(fn (array $heartbeats): ServiceStatus => match (array_last($heartbeats)['status']) {
                1 => ServiceStatus::Up,
            })
            ->all();
    }
}
