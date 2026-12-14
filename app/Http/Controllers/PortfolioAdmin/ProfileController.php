<?php

namespace App\Http\Controllers\PortfolioAdmin;

use App\Enums\PortfolioHomeSection;
use App\Http\Requests\PortfolioAdmin\SaveProfileRequest;
use App\Models\PortfolioProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController
{
    public function edit(): View
    {
        $profile = PortfolioProfile::findOrNew(PortfolioProfile::SINGLETON_ID);

        $details = $profile->details;
        $details['telegram_url'] ??= config('portfolio.telegram_url');

        return view('portfolio-admin.profile', [
            'profile' => $profile,
            'fields' => config('portfolio.profile'),
            'sharedDetails' => $details,
            'logoUrl' => $profile->logoUrl(),
        ]);
    }

    public function update(SaveProfileRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $profile = PortfolioProfile::firstOrCreate(['id' => PortfolioProfile::SINGLETON_ID]);

        DB::transaction(function () use ($profile, $attributes): void {
            $lockedProfile = PortfolioProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $attributes['details'] = array_replace($lockedProfile->details, $attributes['details']);
            $lockedProfile->update($attributes);
        }, 3);

        return to_route('portfolio-admin.profile.edit')->with('status', __('admin.saved'));
    }

    public function updateSectionVisibility(Request $request, PortfolioHomeSection $section): RedirectResponse
    {
        $validated = $request->validate(['visible' => ['required', 'boolean']], attributes: ['visible' => __('admin.visibility')]);
        $profile = PortfolioProfile::firstOrCreate(['id' => PortfolioProfile::SINGLETON_ID]);

        DB::transaction(function () use ($profile, $section, $validated): void {
            $locked = PortfolioProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $locked->update([
                'details' => array_replace($locked->details, [$section->visibilityKey() => (bool) $validated['visible']]),
            ]);
        }, 3);

        return redirect(route('portfolio-admin.profile.edit').'#section-visibility')->with('status', __('admin.saved'));
    }
}
