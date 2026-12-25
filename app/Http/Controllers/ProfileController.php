<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();

        $dismissedReportMessages = \App\Models\Report::query()
            ->where('status', \App\Models\Report::STATUS_DISMISSED)
            ->whereNotNull('admin_message')
            ->where('admin_message', '!=', '')
            ->where(function ($query) use ($user): void {
                $query->where('reported_user_id', $user->id)
                    ->orWhereHas('item', fn ($itemQuery) => $itemQuery->where('user_id', $user->id));
            })
            ->latest('id')
            ->limit(5)
            ->get(['id', 'admin_message', 'updated_at', 'reason']);

        return view('profile.show', [
            'user' => $user,
            'dismissedReportMessages' => $dismissedReportMessages,
        ]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $data = ['name' => $request->validated('name')];

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return back()->with('status', __('common.success.profile_updated'));
    }
}
