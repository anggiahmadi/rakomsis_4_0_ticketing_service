<?php

namespace App\Jobs;

use App\Models\Ticketing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CloseResolvedTicketings implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $now = now();

        Ticketing::where('status', 'resolved')
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<', $now->copy()->subHours(24))
            ->whereNull('deleted_at')
            ->update([
                'status' => 'closed',
                'is_finish' => true,
                'rating' => 5,
                'closed_at' => $now,
                'updated_at' => $now,
            ]);
    }
}
