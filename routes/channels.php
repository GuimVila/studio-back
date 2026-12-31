<?php

use App\Models\GameRoom;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Game room: only members get in. Everyone sees who is there (name) and positions travel straight
// between players (client events), without touching the database.
Broadcast::channel('game.{code}', function ($user, $code) {
    $member = GameRoom::where('code', $code)
        ->whereHas('members', fn ($q) => $q->whereKey($user->id))
        ->exists();

    return $member ? ['id' => $user->id, 'name' => $user->name] : false;
});
