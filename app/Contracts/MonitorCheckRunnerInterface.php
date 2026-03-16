<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Monitor;

interface MonitorCheckRunnerInterface
{
    public function dispatch(Monitor $monitor): void;

    /**
     * @param iterable<Monitor> $monitors
     */
    public function dispatchBatch(iterable $monitors): void;
}
