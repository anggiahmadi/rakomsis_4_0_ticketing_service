<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class TicketingEventPublisher
{
    public static function publish(string $channel, array $ticketing): void
    {
        try {
            Redis::connection('ticketing.created')
                ->publish($channel, json_encode($ticketing, JSON_THROW_ON_ERROR));
        } catch (\Throwable $e) {
            Log::error('Failed to publish ticketing event to Redis.', [
                'channel' => $channel,
                'ticketing_id' => $ticketing['id'] ?? null,
                'exception' => $e,
            ]);
        }
    }
}
