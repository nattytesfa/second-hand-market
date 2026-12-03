<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_start_a_conversation_about_an_active_listing(): void
    {
        [$buyer, $seller, $item] = $this->participants();

        $response = $this->actingAs($buyer)
            ->post(route('conversations.start', $item));

        $conversation = Conversation::query()->firstOrFail();

        $response->assertRedirect(route('conversations.show', $conversation))
            ->assertSessionHas('status', __('chat.messages.started'));

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'item_id' => $item->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
    }

    public function test_existing_conversation_is_reused(): void
    {
        [$buyer, $seller, $item] = $this->participants();

        $existing = Conversation::factory()->create([
            'item_id' => $item->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($buyer)
            ->post(route('conversations.start', $item))
            ->assertRedirect(route('conversations.show', $existing));

        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_duplicate_conversations_are_prevented(): void
    {
        [$buyer, , $item] = $this->participants();

        $this->actingAs($buyer)->post(route('conversations.start', $item))->assertRedirect();
        $this->actingAs($buyer)->post(route('conversations.start', $item))->assertRedirect();

        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseHas('conversations', [
            'item_id' => $item->id,
            'buyer_id' => $buyer->id,
        ]);
    }

    public function test_user_cannot_start_a_conversation_with_themselves(): void
    {
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();

        $this->actingAs($seller)
            ->post(route('conversations.start', $item))
            ->assertForbidden();

        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_user_cannot_start_a_conversation_with_an_unavailable_listing(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();

        $pending = Item::factory()->for($seller)->create();
        $sold = Item::factory()->for($seller)->sold()->create();

        $suspendedSeller = User::factory()->suspended()->create();
        $suspended = Item::factory()->for($suspendedSeller)->active()->create();

        foreach ([$pending, $sold, $suspended] as $item) {
            $this->actingAs($buyer)
                ->post(route('conversations.start', $item))
                ->assertNotFound();
        }

        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_guest_cannot_start_a_conversation(): void
    {
        [, , $item] = $this->participants();

        $this->post(route('conversations.start', $item))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_unverified_user_cannot_start_a_conversation(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->unverified()->create();
        $item = Item::factory()->for($seller)->active()->create();

        $this->actingAs($buyer)
            ->post(route('conversations.start', $item))
            ->assertRedirect(route('otp.create'));

        $this->assertDatabaseCount('conversations', 0);
    }

    /**
     * @return array{0: User, 1: User, 2: Item}
     */
    private function participants(): array
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();

        return [$buyer, $seller, $item];
    }
}
