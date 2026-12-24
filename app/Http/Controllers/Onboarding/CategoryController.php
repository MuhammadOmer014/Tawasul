<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\CategoryRequest;
use App\Onboarding\OnboardingSession;
use App\Support\ProfileCategories;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class CategoryController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the profession or industry picker.
     */
    public function show(OnboardingSession $onboarding): Response
    {
        $accountType = $onboarding->accountType();

        return $this->renderStep($onboarding, OnboardingStep::Category, 'onboarding/category', [
            'question' => ProfileCategories::questionFor($accountType),
            'categories' => ProfileCategories::for($accountType),
            'shownFirst' => ProfileCategories::SHOWN_FIRST,
            'isCompany' => $accountType?->ownsCompany() === true,
            'selected' => $onboarding->value('category'),
        ]);
    }

    /**
     * Store the chosen category and move on.
     */
    public function store(CategoryRequest $request, OnboardingSession $onboarding): RedirectResponse
    {
        $onboarding->remember(['category' => $request->validated('category')]);

        $onboarding->advanceFrom(OnboardingStep::Category);

        return to_route($onboarding->step()->route());
    }
}
