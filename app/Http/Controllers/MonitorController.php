<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\StatusPageController;
use App\Http\Requests\StoreMonitorRequest;
use App\Http\Requests\UpdateMonitorRequest;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MonitorController extends Controller
{
    public function index(\Illuminate\Http\Request $request): View
    {
        $query = auth()->user()
            ->monitors()
            ->withCount('checks')
            ->with(['monitorGroup', 'tags', 'checks' => fn ($q) => $q->latest('checked_at')->limit(1)])
            ->latest();

        if ($request->filled('group')) {
            $query->where('monitor_group_id', $request->integer('group'));
        }
        if ($request->filled('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $request->integer('tag')));
        }

        $monitors = $query->get();

        $historyMinutes24h = 24 * 60;
        $historyBars24h = 30;
        foreach ($monitors as $monitor) {
            $monitor->uptimeStats = $monitor->getUptimeStats();
            $monitor->bar24h = StatusPageController::buildBarHistoryForMonitor($monitor, $historyMinutes24h, $historyBars24h);
            $monitor->bar24hLength = $historyBars24h;
            if ($monitor->status === 'down') {
                $monitor->downSince = $monitor->getDownSince();
            }
        }

        $groups = auth()->user()->monitorGroups()->orderBy('name')->get();
        $tags = auth()->user()->tags()->orderBy('name')->get();

        return view('monitors.index', [
            'monitors' => $monitors,
            'groups' => $groups,
            'tags' => $tags,
        ]);
    }

    public function create(): View
    {
        $groups = auth()->user()->monitorGroups()->orderBy('name')->get();
        $tags = auth()->user()->tags()->orderBy('name')->get();

        return view('monitors.create', ['groups' => $groups, 'tags' => $tags]);
    }

    public function store(StoreMonitorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tagIds = $data['tag_ids'] ?? [];
        unset($data['tag_ids']);

        $monitor = auth()->user()->monitors()->create([
            ...$data,
            'next_check_at' => now(),
            'timeout_seconds' => $data['timeout_seconds'] ?? 15,
            'expected_status_code' => $data['expected_status_code'] ?? 200,
            'notify_on_down' => $data['notify_on_down'] ?? true,
            'notify_on_recovery' => $data['notify_on_recovery'] ?? true,
            'retries' => $data['retries'] ?? 0,
            'retry_interval_seconds' => $data['retry_interval_seconds'] ?? 60,
            'notify_cert_expiry' => $data['notify_cert_expiry'] ?? false,
            'cert_expiry_days' => $data['cert_expiry_days'] ?? 14,
            'ignore_ssl_errors' => $data['ignore_ssl_errors'] ?? false,
        ]);

        $monitor->tags()->sync($tagIds);

        return redirect()->route('monitors.index')->with('status', 'Monitor créé.');
    }

    public function show(Monitor $monitor): View|RedirectResponse
    {
        $this->authorize('view', $monitor);

        $monitor->load(['checks' => fn ($q) => $q->latest('checked_at')->limit(50)]);
        $monitor->uptimeStats = $monitor->getUptimeStats();

        $chartChecks24h = $monitor->checks()
            ->where('checked_at', '>=', now()->subDay())
            ->orderBy('checked_at')
            ->get(['checked_at', 'status', 'response_time_ms']);
        $chartChecks7d = $monitor->checks()
            ->where('checked_at', '>=', now()->subDays(7))
            ->orderBy('checked_at')
            ->get(['checked_at', 'status', 'response_time_ms']);
        $chartData24h = $chartChecks24h->map(fn ($c) => [
            'at' => $c->checked_at->toIso8601String(),
            'status' => $c->status,
            'ms' => $c->response_time_ms,
        ])->values()->all();
        $chartData7d = $chartChecks7d->map(fn ($c) => [
            'at' => $c->checked_at->toIso8601String(),
            'status' => $c->status,
            'ms' => $c->response_time_ms,
        ])->values()->all();

        $historyMinutes24h = 24 * 60;
        $historyBars24h = 30;
        $bar24h = StatusPageController::buildBarHistoryForMonitor($monitor, $historyMinutes24h, $historyBars24h);

        return view('monitors.show', [
            'monitor' => $monitor,
            'chartData24h' => $chartData24h,
            'chartData7d' => $chartData7d,
            'bar24h' => $bar24h,
            'bar24hLength' => $historyBars24h,
        ]);
    }

    public function downtime(Monitor $monitor): View
    {
        $this->authorize('view', $monitor);

        $start = now()->subDays(30)->startOfDay();
        $dailyRows = $monitor->checks()
            ->where('checked_at', '>=', $start)
            ->selectRaw("DATE(checked_at) as day, COUNT(*) as total, SUM(CASE WHEN status IN ('down', 'degraded') THEN 1 ELSE 0 END) as down_count")
            ->groupBy('day')
            ->orderBy('day')
            ->get();
        $dailyStats = [];
        foreach ($dailyRows as $row) {
            $total = (int) $row->total;
            $downCount = (int) $row->down_count;
            $dailyStats[$row->day] = [
                'total' => $total,
                'down_count' => $downCount,
                'uptime_pct' => $total > 0 ? round(100.0 * ($total - $downCount) / $total, 1) : null,
            ];
        }

        $downChecks = $monitor->checks()
            ->whereIn('status', ['down', 'degraded'])
            ->latest('checked_at')
            ->paginate(50);

        return view('monitors.downtime', [
            'monitor' => $monitor,
            'downChecks' => $downChecks,
            'dailyStats' => $dailyStats,
        ]);
    }

    public function edit(Monitor $monitor): View
    {
        $this->authorize('update', $monitor);
        $monitor->load('tags');
        $groups = auth()->user()->monitorGroups()->orderBy('name')->get();
        $tags = auth()->user()->tags()->orderBy('name')->get();

        return view('monitors.edit', ['monitor' => $monitor, 'groups' => $groups, 'tags' => $tags]);
    }

    public function update(UpdateMonitorRequest $request, Monitor $monitor): RedirectResponse
    {
        $data = $request->validated();
        $tagIds = $data['tag_ids'] ?? [];
        unset($data['tag_ids']);

        $monitor->update([
            ...$data,
            'timeout_seconds' => $data['timeout_seconds'] ?? 15,
            'expected_status_code' => $data['expected_status_code'] ?? 200,
            'notify_on_down' => $data['notify_on_down'] ?? true,
            'notify_on_recovery' => $data['notify_on_recovery'] ?? true,
            'retries' => $data['retries'] ?? 0,
            'retry_interval_seconds' => $data['retry_interval_seconds'] ?? 60,
            'notify_cert_expiry' => $data['notify_cert_expiry'] ?? false,
            'cert_expiry_days' => $data['cert_expiry_days'] ?? 14,
            'ignore_ssl_errors' => $data['ignore_ssl_errors'] ?? false,
        ]);

        $monitor->tags()->sync($tagIds);

        return redirect()->route('monitors.index')->with('status', 'Monitor mis à jour.');
    }

    public function destroy(Monitor $monitor): RedirectResponse
    {
        $this->authorize('delete', $monitor);
        $monitor->delete();

        return redirect()->route('monitors.index')->with('status', 'Monitor supprimé.');
    }

    public function exportChecks(Monitor $monitor): StreamedResponse
    {
        $this->authorize('view', $monitor);

        $filename = sprintf('checks-%s-%s.csv', $monitor->id, now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($monitor): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fprintf($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($handle, ['Date (UTC)', 'Statut', 'Temps (ms)', 'Code HTTP', 'Erreur'], ';');
            $monitor->checks()->latest('checked_at')->limit(2000)->cursor()->each(function ($check) use ($handle): void {
                fputcsv($handle, [
                    $check->checked_at->utc()->format('Y-m-d H:i:s'),
                    $check->status,
                    $check->response_time_ms ?? '',
                    $check->status_code ?? '',
                    $check->error_message ?? '',
                ], ';');
            });
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
