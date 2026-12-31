<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    public const MIN_PLAYERS = 1;
    public const MAX_PLAYERS = 2;

    protected $fillable = ['code', 'maze', 'size', 'branch_weight', 'hallway_weight'];

    protected $casts = ['maze' => 'array'];

    public function players()
    {
        return $this->hasMany(Player::class, 'room_id');
    }
}