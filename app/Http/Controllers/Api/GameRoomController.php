<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameRoom;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Shared game rooms: whoever creates one gets a code; friends join with that code.
class GameRoomController extends Controller
{
    public function store(Request $request)
    {
        // short code that is easy to read out loud: no look-alike characters (0/O, 1/I/L)
        do {
            $code = collect(str_split('ABCDEFGHJKMNPQRSTUVWXYZ23456789'))->random(6)->implode('');
        } while (GameRoom::where('code', $code)->exists());

        $room = DB::transaction(function () use ($request, $code) {
            $room = GameRoom::create(['code' => $code, 'owner_id' => $request->user()->id]);
            $room->members()->attach($request->user()->id);

            return $room;
        });

        return response()->json(['data' => ['code' => $room->code, 'owner_id' => (int) $room->owner_id]], 201);
    }

    public function join(Request $request, string $code)
    {
        $room = GameRoom::where('code', Str::upper($code))->first();
        if (! $room) {
            return response()->json(['message' => 'room_not_found'], 404);
        }
        $room->members()->syncWithoutDetaching([$request->user()->id]);

        return response()->json(['data' => ['code' => $room->code, 'owner_id' => (int) $room->owner_id]]);
    }

    // No transcript on the server. An authenticated sender cannot choose another name or room.
    public function chat(Request $request, string $code)
    {
        $room = GameRoom::where('code', Str::upper($code))
            ->whereHas('members', fn ($query) => $query->whereKey($request->user()->id))
            ->firstOrFail();
        $body = $request->validate(['text' => ['required', 'string', 'max:220', 'not_regex:/[[:cntrl:]]/u']]);
        $message = [
            'id' => (string) Str::uuid(),
            'from' => (int) $request->user()->id,
            'name' => $request->user()->name,
            'text' => trim($body['text']),
        ];
        Broadcast::connection()->broadcast([new PresenceChannel('game.'.$room->code)], 'room.message', $message);

        return response()->json(['data' => $message]);
    }
}
