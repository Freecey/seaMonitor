<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreStatusPageRequest;
use App\Http\Requests\UpdateStatusPageRequest;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\MonitorGroupSnapshot;
use App\Models\StatusPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class StatusPageController extends Controller
{
    public function index(): View
    {
        $statusPages = auth()->user()->statusPages()->withCount(['monitors', 'groups'])->latest()->get();

        return view('status-pages.index', ['statusPages' => $statusPages]);
    }

    public function create(): View
    {
        $monitors = auth()->user()->monitors()->with('monitorGroup')->orderBy('name')->get();
        $groups = auth()->user()->monitorGroups()->withCount('monitors')->orderBy('name')->get();

        return view('status-pages.create', ['monitors' => $monitors, 'groups' => $groups]);
    }

    public function store(StoreStatusPageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $slug = ! empty($data['slug']) ? $data['slug'] : StatusPage::generateShortSlug();
        $statusPage = auth()->user()->statusPages()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_public' => $data['is_public'] ?? true,
            'history_minutes' => $data['history_minutes'] ?? 60,
            'history_bars' => $data['history_bars'] ?? 60,
        ]);
        $this->syncGroups($statusPage, $request->validated()['group_ids'] ?? []);
        $this->syncMonitors($statusPage, $request->validated()['monitor_ids'] ?? []);

        return redirect()->route('status-pages.index')->with('status', 'Status page créée.');
    }

    public function show(StatusPage $statusPage): View|RedirectResponse
    {
        $this->authorize('view', $statusPage);
        $statusPage->load([
            'groups.monitors' => fn ($q) => $q->with(['checks' => fn ($q) => $q->latest('checked_at')->limit(1)]),
            'monitors' => fn ($q) => $q->with(['monitorGroup', 'checks' => fn ($q) => $q->latest('checked_at')->limit(1)]),
        ]);

        $monitorIds = $statusPage->groups->pluck('monitors')->flatten()->pluck('id')
            ->merge($statusPage->monitors->pluck('id'))
            ->unique()
            ->values()
            ->all();

        $recentChecks = [];
        $historyMinutes = (int) ($statusPage->history_minutes ?? 60);
        $historyMinutes = in_array($historyMinutes, array_keys(StatusPage::historyMinutesOptions()), true)
            ? $historyMinutes
            : 60;
        $historyBars = (int) ($statusPage->history_bars ?? 60);
        $historyBars = in_array($historyBars, array_keys(StatusPage::historyBarsOptions()), true)
            ? $historyBars
            : 60;
        $lastHistoryByMonitor = [];
        $lastHistoryByGroup = [];
        $groupIds = $statusPage->groups->pluck('id')->all();
        if ($groupIds !== []) {
            $start = now()->subMinutes($historyMinutes)->startOfMinute();
            $snapshots = MonitorGroupSnapshot::query()
                ->whereIn('monitor_group_id', $groupIds)
                ->where('recorded_at', '>=', $start)
                ->orderBy('recorded_at')
                ->get(['monitor_group_id', 'status', 'recorded_at']);
            foreach ($snapshots as $snap) {
                $index = (int) $start->diffInMinutes($snap->recorded_at);
                if ($index >= 0 && $index < $historyMinutes) {
                    $lastHistoryByGroup[$snap->monitor_group_id][$index] = $snap->status;
                }
            }
        }
        if ($monitorIds !== []) {
            $recentChecks = MonitorCheck::query()
                ->whereIn('monitor_id', $monitorIds)
                ->with('monitor')
                ->orderByDesc('checked_at')
                ->limit(100)
                ->get();

            $start = now()->subMinutes($historyMinutes)->startOfMinute();
            $checks = MonitorCheck::query()
                ->whereIn('monitor_id', $monitorIds)
                ->where('checked_at', '>=', $start)
                ->orderBy('checked_at')
                ->get(['monitor_id', 'status', 'checked_at']);
            foreach ($checks as $check) {
                $index = (int) $start->diffInMinutes($check->checked_at);
                if ($index >= 0 && $index < $historyMinutes) {
                    $lastHistoryByMonitor[$check->monitor_id][$index] = $check->status;
                }
            }
        }

        $lastHistoryByMonitor = self::fillGapsBetweenChecks($lastHistoryByMonitor, $historyMinutes);
        $lastHistoryByGroup = self::fillGapsBetweenChecks($lastHistoryByGroup, $historyMinutes);

        $lastHistoryByMonitor = self::aggregateMinutesToBars($lastHistoryByMonitor, $historyMinutes, $historyBars);
        $lastHistoryByGroup = self::aggregateMinutesToBars($lastHistoryByGroup, $historyMinutes, $historyBars);

        $durationLabel = $historyMinutes >= 60
            ? 'Il y a ' . (int) ($historyMinutes / 60) . ' h'
            : 'Il y a ' . $historyMinutes . ' min';

        return view('status-pages.show', [
            'statusPage' => $statusPage,
            'recentChecks' => $recentChecks,
            'historyBars' => $historyBars,
            'durationLabel' => $durationLabel,
            'lastHistoryByMonitor' => $lastHistoryByMonitor,
            'lastHistoryByGroup' => $lastHistoryByGroup,
        ]);
    }

    public function edit(StatusPage $statusPage): View
    {
        $this->authorize('update', $statusPage);
        $statusPage->load(['monitors', 'groups']);
        $monitors = auth()->user()->monitors()->with('monitorGroup')->orderBy('name')->get();
        $groups = auth()->user()->monitorGroups()->withCount('monitors')->with('monitors:id,monitor_group_id')->orderBy('name')->get();

        return view('status-pages.edit', ['statusPage' => $statusPage, 'monitors' => $monitors, 'groups' => $groups]);
    }

    public function update(UpdateStatusPageRequest $request, StatusPage $statusPage): RedirectResponse
    {
        $data = $request->validated();
        $slug = ! empty($data['slug']) ? $data['slug'] : $statusPage->slug;
        $existing = $statusPage->getPublicOptions();
        $incoming = $data['public_options'] ?? [];
        $publicOptions = [
            'theme' => $incoming['theme'] ?? $existing['theme'],
            'primary_color' => isset($incoming['primary_color']) && $incoming['primary_color'] !== '' ? $incoming['primary_color'] : null,
            'logo_url' => isset($incoming['logo_url']) && $incoming['logo_url'] !== '' ? $incoming['logo_url'] : null,
            'hide_branding' => (bool) ($incoming['hide_branding'] ?? $existing['hide_branding']),
            'template' => $incoming['template'] ?? $existing['template'],
        ];
        $statusPage->update([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_public' => $data['is_public'] ?? true,
            'history_minutes' => $data['history_minutes'] ?? 60,
            'history_bars' => $data['history_bars'] ?? 60,
            'public_options' => $publicOptions,
        ]);
        $this->syncGroups($statusPage, $request->validated()['group_ids'] ?? []);
        $this->syncMonitors($statusPage, $request->validated()['monitor_ids'] ?? []);

        return redirect()->route('status-pages.index')->with('status', 'Status page mise à jour.');
    }

    public function destroy(StatusPage $statusPage): RedirectResponse
    {
        $this->authorize('delete', $statusPage);
        $statusPage->delete();

        return redirect()->route('status-pages.index')->with('status', 'Status page supprimée.');
    }

    /**
     * Build bar history for a single monitor (for use on monitor show page).
     * Returns array keyed by bar index (0..historyBars-1) with values 'up'|'down'|'degraded'|null.
     *
     * @return array<int, string|null>
     */
    public static function buildBarHistoryForMonitor(Monitor $monitor, int $historyMinutes, int $historyBars): array
    {
        $start = now()->subMinutes($historyMinutes)->startOfMinute();
        $checks = MonitorCheck::query()
            ->where('monitor_id', $monitor->id)
            ->where('checked_at', '>=', $start)
            ->orderBy('checked_at')
            ->get(['status', 'checked_at']);
        $byIdMinutes = [];
        foreach ($checks as $check) {
            $index = (int) $start->diffInMinutes($check->checked_at);
            if ($index >= 0 && $index < $historyMinutes) {
                $byIdMinutes[$monitor->id][$index] = $check->status;
            }
        }
        $byIdMinutes = self::fillGapsBetweenChecks($byIdMinutes, $historyMinutes);
        $byIdMinutes = self::aggregateMinutesToBars($byIdMinutes, $historyMinutes, $historyBars);

        return $byIdMinutes[$monitor->id] ?? [];
    }

    private function syncGroups(StatusPage $statusPage, array $groupIds): void
    {
        $groupIds = array_map('intval', $groupIds);
        $allowedIds = auth()->user()->monitorGroups()->pluck('id')->all();
        $groupIds = array_values(array_intersect($groupIds, $allowedIds));
        $sync = [];
        foreach ($groupIds as $i => $id) {
            $sync[$id] = ['sort_order' => $i];
        }
        $statusPage->groups()->sync($sync);
    }

    private function syncMonitors(StatusPage $statusPage, array $monitorIds): void
    {
        $monitorIds = array_map('intval', $monitorIds);
        $allowedIds = auth()->user()->monitors()->pluck('id')->all();
        $monitorIds = array_values(array_intersect($monitorIds, $allowedIds));
        $sync = [];
        foreach ($monitorIds as $i => $id) {
            $sync[$id] = ['sort_order' => $i];
        }
        $statusPage->monitors()->sync($sync);
    }

    /**
     * Agrège des données minute par minute en N barres.
     * Lissage : si une fenêtre a au moins 1 check « up », sans « down », et des données récentes
     * (dans le dernier tiers de la fenêtre), la barre est considérée verte.
     *
     * @param array<int, array<int, string>> $byIdMinutes [id => [minute_index => status]]
     * @return array<int, array<int, string>> [id => [bar_index => status]]
     */
    /**
     * Remplit les minutes sans donnée entre deux checks : entre deux « up » = vert, d'un « down » jusqu'au prochain « up » = rouge.
     * (Un timeout est déjà enregistré comme status « down ».)
     *
     * @param array<int, array<int, string>> $byIdMinutes [id => [minute_index => status]]
     * @return array<int, array<int, string>> [id => [minute_index => status]] avec les trous remplis
     */
    private static function fillGapsBetweenChecks(array $byIdMinutes, int $historyMinutes): array
    {
        $result = [];
        foreach ($byIdMinutes as $id => $minutes) {
            $lastKnown = null;
            for ($m = 0; $m < $historyMinutes; $m++) {
                $s = $minutes[$m] ?? null;
                if ($s !== null) {
                    $lastKnown = $s;
                    $result[$id][$m] = $s;
                } elseif ($lastKnown !== null) {
                    $result[$id][$m] = $lastKnown;
                }
            }
        }

        return $result;
    }

    /**
     * Agrège des données minute par minute en N barres.
     * Lissage : si une fenêtre a au moins 1 check « up », sans « down », et des données récentes
     * (dans le dernier tiers de la fenêtre), la barre est considérée verte.
     *
     * @param array<int, array<int, string>> $byIdMinutes [id => [minute_index => status]]
     * @return array<int, array<int, string>> [id => [bar_index => status]]
     */
    private static function aggregateMinutesToBars(array $byIdMinutes, int $historyMinutes, int $historyBars): array
    {
        if ($historyBars <= 0) {
            return $byIdMinutes;
        }
        $step = $historyMinutes / $historyBars;
        $result = [];
        foreach ($byIdMinutes as $id => $minutes) {
            for ($b = 0; $b < $historyBars; $b++) {
                if ($step < 1) {
                    $minuteIndex = min((int) floor($b * $step), $historyMinutes - 1);
                    $result[$id][$b] = $minutes[$minuteIndex] ?? null;
                    continue;
                }
                $minStart = (int) floor($b * $step);
                $minEnd = (int) floor(($b + 1) * $step) - 1;
                if ($minEnd >= $historyMinutes) {
                    $minEnd = $historyMinutes - 1;
                }
                if ($minEnd < $minStart) {
                    $minEnd = $minStart;
                }
                $worst = null;
                $upCount = 0;
                $lastMinuteWithData = null;
                for ($m = $minStart; $m <= $minEnd; $m++) {
                    $s = $minutes[$m] ?? null;
                    if ($s !== null) {
                        $lastMinuteWithData = $m;
                    }
                    if ($s === 'down') {
                        $worst = 'down';
                        break;
                    }
                    if ($s === 'degraded' && $worst !== 'down') {
                        $worst = 'degraded';
                    }
                    if ($s === 'up') {
                        $upCount++;
                        if ($worst === null) {
                            $worst = 'up';
                        }
                    }
                }
                $barStatus = $worst;
                if ($worst !== 'down' && $upCount >= 1 && $lastMinuteWithData !== null) {
                    $recentThreshold = $minEnd - (int) floor($step / 3);
                    if ($recentThreshold < $minStart) {
                        $recentThreshold = $minStart;
                    }
                    if ($lastMinuteWithData >= $recentThreshold) {
                        $barStatus = 'up';
                    }
                }
                $result[$id][$b] = $barStatus;
            }
        }

        return $result;
    }
}
