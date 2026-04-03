<?php

namespace HostAtlas\QueueMonitor;

use Illuminate\Support\ServiceProvider;

class QueueMonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/hostatlas-queue.php', 'hostatlas-queue');

        $this->app->singleton(QueueMetricsCollector::class, function ($app) {
            return new QueueMetricsCollector(
                config('hostatlas-queue.api_url'),
                config('hostatlas-queue.api_key'),
                config('hostatlas-queue.server_name'),
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/hostatlas-queue.php' => config_path('hostatlas-queue.php'),
            ], 'hostatlas-queue-config');

            $this->commands([
                Commands\ReportQueueMetrics::class,
            ]);
        }
    }
}
