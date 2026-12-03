<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMarketplaceSettingsRequest;
use App\Models\MarketplaceSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $this->authorize('manageSettings', User::class);

        return view('admin.settings.edit', [
            'settings' => MarketplaceSetting::current(),
        ]);
    }

    public function update(UpdateMarketplaceSettingsRequest $request): RedirectResponse
    {
        $settings = MarketplaceSetting::current();
        $settings->fill($request->validated())->save();

        return back()->with('status', __('admin.settings.saved'));
    }
}
