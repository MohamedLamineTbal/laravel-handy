<?php

namespace MohamedLamineTbal\FastForward;

use Illuminate\Queue\Connectors\DatabaseConnector;
use Illuminate\Queue\DatabaseQueue;

/**
 * Laravel's database queue, except that jobs are timed by the real clock. The queue
 * worker never sees the chosen date, so a job dated by it would wait for that day.
 */
class RealTimeDatabaseConnector extends DatabaseConnector
{
    public function connect(array $config)
    {
        return new class($this->connections->connection($config['connection'] ?? null), $config['table'], $config['queue'], $config['retry_after'] ?? 60, $config['after_commit'] ?? null) extends DatabaseQueue
        {
            protected function availableAt($delay = 0)
            {
                $secondsAhead = now()->getTimestamp() - time();

                return parent::availableAt($delay) - $secondsAhead;
            }
        };
    }
}
