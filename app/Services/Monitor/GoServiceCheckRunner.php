<?php

declare(strict_types=1);

namespace App\Services\Monitor;

use App\Contracts\MonitorCheckRunnerInterface;
use App\Models\Monitor;
use RuntimeException;

/**
 * Placeholder for future Go service integration.
 * Set MONITOR_CHECK_RUNNER=go when the Go worker is deployed and this is implemented.
 */
final class GoServiceCheckRunner implements MonitorCheckRunnerInterface
{
    public function dispatch(Monitor $monitor): void
    {
        throw new RuntimeException('Go check runner is not implemented yet. Use MONITOR_CHECK_RUNNER=laravel.');
    }

    public function dispatchBatch(iterable $monitors): void
    {
        throw new RuntimeException('Go check runner is not implemented yet. Use MONITOR_CHECK_RUNNER=laravel.');
    }
}
