<?php

namespace Tests\Feature\Admin;

use App\Models\ExchangeOffer;
use App\Models\Item;
use App\Models\Message;
use App\Models\User;
use App\Notifications\AdminExchangeNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExchangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_are_notified_and_can_monitor_exchange_offers(): void
    {
        $admin = User::factory()->admin()->create();
        $requester = User::factory()->create();
        $receiver = User::factory()->create();
        $requestedItem = Item::factory()->for($receiver)->active()->create(['title' => 'Camera lens']);
        $offeredItem = Item::factory()->for($requester)->active()->create(['title' => 'Vintage radio']);

        $this->actingAs($requester)
            ->post(route('exchange-offers.store', $requestedItem), [
                'offered_item_id' => $offeredItem->id,
                'message' => 'Interested in swapping',
            ])
            ->assertSessionHas('status');

        $offer = ExchangeOffer::query()->firstOrFail();
        $this->assertCount(1, $admin->notifications()->where('type', AdminExchangeNotice::class)->get());

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText(__('admin.dashboard.stats.pending_exchanges'));

        $this->actingAs($admin)
            ->get(route('admin.exchanges.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSeeText('Camera lens')
            ->assertSeeText('Vintage radio')
            ->assertSeeText(__('admin.exchanges.notifications.created', [
                'requester_name' => $requester->name,
                'requested_item_title' => 'Camera lens',
                'offered_item_title' => 'Vintage radio',
            ]));

        $this->assertSame(0, $admin->notifications()->where('type', AdminExchangeNotice::class)->whereNull('read_at')->count());

        $this->actingAs($admin)
            ->get(route('admin.exchanges.show', $offer))
            ->assertOk()
            ->assertSeeText('Interested in swapping')
            ->assertSeeText(__('admin.exchanges.cancel_offer'));

        foreach (['en', 'am', 'om'] as $locale) {
            $this->actingAs($admin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.exchanges.index'))
                ->assertOk()
                ->assertDontSee('admin.exchanges.')
                ->assertDontSee('admin.nav.exchanges');

            $this->actingAs($admin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.exchanges.show', $offer))
                ->assertOk()
                ->assertDontSee('admin.exchanges.');
        }

        $this->actingAs($admin)
            ->from(route('admin.exchanges.show', $offer))
            ->post(route('admin.exchanges.cancel', $offer))
            ->assertSessionHas('status', __('admin.exchanges.messages.cancelled'));

        $this->assertSame(ExchangeOffer::STATUS_CANCELLED, $offer->fresh()->status);
        $this->assertDatabaseHas('messages', [
            'sender_id' => $admin->id,
            'body' => __('exchanges.inbox.admin_cancelled', [
                'requested' => 'Camera lens',
                'offered' => 'Vintage radio',
            ]),
        ]);
    }

    public function test_admins_are_notified_when_an_offer_is_accepted(): void
    {
        $admin = User::factory()->admin()->create();
        $requester = User::factory()->create();
        $receiver = User::factory()->create();
        $requestedItem = Item::factory()->for($receiver)->active()->create(['title' => 'Bicycle']);
        $offeredItem = Item::factory()->for($requester)->active()->create(['title' => 'Guitar']);

        $this->actingAs($requester)
            ->post(route('exchange-offers.store', $requestedItem), ['offered_item_id' => $offeredItem->id]);

        $offer = ExchangeOffer::query()->firstOrFail();

        $this->actingAs($receiver)
            ->post(route('exchange-offers.accept', $offer))
            ->assertSessionHas('status');

        $this->assertTrue(
            $admin->notifications()
                ->where('type', AdminExchangeNotice::class)
                ->get()
                ->contains(fn ($notice) => ($notice->data['event'] ?? null) === 'accepted')
        );
    }

    public function test_regular_users_cannot_access_admin_exchange_routes(): void
    {
        $user = User::factory()->create();
        $offer = ExchangeOffer::query()->create([
            'requested_item_id' => Item::factory()->active()->create()->id,
            'offered_item_id' => Item::factory()->active()->create()->id,
            'requester_id' => $user->id,
            'receiver_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($user)->get(route('admin.exchanges.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.exchanges.show', $offer))->assertForbidden();
        $this->actingAs($user)->post(route('admin.exchanges.cancel', $offer))->assertForbidden();
    }
}
