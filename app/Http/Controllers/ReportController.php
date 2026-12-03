<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reports\StoreConversationReportRequest;
use App\Http\Requests\Reports\StoreItemReportRequest;
use App\Http\Requests\Reports\StoreUserReportRequest;
use App\Models\Conversation;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function storeItem(StoreItemReportRequest $request, Item $item): RedirectResponse
    {
        return $this->submit($request, ['item_id' => $item->getKey()], __('reports.messages.submitted'));
    }

    public function storeUser(StoreUserReportRequest $request, User $user): RedirectResponse
    {
        return $this->submit($request, ['reported_user_id' => $user->getKey()], __('reports.messages.submitted'));
    }

    public function storeConversation(StoreConversationReportRequest $request, Conversation $conversation): RedirectResponse
    {
        return $this->submit($request, ['conversation_id' => $conversation->getKey()], __('reports.messages.submitted'));
    }

    /**
     * Exactly one target column is set for every report. Duplicate reports for
     * the same reporter, target and reason are collapsed into the existing
     * pending report instead of flooding the moderation queue.
     *
     * @param  array<string, int>  $target
     */
    private function submit(Request $request, array $target, string $submittedMessage): RedirectResponse
    {
        $attributes = array_merge([
            'reporter_id' => $request->user()->getKey(),
            'item_id' => null,
            'reported_user_id' => null,
            'conversation_id' => null,
            'reason' => $request->validated('reason'),
        ], $target);

        $report = Report::query()->firstOrCreate($attributes, [
            'description' => $request->validated('description'),
        ]);

        return back()->with(
            'status',
            $report->wasRecentlyCreated
                ? $submittedMessage
                : __('reports.messages.already_submitted')
        );
    }
}
