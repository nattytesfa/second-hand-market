<?php

namespace Tests\Feature\Reports;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_report_a_listing(): void
    {
        [$reporter, , $item] = $this->listing();

        $response = $this->actingAs($reporter)
            ->from(route('items.show', $item))
            ->post(route('reports.item', $item), [
                'reason' => 'scam',
                'description' => 'The price looks suspicious.',
            ]);

        $response->assertRedirect(route('items.show', $item))
            ->assertSessionHas('status', __('reports.messages.submitted'));

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $reporter->id,
            'item_id' => $item->id,
            'reported_user_id' => null,
            'conversation_id' => null,
            'reason' => 'scam',
            'status' => Report::STATUS_PENDING,
        ]);
    }

    public function test_user_can_report_another_user(): void
    {
        [$reporter, $seller] = $this->listing();

        $this->actingAs($reporter)
            ->from(route('items.show', Item::query()->firstOrFail()))
            ->post(route('reports.user', $seller), [
                'reason' => 'harassment',
            ])
            ->assertSessionHas('status', __('reports.messages.submitted'));

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $reporter->id,
            'reported_user_id' => $seller->id,
            'item_id' => null,
            'conversation_id' => null,
            'reason' => 'harassment',
            'status' => Report::STATUS_PENDING,
        ]);
    }

    public function test_conversation_participant_can_report_the_conversation(): void
    {
        [$buyer, $seller, , $conversation] = $this->conversation();

        $this->actingAs($buyer)
            ->from(route('conversations.show', $conversation))
            ->post(route('reports.conversation', $conversation), [
                'reason' => 'spam',
                'description' => 'Repeated unwanted messages.',
            ])
            ->assertSessionHas('status', __('reports.messages.submitted'));

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $buyer->id,
            'conversation_id' => $conversation->id,
            'item_id' => null,
            'reported_user_id' => null,
            'reason' => 'spam',
            'status' => Report::STATUS_PENDING,
        ]);
    }

    public function test_user_cannot_report_themselves(): void
    {
        [$reporter] = $this->listing();

        $this->actingAs($reporter)
            ->post(route('reports.user', $reporter), ['reason' => 'spam'])
            ->assertForbidden();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_user_cannot_report_their_own_listing(): void
    {
        [, $seller, $item] = $this->listing();

        $this->actingAs($seller)
            ->post(route('reports.item', $item), ['reason' => 'scam'])
            ->assertForbidden();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_unauthenticated_reporting_is_rejected(): void
    {
        [, , $item] = $this->listing();

        $this->post(route('reports.item', $item), ['reason' => 'scam'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_nonparticipants_cannot_report_a_conversation(): void
    {
        [, , , $conversation] = $this->conversation();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->post(route('reports.conversation', $conversation), ['reason' => 'spam'])
            ->assertForbidden();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_duplicate_reports_are_collapsed_into_one_pending_report(): void
    {
        [$reporter, , $item] = $this->listing();

        $this->actingAs($reporter)
            ->post(route('reports.item', $item), ['reason' => 'scam'])
            ->assertSessionHas('status', __('reports.messages.submitted'));

        $this->actingAs($reporter)
            ->post(route('reports.item', $item), ['reason' => 'scam'])
            ->assertSessionHas('status', __('reports.messages.already_submitted'));

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_invalid_report_reasons_are_rejected_per_target_type(): void
    {
        [$reporter, $seller, $item] = $this->listing();

        $this->actingAs($reporter)
            ->post(route('reports.item', $item), ['reason' => 'harassment'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($reporter)
            ->post(route('reports.user', $seller), ['reason' => 'prohibited_item'])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_report_actions_are_localized(): void
    {
        [$reporter, , $item] = $this->listing();

        $this->actingAs($reporter)
            ->withSession(['locale' => 'am'])
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSeeText(__('reports.item.action', [], 'am'));

        $this->actingAs($reporter)
            ->withSession(['locale' => 'om'])
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSeeText(__('reports.item.action', [], 'om'));
    }

    /**
     * @return array{0: User, 1: User, 2: Item}
     */
    private function listing(): array
    {
        $reporter = User::factory()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();

        return [$reporter, $seller, $item];
    }

    /**
     * @return array{0: User, 1: User, 2: Item, 3: Conversation}
     */
    private function conversation(): array
    {
        [$buyer, $seller, $item] = $this->listing();

        $conversation = Conversation::factory()->create([
            'item_id' => $item->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        return [$buyer, $seller, $item, $conversation];
    }
}
