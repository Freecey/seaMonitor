<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\StatusPageController;
use App\Models\StatusPage;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PublicStatusPageController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $statusPage = StatusPage::query()
            ->where('slug', $slug)
            ->where('is_public', true)
            ->firstOrFail();

        $statusPage->load([
            'groups.monitors' => fn ($q) => $q->with(['checks' => fn ($q) => $q->latest('checked_at')->limit(1)]),
            'monitors' => fn ($q) => $q->with(['monitorGroup', 'checks' => fn ($q) => $q->latest('checked_at')->limit(1)]),
        ]);

        $opts = $statusPage->getPublicOptions();
        $template = $opts['template'] ?? 'default';
        $viewName = $template === 'default' ? 'status-pages.public' : 'status-pages.public-' . $template;

        $viewData = ['statusPage' => $statusPage];

        if ($template === 'dashboard' || $template === 'dashboard-compact') {
            $historyMinutes = (int) ($statusPage->history_minutes ?? 60);
            $historyMinutes = in_array($historyMinutes, array_keys(StatusPage::historyMinutesOptions()), true)
                ? $historyMinutes
                : 60;
            $historyBars = (int) ($statusPage->history_bars ?? 30);
            $historyBars = in_array($historyBars, array_keys(StatusPage::historyBarsOptions()), true)
                ? $historyBars
                : 30;
            $durationLabel = $historyMinutes >= 60
                ? 'Il y a ' . (int) ($historyMinutes / 60) . ' h'
                : 'Il y a ' . $historyMinutes . ' min';

            $lastHistoryByMonitor = [];
            foreach ($statusPage->groups as $group) {
                foreach ($group->monitors as $monitor) {
                    $lastHistoryByMonitor[$monitor->id] = StatusPageController::buildBarHistoryForMonitor(
                        $monitor,
                        $historyMinutes,
                        $historyBars
                    );
                }
            }
            foreach ($statusPage->monitors as $monitor) {
                $lastHistoryByMonitor[$monitor->id] = StatusPageController::buildBarHistoryForMonitor(
                    $monitor,
                    $historyMinutes,
                    $historyBars
                );
            }

            $viewData['lastHistoryByMonitor'] = $lastHistoryByMonitor;
            $viewData['historyBars'] = $historyBars;
            $viewData['durationLabel'] = $durationLabel;
        }

        return view($viewName, $viewData);
    }
}
