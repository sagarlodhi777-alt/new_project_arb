<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoolMember extends Model
{
    use HasFactory;

    protected $table = 'pool_members';

    protected $fillable = [
        'pool_code',
        'queue_no',
        'memberid',
        'parent_pool_id',
        'parent_memberid',
        'slot_no',
        'required_slots',
        'filled_slots',
        'reward_amount',
        'status',
        'qualified_at',
    ];

    protected $casts = [
        'qualified_at' => 'datetime',
    ];
}
