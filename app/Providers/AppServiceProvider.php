<?php

namespace App\Providers;

use App\Contracts\MonitorCheckRunnerInterface;
use App\Models\Monitor;
use App\Observers\MonitorObserver;
use App\Services\Monitor\LaravelQueueCheckRunner;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MonitorCheckRunnerInterface::class, function ($app) {
            return match (config('monitor.check_runner')) {
                'go' => $app->make(\App\Services\Monitor\GoServiceCheckRunner::class),
                default => $app->make(LaravelQueueCheckRunner::class),
            };
        });
    }

    public function boot(): void
    {
        Monitor::observe(MonitorObserver::class);
    }
}
