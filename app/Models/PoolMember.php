<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoolMember extends Model
{
    use HasFactory;

    protected $table = 'pool_members';

    protected $fillable = [
        'pool_no',
        'memberid',
        'sponsorid',
        'parent_memberid',
        'left_id',
        'right_id',
        'position',
        'level',
        'status',
    ];
}
