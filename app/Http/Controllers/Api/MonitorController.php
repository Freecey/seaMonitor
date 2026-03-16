<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMonitorRequest;
use App\Http\Requests\UpdateMonitorRequest;
use App\Models\Monitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MonitorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $monitors = $request->user()
            ->monitors()
            ->withCount('checks')
            ->with(['monitorGroup', 'tags', 'checks' => fn ($q) => $q->latest('checked_at')->limit(1)])
            ->latest()
            ->get();

        foreach ($monitors as $monitor) {
            $monitor->uptimeStats = $monitor->getUptimeStats();
        }

        return response()->json(['data' => $monitors]);
    }

    public function store(StoreMonitorRequest $request): JsonResponse
    {
        $data = $request->validated();
        $tagIds = $data['tag_ids'] ?? [];
        unset($data['tag_ids']);

        $monitor = $request->user()->monitors()->create([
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

        return response()->json(['data' => $monitor->fresh(['monitorGroup', 'tags'])], 201);
    }

    public function show(Monitor $monitor): JsonResponse
    {
        $this->authorize('view', $monitor);

        $monitor->load(['monitorGroup', 'tags', 'checks' => fn ($q) => $q->latest('checked_at')->limit(50)]);
        $monitor->uptimeStats = $monitor->getUptimeStats();

        return response()->json(['data' => $monitor]);
    }

    public function update(UpdateMonitorRequest $request, Monitor $monitor): JsonResponse
    {
        $this->authorize('update', $monitor);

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

        return response()->json(['data' => $monitor->fresh(['monitorGroup', 'tags'])]);
    }

    public function destroy(Monitor $monitor): JsonResponse
    {
        $this->authorize('delete', $monitor);
        $monitor->delete();

        return response()->json(null, 204);
    }
}
