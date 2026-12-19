<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\Department;
use App\Models\Profile;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response as InertiaResponse;

/**
 * The companies on the platform, and the people inside them.
 */
class CompanyController extends Controller
{
    /**
     * Every company, searched.
     */
    public function index(Request $request): InertiaResponse
    {
        $search = trim($request->string('search')->toString());

        $query = Company::query()
            ->with('owner:id,name,email')
            ->withCount(['members', 'departments', 'profiles'])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($owner) => $owner
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
            ));

        $sort = TableSort::apply($query, $request, [
            'name' => 'companies.name',
            'members' => 'members_count',
            'profiles' => 'profiles_count',
            'created' => 'companies.created_at',
        ]);

        $companies = $query->paginate(15)->withQueryString();

        return inertia('admin/companies/index', [
            'companies' => $companies->through(fn (Company $company): array => $this->summarise($company)),
            'filters' => ['search' => $search, ...$sort],
            'counts' => [
                'all' => Company::count(),
                'members' => CompanyMember::count(),
                'departments' => Department::count(),
            ],
        ]);
    }

    /**
     * One company: its people, its departments and its profiles.
     */
    public function show(Company $company): InertiaResponse
    {
        $company->load('owner:id,name,email')->loadCount(['members', 'departments', 'profiles']);

        return inertia('admin/companies/show', [
            'company' => [
                ...$this->summarise($company),
                'members' => $company->members()
                    ->with(['user:id,name,email,blocked_at', 'department:id,name'])
                    ->orderBy('id')
                    ->get()
                    ->map(fn (CompanyMember $member): array => [
                        'id' => $member->id,
                        'userId' => $member->user_id,
                        'name' => $member->user?->name,
                        'email' => $member->user?->email,
                        'isBlocked' => $member->user?->blocked_at !== null,
                        'role' => $member->role,
                        'jobTitle' => $member->job_title,
                        'department' => $member->department?->name,
                        'joinedAt' => ($member->joined_at ?? $member->created_at)?->toFormattedDateString(),
                    ])->all(),
                'departments' => $company->departments()
                    ->withCount('profiles')
                    ->orderBy('position')
                    ->get()
                    ->map(fn (Department $department): array => [
                        'id' => $department->id,
                        'name' => $department->name,
                        'profileCount' => $department->profiles_count,
                    ])->all(),
                'profiles' => $company->profiles()
                    ->orderBy('name')
                    ->get()
                    ->map(fn (Profile $profile): array => [
                        'id' => $profile->id,
                        'name' => $profile->name,
                        'title' => $profile->title,
                        'isActive' => $profile->is_active,
                    ])->all(),
            ],
        ]);
    }

    /**
     * Correct a company's details.
     */
    public function update(Request $request, Company $company): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
        ]);

        $company->update($validated);

        return back()->with('status', __('Company details saved.'));
    }

    /**
     * The shape a company takes in the register.
     *
     * @return array<string, mixed>
     */
    private function summarise(Company $company): array
    {
        return [
            'id' => $company->id,
            'name' => $company->name,
            'slug' => $company->slug,
            'industry' => $company->industry,
            'size' => $company->size,
            'website' => $company->website,
            'owner' => $company->owner === null ? null : [
                'id' => $company->owner->id,
                'name' => $company->owner->name,
                'email' => $company->owner->email,
            ],
            'memberCount' => $company->members_count ?? 0,
            'departmentCount' => $company->departments_count ?? 0,
            'profileCount' => $company->profiles_count ?? 0,
            'createdAt' => $company->created_at?->toFormattedDateString(),
        ];
    }
}
