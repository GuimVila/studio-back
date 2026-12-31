<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameRoomClockTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_join_and_rejoin_identify_the_same_clock_owner(): void
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $created = $this->actingAs($host, 'sanctum')->postJson('/api/game/rooms')
            ->assertCreated()->assertJsonPath('data.owner_id', $host->id);
        $code = $created->json('data.code');

        foreach ([$guest, $host] as $user) {
            $this->actingAs($user, 'sanctum')->postJson("/api/game/rooms/{$code}/join")
                ->assertOk()->assertJsonPath('data.owner_id', $host->id);
        }

        $this->assertDatabaseCount('game_room_user', 2);
    }

    public function test_private_chat_is_member_only_and_uses_authenticated_identity(): void
    {
        config(['broadcasting.default' => 'null']);
        $host = User::factory()->create();
        $other = User::factory()->create();
        $this->postJson('/api/game/rooms')->assertUnauthorized();
        $code = $this->actingAs($host, 'sanctum')->postJson('/api/game/rooms')->json('data.code');
        $url = "/api/game/rooms/{$code}/chat";
        $this->actingAs($other, 'sanctum')->postJson($url, ['text' => 'hola'])->assertNotFound();
        $this->actingAs($host, 'sanctum')->postJson($url, ['text' => str_repeat('x', 221)])->assertUnprocessable();
        $this->postJson($url, ['text' => '  '])->assertUnprocessable();
        $this->postJson($url, ['text' => 'Hola!', 'from' => $other->id, 'name' => 'Fake'])
            ->assertOk()->assertJsonPath('data.from', $host->id)
            ->assertJsonPath('data.name', $host->name)->assertJsonPath('data.text', 'Hola!');
    }

    public function test_room_chat_does_not_cross_a_room_boundary_and_rejects_controls(): void
    {
        config(['broadcasting.default' => 'null']);
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $first = $this->actingAs($host, 'sanctum')->postJson('/api/game/rooms')->json('data.code');
        $second = $this->postJson('/api/game/rooms')->json('data.code');
        $this->actingAs($guest, 'sanctum')->postJson("/api/game/rooms/{$first}/join")->assertOk();
        $this->postJson("/api/game/rooms/{$second}/chat", ['text' => 'hola'])->assertNotFound();
        $this->postJson("/api/game/rooms/{$first}/chat", ['text' => "a\nb"])->assertUnprocessable();
        $this->postJson("/api/game/rooms/{$first}/chat", ['text' => 'bona cursa'])
            ->assertOk()->assertJsonPath('data.from', $guest->id);
    }

    public function test_production_cors_only_allows_the_studio_site(): void
    {
        $this->assertSame(['https://guillemvila.com', 'https://www.guillemvila.com'], config('cors.allowed_origins'));
    }
}
