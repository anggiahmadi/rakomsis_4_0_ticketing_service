<?php

use App\Services\TicketingEventPublisher;
use Illuminate\Support\Facades\Redis;

it('publishes ticketing events through the unprefixed Redis event connection', function () {
    $ticketing = [
        'id' => 3,
        'code' => 'TCK-003',
        'created_to' => 'employee',
    ];
    $payload = json_encode($ticketing, JSON_THROW_ON_ERROR);

    $connection = \Mockery::mock();
    $connection
        ->shouldReceive('publish')
        ->once()
        ->with('ticketing.created', $payload)
        ->andReturn(1);

    Redis::shouldReceive('connection')
        ->once()
        ->with('task_events')
        ->andReturn($connection);

    TicketingEventPublisher::publish('ticketing.created', $ticketing);
});
