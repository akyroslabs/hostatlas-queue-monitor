<?php

namespace HostAtlas\QueueMonitor\Commands;

use HostAtlas\QueueMonitor\QueueMetricsCollector;
use Illuminate\Console\Command;

class ReportQueueMetrics extends Command
{
    protected $signature = 'hostatlas:queue-metrics';

    protected $description = 'Report queue metrics to HostAtlas';

    public function handle(QueueMetricsCollector $collector): int
    {
        $metrics = $collector->report();

        if (empty($metrics)) {
            $this->warn('No queue metrics collected.');

            return self::SUCCESS;
        }

        foreach ($metrics as $queue) {
            $this->line(sprintf(
                '  <info>%s</info>: %d pending, %d failed',
                $queue['name'],
                $queue['size'],
                $queue['failed'],
            ));
        }

        $this->info('Queue metrics reported to HostAtlas.');

        return self::SUCCESS;
    }
}
