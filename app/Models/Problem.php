<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Problem extends Model
{
    protected $guarded = [];

    protected $table = 'problems';

    protected $fillable = [
        'tenant_id',
        'parent_id',
        'division_id',
        'division_name',
        'code',
        'name',
        'desc',
        'picture_path'
    ];

    public function children()
    {
        return $this->hasMany(Problem::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(Problem::class, 'parent_id');
    }

    public function ticketings()
    {
        return $this->belongsToMany(Ticketing::class, 'problem_ticketing', 'problem_id', 'ticketing_id');
    }
}
