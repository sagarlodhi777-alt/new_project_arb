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
        'position_code',
        'parent_pool_id',
        'parent_memberid',
        'parent_position_code',
        'slot_no',
        'required_slots',
        'filled_slots',
        'reward_amount',
        'retopup_amount',
        'retopup_triggered',
        'retopup_at',
        'status',
        'is_rebirth',
        'rebirth_index',
        'source_pool_member_id',
        'source_position_code',
        'entry_amount',
        'qualified_at',
    ];

    protected $casts = [
        'is_rebirth' => 'boolean',
        'retopup_triggered' => 'boolean',
        'qualified_at' => 'datetime',
        'retopup_at' => 'datetime',
    ];

    public function displayPositionCode(): string
    {
        return (string) ($this->position_code ?: $this->memberid);
    }
}
