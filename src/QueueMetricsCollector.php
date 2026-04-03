<?php

namespace HostAtlas\QueueMonitor;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use GuzzleHttp\Client;

class QueueMetricsCollector
{
    private Client $http;

    public function __construct(
        private string $apiUrl,
        private ?string $apiKey,
        private string $serverName,
    ) {
        $this->http = new Client(['timeout' => 10]);
    }

    /**
     * Collect queue metrics and push them to HostAtlas.
     */
    public function report(): array
    {
        $queues = $this->collectMetrics();

        if (empty($queues) || !$this->apiKey) {
            return $queues;
        }

        $this->push($queues);

        return $queues;
    }

    /**
     * Collect metrics from the configured queue connection.
     */
    public function collectMetrics(): array
    {
        $connection = config('queue.default');
        $driver = config("queue.connections.{$connection}.driver");

        return match ($driver) {
            'redis' => $this->collectRedisMetrics($connection),
            'database' => $this->collectDatabaseMetrics(),
            'sqs' => $this->collectSqsMetrics($connection),
            default => [],
        };
    }

    private function collectRedisMetrics(string $connection): array
    {
        $redisConnection = config("queue.connections.{$connection}.connection", 'default');
        $prefix = config("queue.connections.{$connection}.queue", 'default');
        $monitorQueues = config('hostatlas-queue.queues', ['*']);

        $queues = [];

        if (in_array('*', $monitorQueues)) {
            // Auto-detect queues from Redis keys
            $pattern = "queues:*";
            $keys = Redis::connection($redisConnection)->keys($pattern);

            // Also check prefixed pattern
            if (empty($keys)) {
                $keys = Redis::connection($redisConnection)->keys("*:queues:*");
            }

            $queueNames = [];
            foreach ($keys as $key) {
                $name = preg_replace('/.*queues:/', '', $key);
                // Skip reserved/notify suffixes
                if (str_contains($name, ':reserved') || str_contains($name, ':notify') || str_contains($name, ':delayed')) {
                    continue;
                }
                $queueNames[$name] = true;
            }

            // Always include 'default' even if no keys found
            $queueNames[$prefix] = true;
            $monitorQueues = array_keys($queueNames);
        }

        foreach ($monitorQueues as $queueName) {
            $size = (int) Queue::connection($connection)->size($queueName);

            // Check for failed jobs in the failed_jobs table
            $failed = 0;
            try {
                $failed = \DB::table(config('queue.failed.table', 'failed_jobs'))
                    ->where('queue', $queueName)
                    ->count();
            } catch (\Exception) {
                // Table might not exist
            }

            $queues[] = [
                'name' => $queueName,
                'size' => $size,
                'failed' => $failed,
                'processing' => 0, // Redis doesn't easily expose this
                'system' => 'laravel',
            ];
        }

        return $queues;
    }

    private function collectDatabaseMetrics(): array
    {
        $table = config('queue.connections.database.table', 'jobs');
        $monitorQueues = config('hostatlas-queue.queues', ['*']);

        $query = \DB::table($table);

        if (!in_array('*', $monitorQueues)) {
            $query->whereIn('queue', $monitorQueues);
        }

        $queues = $query->selectRaw('queue, COUNT(*) as size, SUM(CASE WHEN attempts > 0 THEN 1 ELSE 0 END) as processing')
            ->groupBy('queue')
            ->get();

        $result = [];
        foreach ($queues as $q) {
            $failed = \DB::table(config('queue.failed.table', 'failed_jobs'))
                ->where('queue', $q->queue)
                ->count();

            $result[] = [
                'name' => $q->queue,
                'size' => (int) $q->size,
                'failed' => $failed,
                'processing' => (int) $q->processing,
                'system' => 'laravel',
            ];
        }

        return $result;
    }

    private function collectSqsMetrics(string $connection): array
    {
        $queueUrl = config("queue.connections.{$connection}.queue");
        $queueName = basename($queueUrl);

        return [
            [
                'name' => $queueName,
                'size' => (int) Queue::connection($connection)->size(),
                'failed' => 0,
                'processing' => 0,
                'system' => 'laravel',
            ],
        ];
    }

    /**
     * Push metrics to the HostAtlas API.
     */
    private function push(array $queues): void
    {
        try {
            $this->http->post("{$this->apiUrl}/api/v1/queue/push", [
                'headers' => [
                    'Authorization' => "Bearer {$this->apiKey}",
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => [
                    'server' => $this->serverName,
                    'queues' => $queues,
                ],
            ]);
        } catch (\Exception $e) {
            report($e);
        }
    }
}
