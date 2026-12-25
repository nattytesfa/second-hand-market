<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexReportsRequest;
use App\Http\Requests\Admin\UpdateReportStatusRequest;
use App\Models\Report;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReportManagementController extends Controller
{
    public function index(IndexReportsRequest $request): View
    {
        $filters = $request->validated();

        $reports = Report::query()
            ->with(['reporter', 'item', 'reportedUser', 'conversation.item'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $like = LikePattern::contains($term);

                $query->where(function (Builder $query) use ($like): void {
                    $query->whereRaw("reports.description LIKE ? ESCAPE '!'", [$like])
                        ->orWhereHas('reporter', function (Builder $reporter) use ($like): void {
                            $reporter->whereRaw("users.name LIKE ? ESCAPE '!'", [$like])
                                ->orWhereRaw("users.phone LIKE ? ESCAPE '!'", [$like]);
                        })
                        ->orWhereHas('reportedUser', function (Builder $reported) use ($like): void {
                            $reported->whereRaw("users.name LIKE ? ESCAPE '!'", [$like])
                                ->orWhereRaw("users.phone LIKE ? ESCAPE '!'", [$like]);
                        })
                        ->orWhereHas('item', function (Builder $item) use ($like): void {
                            $item->whereRaw("items.title LIKE ? ESCAPE '!'", [$like]);
                        });
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['target'] ?? null, function (Builder $query, string $target): void {
                match ($target) {
                    Report::TARGET_ITEM => $query->whereNotNull('item_id'),
                    Report::TARGET_USER => $query->whereNotNull('reported_user_id'),
                    Report::TARGET_CONVERSATION => $query->whereNotNull('conversation_id'),
                    default => null,
                };
            })
            ->when($filters['reason'] ?? null, fn (Builder $query, string $reason): Builder => $query->where('reason', $reason))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', [
            'reports' => $reports,
            'filters' => [
                'q' => $filters['q'] ?? null,
                'status' => $filters['status'] ?? null,
                'target' => $filters['target'] ?? null,
                'reason' => $filters['reason'] ?? null,
            ],
            'statuses' => [
                Report::STATUS_PENDING,
                Report::STATUS_REVIEWED,
                Report::STATUS_RESOLVED,
                Report::STATUS_DISMISSED,
            ],
            'targets' => [Report::TARGET_ITEM, Report::TARGET_USER, Report::TARGET_CONVERSATION],
            'reasons' => array_values(array_unique(array_merge(...array_values(Report::REASONS)))),
        ]);
    }

    public function show(Report $report): View
    {
        $this->authorize('view', $report);

        $report->load([
            'reporter',
            'item.user',
            'item.primaryImage',
            'reportedUser',
            'conversation.item',
            'conversation.buyer',
            'conversation.seller',
        ]);

        return view('admin.reports.show', compact('report'));
    }

    public function updateStatus(UpdateReportStatusRequest $request, Report $report): RedirectResponse
    {
        $validated = $request->validated();
        $status = $validated['status'];
        $adminMessage = isset($validated['admin_message']) ? trim((string) $validated['admin_message']) : null;

        $report->forceFill([
            'status' => $status,
            'admin_message' => $adminMessage !== '' ? $adminMessage : null,
        ])->save();

        return back()->with('status', __('admin.reports.status_updated', [
            'status' => __('admin.reports.statuses.'.$status),
        ]));
    }
}
