<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticketing extends Model
{
    protected $guarded = [];

    protected $table = 'ticketings';

    protected $fillable = [
        'tenant_id',
        'previous_id',
        'asset_type_id',
        'asset_id',
        'division_id',
        'location_id',
        'warehouse_id',
        'floor_id',
        'room_id',
        'receive_order_id',
        'customer_id',
        'employee_id',
        'vendor_id',
        'created_from',
        'created_to',
        'allotment',
        'code',
        'subject', // Could be use as title
        'desc',
        'status',
        'picture_1',
        'picture_2',
        'picture_3',
        'timezone',
        'rating',
        'feedback',
        'is_finish',
        'total_reopen',
        'rejected_reason',
        'response_at',
        'resolved_at',
        'closed_at',
        'response_time_in_sec',
        'resolution_time_in_sec'
    ];

    public function problems()
    {
        return $this->belongsToMany(Problem::class, 'problem_ticketing', 'ticketing_id', 'problem_id');
    }
}
