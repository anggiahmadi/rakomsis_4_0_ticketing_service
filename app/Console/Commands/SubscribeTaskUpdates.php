<?php

namespace App\Console\Commands;

use App\Services\TaskUpdater;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

#[Signature('app:subscribe-task-updates')]
#[Description('Command description')]
class SubscribeTaskUpdates extends Command
{
    protected $signature = 'task-updates:subscribe';

    protected $description = 'Subscribe to task form updates and synchronize checklist result status';

    public function handle(TaskUpdater $updater): int
    {
        $this->info('Listening on Redis channel: task update');

        Redis::connection('task_events')->subscribe(
            ['task update'],
            fn (string $message) => $updater->handle($message),
        );

        Log::error('Task update subscription ended unexpectedly.');

        $this->error('Task update subscription ended unexpectedly.');

        return self::FAILURE;
    }
}
