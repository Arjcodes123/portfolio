<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One friend asking to join a Slipwind room. */
class SlipwindRoomJoin extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['seen_at' => 'datetime'];
}
