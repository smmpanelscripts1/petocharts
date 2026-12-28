<?php

namespace PetoCharts;

use Pterodactyl\Models\Server;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;

class LiveStats
{
    public static function collect(): array
    {
        $servers = Server::query()->get(['id', 'uuid', 'status', 'memory', 'cpu', 'disk', 'node_id']);
        $repo = app(DaemonServerRepository::class);
        $ramBytes = 0;
        $diskBytes = 0;
        $cpuAbsolute = 0.0;
        $running = 0;
        $checked = 0;
        $reachable = 0;

        foreach ($servers as $server) {
            if (in_array($server->status, ['installing', 'restoring_backup'], true)) {
                continue;
            }
            $checked++;

            try {
                $details = $repo->setServer($server)->getDetails();
                $data = is_array($details) ? $details : (array) $details;
                $util = $data['utilization'] ?? [];
                if (is_object($util)) {
                    $util = (array) $util;
                }
                $reachable++;

                $state = strtolower((string) ($data['state'] ?? $util['state'] ?? 'offline'));
                if (in_array($state, ['running', 'starting', 'stopping'], true)) {
                    $running++;
                }

                $ramBytes += (int) ($util['memory_bytes'] ?? 0);
                $diskBytes += (int) ($util['disk_bytes'] ?? 0);
                $cpuAbsolute += (float) ($util['cpu_absolute'] ?? 0);
            } catch (\Throwable $e) {
                // Offline / unreachable nodes contribute 0 live usage.
            }
        }

        $total = (int) $servers->count();
        $stats = [
            't' => time(),
            'ram' => round($ramBytes / 1024 / 1024, 2),
            'cpu' => round($cpuAbsolute, 2),
            'disk' => round($diskBytes / 1024 / 1024, 2),
            'servers' => $total,
            'servers_running' => $running,
            'servers_offline' => max(0, $total - $running),
            'ram_allocated' => (float) $servers->sum('memory'),
            'disk_allocated' => (float) $servers->sum('disk'),
            'cpu_allocated' => (float) $servers->sum('cpu'),
        ];

        if ($checked > 0 && $reachable === 0) {
            throw new \RuntimeException('No node responded.');
        }

        try {
            StatsStore::record($stats);
        } catch (\Throwable $e) {
            // History is best-effort.
        }

        return $stats;
    }

    public static function series(array $live, int $points = 20): array
    {
        $history = StatsStore::history('24h');
        $rows = array_values(array_filter(
            $history['series'] ?? [],
            static fn (array $row): bool => (int) $row['t'] < (int) $live['t'] - 30
        ));

        $rows = array_slice($rows, -max(1, $points - 1));
        $rows[] = $live;

        return array_map(static fn (array $row): array => [
            't' => (int) $row['t'],
            'ram' => (float) ($row['ram'] ?? 0),
            'cpu' => (float) ($row['cpu'] ?? 0),
            'disk' => (float) ($row['disk'] ?? 0),
            'servers' => (int) ($row['servers'] ?? 0),
        ], $rows);
    }
}
