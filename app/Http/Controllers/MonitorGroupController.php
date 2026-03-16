<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreMonitorGroupRequest;
use App\Http\Requests\UpdateMonitorGroupRequest;
use App\Models\MonitorGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class MonitorGroupController extends Controller
{
    public function index(): View
    {
        $groups = auth()->user()
            ->monitorGroups()
            ->withCount('monitors')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('monitor-groups.index', ['groups' => $groups]);
    }

    public function create(): View
    {
        return view('monitor-groups.create');
    }

    public function store(StoreMonitorGroupRequest $request): RedirectResponse
    {
        auth()->user()->monitorGroups()->create($request->validated());

        return redirect()->route('monitor-groups.index')->with('status', 'Groupe créé.');
    }

    public function show(MonitorGroup $monitorGroup): View|RedirectResponse
    {
        $this->authorize('view', $monitorGroup);
        $monitorGroup->load([
            'monitors' => fn ($q) => $q->withCount('checks')->latest(),
            'membershipHistory' => fn ($q) => $q->with('monitor')->orderByDesc('joined_at')->limit(100),
        ]);

        $monitorGroup->uptimeStats = $monitorGroup->getUptimeStats();

        $chartSnapshots24h = $monitorGroup->snapshots()
            ->where('recorded_at', '>=', now()->subDay())
            ->orderBy('recorded_at')
            ->get(['recorded_at', 'status', 'up_count', 'down_count', 'unknown_count']);
        $chartSnapshots7d = $monitorGroup->snapshots()
            ->where('recorded_at', '>=', now()->subDays(7))
            ->orderBy('recorded_at')
            ->get(['recorded_at', 'status', 'up_count', 'down_count', 'unknown_count']);
        $chartData24h = $chartSnapshots24h->map(fn ($s) => [
            'at' => $s->recorded_at->toIso8601String(),
            'status' => $s->status,
            'up' => $s->up_count,
            'down' => $s->down_count,
        ])->values()->all();
        $chartData7d = $chartSnapshots7d->map(fn ($s) => [
            'at' => $s->recorded_at->toIso8601String(),
            'status' => $s->status,
            'up' => $s->up_count,
            'down' => $s->down_count,
        ])->values()->all();

        return view('monitor-groups.show', [
            'group' => $monitorGroup,
            'chartData24h' => $chartData24h,
            'chartData7d' => $chartData7d,
        ]);
    }

    public function edit(MonitorGroup $monitorGroup): View
    {
        $this->authorize('update', $monitorGroup);

        return view('monitor-groups.edit', ['group' => $monitorGroup]);
    }

    public function update(UpdateMonitorGroupRequest $request, MonitorGroup $monitorGroup): RedirectResponse
    {
        $monitorGroup->update($request->validated());

        return redirect()->route('monitor-groups.index')->with('status', 'Groupe mis à jour.');
    }

    public function destroy(MonitorGroup $monitorGroup): RedirectResponse
    {
        $this->authorize('delete', $monitorGroup);
        // Fermer les périodes d’historique encore ouvertes (update massif ne déclenche pas l’observer)
        \App\Models\MonitorGroupMembershipHistory::query()
            ->where('monitor_group_id', $monitorGroup->id)
            ->whereNull('left_at')
            ->update(['left_at' => now()]);
        $monitorGroup->monitors()->update(['monitor_group_id' => null]);
        $monitorGroup->delete();

        return redirect()->route('monitor-groups.index')->with('status', 'Groupe supprimé.');
    }
}
