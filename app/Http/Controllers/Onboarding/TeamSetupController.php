<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\TeamSetupRequest;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use App\Onboarding\OnboardingSession;
use App\Support\TeamInvites;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class TeamSetupController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the department and teammate setup form.
     */
    public function show(Request $request, OnboardingSession $onboarding): Response
    {
        $company = $this->company($request->user('web'));

        return $this->renderStep($onboarding, OnboardingStep::CompanySetup, 'onboarding/team', [
            'companyName' => $company?->name,
            'departments' => $company?->departments()->orderBy('position')->pluck('name')->all() ?? [],
            'suggestions' => array_map(
                fn (string $department): string => __($department),
                ['Sales', 'Marketing', 'Engineering', 'Support', 'Operations'],
            ),
        ]);
    }

    /**
     * Store the departments and queue invites for the listed teammates.
     */
    public function store(TeamSetupRequest $request): RedirectResponse
    {
        $user = $request->user('web');
        $company = $this->company($user);

        if ($company === null) {
            return to_route('onboarding.profile');
        }

        $data = $request->validated();

        DB::transaction(function () use ($company, $data): void {
            $company->departments()->delete();

            foreach ($data['departments'] as $position => $name) {
                Department::create([
                    'company_id' => $company->id,
                    'name' => $name,
                    'position' => $position,
                ]);
            }
        });

        // Each teammate gets their own setup link to finish their account.
        foreach ($data['invites'] as $email) {
            TeamInvites::add($company, $user, mb_strtolower($email));
        }

        $user->advanceOnboardingFrom(OnboardingStep::CompanySetup);

        return to_route($user->onboarding_step->route());
    }

    /**
     * Skip departments and invites; they can be added from the dashboard.
     */
    public function skip(Request $request): RedirectResponse
    {
        $user = $request->user('web');

        $user->advanceOnboardingFrom(OnboardingStep::CompanySetup);

        return to_route($user->onboarding_step->route());
    }

    /**
     * The company the user owns.
     */
    private function company(User $user): ?Company
    {
        return $user->ownedCompanies()->first();
    }
}
