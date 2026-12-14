<?php

namespace App\Http\Controllers;

use App\Models\PortfolioEntry;
use App\Models\PortfolioProfile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        if (Gate::denies('manage-portfolio')) {
            return Inertia::render('dashboard');
        }

        $profile = PortfolioProfile::findOrNew(PortfolioProfile::SINGLETON_ID);
        $activeEntries = PortfolioEntry::query()->active()->toBase()
            ->selectRaw('section, COUNT(*) AS total')->groupBy('section')->pluck('total', 'section');

        return Inertia::render('dashboard', [
            'siteName' => $profile->details['name'] ?? 'Softgroup',
            'visibleSections' => count(array_filter($profile->sectionVisibility())),
            'publishedContent' => (int) $activeEntries->sum(),
            'activeEntries' => (object) $activeEntries->map(fn ($count): int => (int) $count)->all(),
        ]);
    }
}
