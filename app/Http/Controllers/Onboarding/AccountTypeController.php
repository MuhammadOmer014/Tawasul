<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\AccountType;
use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\AccountTypeRequest;
use App\Onboarding\OnboardingSession;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class AccountTypeController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the account type picker.
     */
    public function show(OnboardingSession $onboarding): Response
    {
        return $this->renderStep($onboarding, OnboardingStep::AccountType, 'onboarding/account-type', [
            'selected' => $onboarding->accountType()?->value,
            'accountTypes' => array_map(fn (AccountType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'description' => $type->description(),
                'icon' => $type->icon(),
            ], AccountType::selectable()),
        ]);
    }

    /**
     * Store the chosen account type and move on.
     */
    public function store(AccountTypeRequest $request, OnboardingSession $onboarding): RedirectResponse
    {
        $onboarding->remember([
            'account_type' => $request->validated('account_type'),
        ]);

        $onboarding->advanceFrom(OnboardingStep::AccountType);

        return to_route($onboarding->step()->route());
    }
}
