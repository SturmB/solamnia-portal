<?php

namespace App\Services;

use App\Enums\ServiceStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class UptimeKuma
{
    /**
     * The latest state of every monitor on the status page, keyed by monitor id.
     * Uptime Kuma's status codes: 0 down, 1 up, 2 pending, 3 maintenance.
     *
     * @return array<int, ServiceStatus>
     */
    public function currentStatuses(): array
    {
        if (blank(config('services.uptimekuma.url'))) {
            return [];
        }

        try {
            $response = Http::timeout(config()->integer('services.uptimekuma.timeout'))
                ->get(config()->string('services.uptimekuma.url').'/api/status-page/heartbeat/'.config()->string('services.uptimekuma.status_page'));
        } catch (ConnectionException) {
            return [];
        }

        return $response->collect('heartbeatList')
            ->map(fn (array $heartbeats): ServiceStatus => match (array_last($heartbeats)['status'] ?? null) {
                0 => ServiceStatus::Down,
                1 => ServiceStatus::Up,
                2 => ServiceStatus::HavingTrouble,
                3 => ServiceStatus::Maintenance,
                default => ServiceStatus::Unknown,
            })
            ->all();
    }
}
