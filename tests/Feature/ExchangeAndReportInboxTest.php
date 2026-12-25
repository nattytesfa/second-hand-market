<?php

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Models\ExchangeOffer;
use App\Models\Item;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeAndReportInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_outcome_card_uses_friendly_labels(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $reporter = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();
        $report = Report::query()->create([
            'reporter_id' => $reporter->id,
            'item_id' => $item->id,
            'reason' => 'scam',
            'description' => 'Suspicious listing',
            'status' => Report::STATUS_DISMISSED,
            'admin_message' => 'We reviewed the listing and found no violation.',
        ]);

        foreach (['en', 'am', 'om'] as $locale) {
            $this->actingAs($admin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.reports.show', $report))
                ->assertOk()
                ->assertSeeText(__('admin.reports.message_to_reported_user', [], $locale))
                ->assertSeeText(__('admin.reports.admin_message_help', [], $locale))
                ->assertDontSee('admin.reports.admin_message')
                ->assertDontSee('admin.reports.admin_message_help');
        }
    }

    public function test_dismissed_report_message_is_delivered_to_reported_users_inbox(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $reporter = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();
        $report = Report::query()->create([
            'reporter_id' => $reporter->id,
            'item_id' => $item->id,
            'reason' => 'scam',
            'status' => Report::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.reports.show', $report))
            ->patch(route('admin.reports.status', $report), [
                'status' => Report::STATUS_DISMISSED,
                'admin_message' => 'No violation found. Thank you for your patience.',
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('messages', [
            'sender_id' => $admin->id,
            'body' => __('admin.reports.inbox_dismissed_message', ['item' => $item->title])
                ."\n\n".'No violation found. Thank you for your patience.',
        ]);

        $conversation = \App\Models\Conversation::query()->firstOrFail();
        $this->actingAs($seller)
            ->get(route('conversations.index'))
            ->assertOk()
            ->assertSeeText($admin->name);
        $this->actingAs($seller)
            ->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSeeText('No violation found. Thank you for your patience.');

        $this->actingAs($seller)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSeeText(__('admin.reports.message_from_admin'))
            ->assertSeeText('No violation found. Thank you for your patience.');
    }

    public function test_item_detail_exchange_widget_uses_existing_friendly_labels(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();

        foreach (['en', 'am', 'om'] as $locale) {
            $this->actingAs($buyer)
                ->withSession(['locale' => $locale])
                ->get(route('items.show', $item))
                ->assertOk()
                ->assertSeeText(__('navigation.create_listing', [], $locale))
                ->assertDontSee('listings.create.action');

            $this->actingAs($buyer)
                ->withSession(['locale' => $locale])
                ->get(route('exchanges.index'))
                ->assertOk()
                ->assertSeeText(__('marketplace.nav.browse', [], $locale))
                ->assertDontSee('marketplace.actions.browse');
        }
    }

    public function test_exchange_offer_send_and_accept_post_messages_to_inbox(): void
    {
        $requester = User::factory()->create();
        $receiver = User::factory()->create();
        $requestedItem = Item::factory()->for($receiver)->active()->create();
        $offeredItem = Item::factory()->for($requester)->active()->create();

        $this->actingAs($requester)
            ->from(route('items.show', $requestedItem))
            ->post(route('exchange-offers.store', $requestedItem), [
                'offered_item_id' => $offeredItem->id,
                'message' => 'Would you consider swapping?',
            ])
            ->assertSessionHas('status', __('exchanges.messages.sent'));

        $offer = ExchangeOffer::query()->firstOrFail();

        $this->assertDatabaseHas('messages', [
            'sender_id' => $requester->id,
            'body' => __('exchanges.inbox.sent', [
                'name' => $requester->name,
                'offered' => $offeredItem->title,
                'requested' => $requestedItem->title,
            ])."\n\n".'Would you consider swapping?',
        ]);

        $conversation = \App\Models\Conversation::query()->firstOrFail();
        $this->actingAs($receiver)
            ->get(route('conversations.index'))
            ->assertOk()
            ->assertSeeText($requester->name);
        $this->actingAs($receiver)
            ->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertSeeText('Would you consider swapping?');

        $this->actingAs($receiver)
            ->from(route('exchanges.index'))
            ->post(route('exchange-offers.accept', $offer))
            ->assertSessionHas('status', __('exchanges.messages.accepted'));

        $this->assertSame(ItemStatus::Sold, $requestedItem->fresh()->status);
        $this->assertSame(ItemStatus::Sold, $offeredItem->fresh()->status);
        $this->assertDatabaseHas('messages', [
            'sender_id' => $receiver->id,
            'body' => __('exchanges.inbox.accepted', [
                'requested' => $requestedItem->title,
                'offered' => $offeredItem->title,
            ]),
        ]);
    }
}
