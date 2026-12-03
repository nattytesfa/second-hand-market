<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_can_send_a_message(): void
    {
        [$buyer, $seller, $conversation] = $this->conversation();

        $response = $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => 'Is this still available?',
            ]);

        $response->assertRedirect(route('conversations.show', $conversation))
            ->assertSessionHas('status', __('chat.messages.sent'));

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Is this still available?',
        ]);

        $this->assertNotNull($conversation->fresh()->last_message_at);
    }

    public function test_seller_can_reply_in_the_same_conversation(): void
    {
        [, $seller, $conversation] = $this->conversation();

        $this->actingAs($seller)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => 'Yes, it is available.',
            ])
            ->assertRedirect(route('conversations.show', $conversation));

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
        ]);
    }

    public function test_nonparticipant_cannot_send_a_message(): void
    {
        [, , $conversation] = $this->conversation();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => 'I should not be here.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_empty_messages_are_rejected(): void
    {
        [$buyer, , $conversation] = $this->conversation();

        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => "   \n  ",
            ])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_message_length_is_validated(): void
    {
        [$buyer, , $conversation] = $this->conversation();

        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => str_repeat('a', (int) config('chat.message_max', 2000) + 1),
            ])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_message_sender_cannot_be_forged(): void
    {
        [$buyer, $seller, $conversation] = $this->conversation();

        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => 'Pretending to be the seller.',
                'sender_id' => $seller->id,
            ])
            ->assertSessionHasErrors('sender_id');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_message_rate_limiting_is_enforced(): void
    {
        [$buyer, , $conversation] = $this->conversation();
        $limit = (int) config('chat.rate_limits.messages', 20);

        for ($i = 1; $i <= $limit; $i++) {
            $this->actingAs($buyer)
                ->post(route('conversations.messages.store', $conversation), [
                    'body' => 'Message '.$i,
                ])
                ->assertRedirect(route('conversations.show', $conversation));
        }

        $this->actingAs($buyer)
            ->post(route('conversations.messages.store', $conversation), [
                'body' => 'One message too many.',
            ])
            ->assertStatus(429);

        $this->assertDatabaseCount('messages', $limit);
    }

    public function test_polling_returns_only_messages_newer_than_the_last_displayed_message(): void
    {
        [$buyer, $seller, $conversation] = $this->conversation();

        $first = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'First message',
        ]);

        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Second message',
        ]);

        $response = $this->actingAs($buyer)
            ->getJson(route('conversations.messages.poll', [
                'conversation' => $conversation,
                'after' => $first->id,
            ]));

        $response->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonFragment(['id' => $first->id + 1]);

        $this->assertStringNotContainsString('First message', $response->getContent());
        $this->assertStringContainsString('Second message', $response->getContent());
    }

    public function test_only_participants_can_poll_messages(): void
    {
        [, , $conversation] = $this->conversation();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->getJson(route('conversations.messages.poll', $conversation))
            ->assertForbidden();
    }

    public function test_guest_cannot_poll_messages(): void
    {
        [, , $conversation] = $this->conversation();

        $this->getJson(route('conversations.messages.poll', $conversation))
            ->assertUnauthorized();
    }

    public function test_polling_marks_only_received_messages_as_read(): void
    {
        [$buyer, $seller, $conversation] = $this->conversation();

        $received = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Received message',
        ]);

        $sent = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Sent message',
        ]);

        $this->actingAs($buyer)
            ->getJson(route('conversations.messages.poll', $conversation))
            ->assertOk();

        $this->assertNotNull($received->fresh()->read_at);
        $this->assertNull($sent->fresh()->read_at);
    }

    /**
     * @return array{0: User, 1: User, 2: Conversation}
     */
    private function conversation(): array
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();

        $conversation = Conversation::factory()->create([
            'item_id' => $item->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        return [$buyer, $seller, $conversation];
    }
}
