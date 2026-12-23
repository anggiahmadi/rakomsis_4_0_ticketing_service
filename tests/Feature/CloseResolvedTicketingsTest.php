<?php

use App\Jobs\CloseResolvedTicketings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function ticketingForAutoClose(string $code, array $attributes = []): int
{
    return DB::table('ticketings')->insertGetId(array_replace([
        'tenant_id' => 1,
        'code' => $code,
        'subject' => $code,
        'desc' => $code,
        'status' => 'resolved',
        'is_finish' => false,
        'resolved_at' => now()->subHours(25),
        'updated_at' => now()->subDays(2),
    ], $attributes));
}

test('the job closes only resolved ticketings older than 24 hours', function () {
    $this->travelTo(now()->startOfSecond());
    $eligible = ticketingForAutoClose('eligible');
    $alreadyFinished = ticketingForAutoClose('already-finished', ['is_finish' => true]);
    $boundary = ticketingForAutoClose('boundary', ['resolved_at' => now()->subHours(24)]);
    $recent = ticketingForAutoClose('recent', ['resolved_at' => now()->subHours(23)]);
    $noResolution = ticketingForAutoClose('no-resolution', ['resolved_at' => null]);
    $open = ticketingForAutoClose('open', ['status' => 'open']);
    $closed = ticketingForAutoClose('closed', ['status' => 'closed', 'closed_at' => now()->subDays(2)]);
    $deleted = ticketingForAutoClose('deleted', ['deleted_at' => now()->subHour()]);
    $previousClose = ticketingForAutoClose('previous-close', ['closed_at' => now()->subDays(3)]);

    (new CloseResolvedTicketings)->handle();

    foreach ([$eligible, $alreadyFinished, $previousClose] as $id) {
        $this->assertDatabaseHas('ticketings', [
            'id' => $id, 'status' => 'closed', 'is_finish' => true,
            'closed_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString(),
        ]);
    }

    foreach ([$boundary, $recent, $noResolution, $deleted] as $id) {
        $this->assertDatabaseHas('ticketings', ['id' => $id, 'status' => 'resolved', 'is_finish' => false, 'closed_at' => null]);
    }
    $this->assertDatabaseHas('ticketings', ['id' => $open, 'status' => 'open', 'is_finish' => false, 'closed_at' => null]);
    $this->assertDatabaseHas('ticketings', ['id' => $closed, 'status' => 'closed', 'closed_at' => now()->subDays(2)->toDateTimeString()]);

    $this->travel(1)->hours();
    (new CloseResolvedTicketings)->handle();

    $this->assertDatabaseHas('ticketings', ['id' => $eligible, 'closed_at' => now()->subHour()->toDateTimeString()]);
    $this->assertDatabaseHas('ticketings', ['id' => $boundary, 'status' => 'closed', 'closed_at' => now()->toDateTimeString()]);
});

test('the scheduler queues the auto-close job every five minutes', function () {
    Queue::fake();

    expect(Artisan::call('schedule:list'))->toBe(0);

    $event = collect(app(Schedule::class)->events())
        ->firstWhere('description', CloseResolvedTicketings::class);

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/5 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();

    Queue::assertNothingPushed();
    $event->run(app());
    Queue::assertPushed(CloseResolvedTicketings::class);
});
