<?php

namespace Tests\Feature\Admin;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_browse_search_and_filter_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->create(['name' => 'Report Filer']);
        $seller = User::factory()->create(['name' => 'Reported Account Name']);
        $item = Item::factory()->for($seller)->active()->create(['title' => 'Reported item title']);

        $itemReport = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'item_id' => $item->id,
            'reported_user_id' => null,
            'reason' => 'scam',
            'status' => Report::STATUS_PENDING,
        ]);

        $userReport = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'item_id' => null,
            'reported_user_id' => $seller->id,
            'reason' => 'harassment',
            'status' => Report::STATUS_DISMISSED,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSeeText('Report Filer')
            ->assertSeeText('Reported item title');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['q' => 'Reported item']))
            ->assertOk()
            ->assertSeeText('Reported item title')
            ->assertDontSeeText($userReport->reason);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => Report::STATUS_DISMISSED]))
            ->assertOk()
            ->assertSeeText(__('reports.reasons.harassment'))
            ->assertDontSeeText('Reported item title');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['target' => Report::TARGET_ITEM]))
            ->assertOk()
            ->assertSeeText('Reported item title')
            ->assertDontSeeText('Reported Account Name');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['reason' => 'harassment']))
            ->assertOk()
            ->assertSeeText(__('reports.reasons.harassment'))
            ->assertDontSeeText('Reported item title');

        $this->assertDatabaseHas('reports', ['id' => $itemReport->id]);
        $this->assertDatabaseHas('reports', ['id' => $userReport->id]);
    }

    public function test_report_directory_paginates_results(): void
    {
        $admin = User::factory()->admin()->create();

        Report::factory()->count(25)->create();

        $firstPage = $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();
        $secondPage = $this->actingAs($admin)->get(route('admin.reports.index', ['page' => 2]))->assertOk();

        $this->assertSame(20, $firstPage->viewData('reports')->perPage());
        $this->assertSame(2, $secondPage->viewData('reports')->lastPage());
        $this->assertCount(5, $secondPage->viewData('reports')->items());
    }

    public function test_admin_can_view_item_user_and_conversation_report_details(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->create(['name' => 'Reporter Person']);
        $seller = User::factory()->create(['name' => 'Reported Seller']);
        $item = Item::factory()->for($seller)->active()->create(['title' => 'Detailed reported item']);

        $itemReport = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'item_id' => $item->id,
            'reported_user_id' => null,
            'reason' => 'scam',
            'description' => 'The listing asks for a deposit up front.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $itemReport))
            ->assertOk()
            ->assertSeeText('Reporter Person')
            ->assertSeeText('Detailed reported item')
            ->assertSeeText('The listing asks for a deposit up front.')
            ->assertSeeText(__('admin.reports.listing_actions'));

        $userReport = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'item_id' => null,
            'reported_user_id' => $seller->id,
            'reason' => 'harassment',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $userReport))
            ->assertOk()
            ->assertSeeText('Reported Seller')
            ->assertSeeText(__('admin.reports.user_actions'));

        $conversation = Conversation::factory()->create([
            'item_id' => $item->id,
            'buyer_id' => $reporter->id,
            'seller_id' => $seller->id,
        ]);

        $conversationReport = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'item_id' => null,
            'reported_user_id' => null,
            'conversation_id' => $conversation->id,
            'reason' => 'spam',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $conversationReport))
            ->assertOk()
            ->assertSeeText(__('admin.reports.participants'))
            ->assertSeeText('Reporter Person')
            ->assertSeeText('Reported Seller');
    }

    public function test_admin_can_mark_a_report_reviewed_resolved_or_dismissed(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (Report::REVIEW_STATUSES as $status) {
            $report = Report::factory()->create(['status' => Report::STATUS_PENDING]);

            $this->actingAs($admin)
                ->patch(route('admin.reports.status', $report), ['status' => $status])
                ->assertRedirect()
                ->assertSessionHas('status');

            $this->assertSame($status, $report->fresh()->status);
        }
    }

    public function test_reports_cannot_be_returned_to_pending_or_set_to_an_invalid_status(): void
    {
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->create(['status' => Report::STATUS_PENDING]);

        $this->actingAs($admin)
            ->from(route('admin.reports.show', $report))
            ->patch(route('admin.reports.status', $report), ['status' => Report::STATUS_PENDING])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from(route('admin.reports.show', $report))
            ->patch(route('admin.reports.status', $report), ['status' => 'closed'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Report::STATUS_PENDING, $report->fresh()->status);
    }

    public function test_admin_can_remove_a_reported_listing_from_the_report_screen(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $item = Item::factory()->for($seller)->active()->create();
        $report = Report::factory()->create([
            'item_id' => $item->id,
            'reported_user_id' => null,
            'reason' => 'prohibited_item',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.listings.destroy', $item))
            ->assertRedirect();

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'item_id' => null]);
    }

    public function test_admin_can_action_a_reported_users_account_from_the_report_screen(): void
    {
        $admin = User::factory()->admin()->create();
        $reportedUser = User::factory()->create();
        $report = Report::factory()->create([
            'item_id' => null,
            'reported_user_id' => $reportedUser->id,
            'reason' => 'harassment',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $reportedUser), ['status' => User::STATUS_SUSPENDED])
            ->assertRedirect();

        $this->assertSame(User::STATUS_SUSPENDED, $reportedUser->fresh()->status);
        $this->assertDatabaseHas('reports', ['id' => $report->id]);
    }

    public function test_regular_users_cannot_access_report_management(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->create();

        $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reports.show', $report))->assertForbidden();
        $this->actingAs($user)
            ->patch(route('admin.reports.status', $report), ['status' => Report::STATUS_RESOLVED])
            ->assertForbidden();

        $this->assertSame(Report::STATUS_PENDING, $report->fresh()->status);
    }

    public function test_reports_of_deleted_content_remain_viewable(): void
    {
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->create([
            'item_id' => null,
            'reported_user_id' => null,
            'conversation_id' => null,
            'reason' => 'other',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSeeText(__('admin.reports.no_target'));
    }

    public function test_report_management_pages_are_localized(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'am'])
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSeeText(__('admin.reports.heading', [], 'am'));

        $this->actingAs($admin)
            ->withSession(['locale' => 'om'])
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSeeText(__('admin.reports.heading', [], 'om'));
    }
}
