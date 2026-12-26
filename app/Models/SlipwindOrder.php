<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlipwindOrder extends Model
{
    protected $guarded = [];

    protected $casts = ['decided_at' => 'datetime'];

    /** Another order that sent exactly the same picture. */
    public function sameShot(): ?self
    {
        return self::query()->where('screenshot_hash', $this->screenshot_hash)->whereKeyNot($this->getKey())->first();
    }
}
