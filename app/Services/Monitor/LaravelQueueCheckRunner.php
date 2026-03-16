<?php

declare(strict_types=1);

namespace App\Services\Monitor;

use App\Contracts\MonitorCheckRunnerInterface;
use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Illuminate\Support\Collection;

final class LaravelQueueCheckRunner implements MonitorCheckRunnerInterface
{
    public function dispatch(Monitor $monitor): void
    {
        CheckMonitorJob::dispatch($monitor);
    }

    public function dispatchBatch(iterable $monitors): void
    {
        $collection = $monitors instanceof Collection ? $monitors : collect($monitors);
        $total = $collection->count();
        $intervalSeconds = 300; // 5 min window
        $staggerStep = $total > 0 ? (int) ceil($intervalSeconds / $total) : 0;

        foreach ($collection->values() as $index => $monitor) {
            $delay = $staggerStep * $index;
            CheckMonitorJob::dispatch($monitor)->delay(now()->addSeconds($delay));
        }
    }
}
