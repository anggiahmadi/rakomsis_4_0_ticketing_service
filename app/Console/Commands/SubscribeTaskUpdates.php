<?php

namespace App\Console\Commands;

use App\Services\TaskUpdater;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

#[Signature('task-updates:subscribe')]
#[Description('Subscribe to task form updates and synchronize checklist result status')]
class SubscribeTaskUpdates extends Command
{
    public function handle(TaskUpdater $updater): int
    {
        ini_set('default_socket_timeout', '-1');

        $this->info('Listening on Redis channel: task update');

        while (true) {
            try {
                $redis = Redis::connection('task_events');

                $redis->client()->setOption(\Redis::OPT_READ_TIMEOUT, -1);

                $redis->subscribe(
                    ['task update'],
                    function (string $message) use ($updater) {
                        Log::info('Task update received', ['message' => $message]);

                        try {
                            $updater->handle($message);
                        } catch (\Throwable $e) {
                            Log::error('Failed to process task update.', [
                                'message' => $message,
                                'exception' => $e,
                            ]);
                        }
                    },
                );
            } catch (\Throwable $e) {
                Log::warning('Task update subscription dropped, reconnecting.', [
                    'error' => $e->getMessage(),
                ]);
                $this->warn('Connection dropped, reconnecting in 3s...');
                sleep(3);
            }
        }
    }
}
