<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentHour;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Response as InertiaResponse;

/**
 * A company's departments, and the working week each one keeps.
 *
 * A department's hours can be copied onto the cards of everyone in it, where
 * they show as opening hours and decide when each person can be booked.
 */
class DepartmentController extends Controller
{
    use ResolvesCompany;

    public function index(Request $request): InertiaResponse
    {
        $company = $this->company($request);

        $departments = $company->departments()
            ->with(['hours', 'members.user:id,name'])
            ->orderBy('position')
            ->get();

        return inertia('company/departments', [
            'company' => ['name' => $company->name],
            'departments' => $departments->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->name,
                'members' => $department->members
                    ->map(fn ($member): string => $member->user->name ?? '')
                    ->filter()->values()->all(),
                // Always all seven days, Monday first; a day never set is closed.
                'hours' => collect(range(0, 6))->map(function (int $day) use ($department): array {
                    $hour = $department->hours->firstWhere('day', $day);

                    return [
                        'day' => $day,
                        'isClosed' => $hour === null || $hour->is_closed,
                        'opensAt' => $hour?->opens_at === null ? null : substr($hour->opens_at, 0, 5),
                        'closesAt' => $hour?->closes_at === null ? null : substr($hour->closes_at, 0, 5),
                    ];
                })->all(),
                'hasSchedule' => $department->hours->isNotEmpty(),
            ])->all(),
            'unassigned' => $company->members()->whereNull('department_id')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = $this->company($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $company->departments()->create([
            ...$validated,
            'position' => (int) $company->departments()->max('position') + 1,
        ]);

        return back()->with('status', __('Department added.'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $this->authorise($request, $department);

        $department->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]));

        return back()->with('status', __('Department renamed.'));
    }

    /**
     * Remove a department, leaving its people in the company.
     */
    public function destroy(Request $request, Department $department): RedirectResponse
    {
        $this->authorise($request, $department);

        $department->delete();

        return back()->with('status', __('Department removed.'));
    }

    /**
     * Save the department's week, and copy it onto its people's cards if
     * asked to.
     */
    public function updateHours(Request $request, Department $department): RedirectResponse
    {
        $this->authorise($request, $department);

        $request->validate([
            'days' => ['required', 'array', 'size:7'],
            'days.*.day' => ['required', 'integer', 'between:0,6', 'distinct'],
            'days.*.is_closed' => ['boolean'],
            'days.*.opens_at' => ['nullable', 'date_format:H:i'],
            'days.*.closes_at' => ['nullable', 'date_format:H:i', 'after:days.*.opens_at'],
            'apply' => ['boolean'],
        ]);

        // A day with no times is closed whatever the box says, as on a card.
        $week = $request->collect('days')->map(function (array $day): array {
            $closed = (bool) ($day['is_closed'] ?? false);
            $open = $closed ? null : ($day['opens_at'] ?? null);
            $close = $closed ? null : ($day['closes_at'] ?? null);
            $closed = $closed || $open === null || $close === null;

            return [
                'day' => (int) $day['day'],
                'is_closed' => $closed,
                'opens_at' => $closed ? null : $open.':00',
                'closes_at' => $closed ? null : $close.':00',
            ];
        });

        $applied = 0;

        DB::transaction(function () use ($department, $week, $request, &$applied): void {
            foreach ($week as $day) {
                DepartmentHour::updateOrCreate(
                    ['department_id' => $department->id, 'day' => $day['day']],
                    $day,
                );
            }

            if (! $request->boolean('apply')) {
                return;
            }

            $profiles = Profile::where('company_id', $department->company_id)
                ->whereIn('user_id', $department->members()->whereNull('blocked_at')->pluck('user_id'))
                ->get();

            foreach ($profiles as $profile) {
                foreach ($week as $day) {
                    $profile->hours()->updateOrCreate(['day' => $day['day']], $day);
                }
            }

            $applied = $profiles->count();
        });

        return back()->with('status', $request->boolean('apply')
            ? __('Schedule saved and copied to :count cards.', ['count' => $applied])
            : __('Schedule saved.'));
    }

    private function authorise(Request $request, Department $department): void
    {
        abort_unless($department->company_id === $this->company($request)->id, 403);
    }
}
