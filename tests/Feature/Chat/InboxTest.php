<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_sees_only_their_own_conversations(): void
    {
        [$buyer, $seller, $item, $conversation] = $this->conversation([
            'title' => 'Buyer bicycle conversation',
        ]);

        $otherItem = Item::factory()->for(User::factory()->create())->active()->create([
            'title' => 'Unrelated camera conversation',
        ]);

        $this->actingAs($buyer)
            ->get(route('conversations.index'))
            ->assertOk()
            ->assertSeeText($item->title)
            ->assertSeeText($seller->name)
            ->assertDontSeeText($otherItem->title);

        $this->assertSame($conversation->id, Conversation::query()->firstOrFail()->id);
    }

    public function test_seller_sees_conversations_where_they_are_the_seller(): void
    {
        [, $seller, $item] = $this->conversation([
            'title' => 'Seller laptop conversation',
        ]);

        $this->actingAs($seller)
            ->get(route('conversations.index'))
            ->assertOk()
            ->assertSeeText($item->title)
            ->assertSeeText(__('chat.seller'));
    }

    public function test_unrelated_users_cannot_open_a_conversation(): void
    {
        [, , , $conversation] = $this->conversation();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('conversations.show', $conversation))
            ->assertForbidden();
    }

    public function test_unread_counts_are_correct_and_exclude_sent_messages(): void
    {
        [$buyer, $seller, , $conversation] = $this->conversation();

        Message::factory()->count(2)->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
        ]);

        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
        ]);

        $response = $this->actingAs($buyer)->get(route('conversations.index'));

        $response->assertOk()
            ->assertSeeText(__('chat.unread'))
            ->assertViewHas('conversations', function ($paginator) use ($conversation): bool {
                $row = $paginator->getCollection()->firstWhere('id', $conversation->id);

                return $row !== null && (int) $row->unread_count === 2;
            });
    }

    public function test_opening_a_conversation_marks_only_received_messages_as_read(): void
    {
        [$buyer, $seller, , $conversation] = $this->conversation();

        $received = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Message from seller',
        ]);

        $sent = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Message from buyer',
        ]);

        $this->actingAs($buyer)
            ->get(route('conversations.show', $conversation))
            ->assertOk();

        $this->assertNotNull($received->fresh()->read_at);
        $this->assertNull($sent->fresh()->read_at, 'A user must not mark their own sent message as read.');

        $this->actingAs($seller)
            ->get(route('conversations.show', $conversation))
            ->assertOk();

        $this->assertNotNull($sent->fresh()->read_at);
    }

    public function test_guest_cannot_open_the_inbox(): void
    {
        $this->get(route('conversations.index'))
            ->assertRedirect(route('login'));
    }

    public function test_chat_interface_is_localized(): void
    {
        [$buyer, , , $conversation] = $this->conversation();

        $this->actingAs($buyer)
            ->withSession(['locale' => 'am'])
            ->get(route('conversations.index'))
            ->assertOk()
            ->assertSeeText(__('chat.heading', [], 'am'));

        $this->actingAs($buyer)
            ->withSession(['locale' => 'am'])
            ->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSeeText(__('chat.send', [], 'am'))
            ->assertSee(__('chat.type_message', [], 'am'));

        $this->actingAs($buyer)
            ->withSession(['locale' => 'om'])
            ->get(route('conversations.index'))
            ->assertOk()
            ->assertSeeText(__('chat.heading', [], 'om'));

        $this->actingAs($buyer)
            ->withSession(['locale' => 'om'])
            ->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSeeText(__('chat.send', [], 'om'))
            ->assertSee(__('chat.type_message', [], 'om'));
    }

    /**
     * @param  array<string, mixed>  $itemOverrides
     * @return array{0: User, 1: User, 2: Item, 3: Conversation}
     */
    private function conversation(array $itemOverrides = []): array
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create($itemOverrides);

        $conversation = Conversation::factory()->create([
            'item_id' => $item->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        return [$buyer, $seller, $item, $conversation];
    }
}
