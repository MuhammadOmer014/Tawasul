<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Concerns\ChangesAppointments;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Profile;
use App\Support\CalendarLinks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response as InertiaResponse;

/**
 * Every booking taken on the company's cards, in one place, so whoever runs
 * the team can see who is busy and step in when someone is away.
 */
class BookingController extends Controller
{
    use ChangesAppointments;
    use ResolvesCompany;

    /** The views the list can be narrowed to. */
    private const VIEWS = ['upcoming', 'pending', 'today', 'past', 'all'];

    /**
     * The team's bookings, narrowed by view, person and department.
     */
    public function index(Request $request): InertiaResponse
    {
        $company = $this->company($request);

        $view = in_array($request->query('view'), self::VIEWS, true) ? $request->query('view') : 'upcoming';
        $profileId = $request->integer('profile') ?: null;
        $departmentId = $request->integer('department') ?: null;

        // The admin's own clock decides what counts as today and upcoming.
        // Each row's "past" flag still follows its own owner's clock.
        $now = $request->user()->currentProfile?->localNow()
            ?? Appointment::wallClock((string) config('app.appointment_timezone'));

        $base = fn (): Builder => Appointment::query()
            ->whereHas('profile', fn (Builder $profile) => $profile->where('company_id', $company->id));

        $appointments = $base()
            ->with(['visitor:id,name,email', 'profile:id,name,title,avatar_path,avatar_background,department_id,user_id,timezone,phone_country', 'profile.department:id,name'])
            ->when($profileId, fn (Builder $query) => $query->where('profile_id', $profileId))
            ->when($departmentId, fn (Builder $query) => $query->whereHas('profile', fn (Builder $profile) => $profile->where('department_id', $departmentId)))
            ->when($view === 'upcoming', fn (Builder $query) => $query->where('scheduled_at', '>=', $now)->whereIn('status', ['pending', 'confirmed']))
            ->when($view === 'pending', fn (Builder $query) => $query->where('status', 'pending')->where('scheduled_at', '>=', $now))
            ->when($view === 'today', fn (Builder $query) => $query->whereBetween('scheduled_at', [$now->startOfDay(), $now->endOfDay()]))
            ->when($view === 'past', fn (Builder $query) => $query->where('scheduled_at', '<', $now))
            ->orderBy('scheduled_at', in_array($view, ['past', 'all'], true) ? 'desc' : 'asc')
            ->limit(300)
            ->get();

        return inertia('company/bookings', [
            'company' => [
                'name' => $company->name,
                'logoUrl' => $company->logoUrl(),
            ],
            'filters' => [
                'view' => $view,
                'profile' => $profileId,
                'department' => $departmentId,
            ],
            'stats' => [
                'today' => $base()->whereBetween('scheduled_at', [$now->startOfDay(), $now->endOfDay()])
                    ->whereIn('status', ['pending', 'confirmed'])->count(),
                'pending' => $base()->where('status', 'pending')->where('scheduled_at', '>=', $now)->count(),
                'week' => $base()->whereBetween('scheduled_at', [$now, $now->addDays(7)])
                    ->whereIn('status', ['pending', 'confirmed'])->count(),
            ],
            'appointments' => $appointments->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'date' => $appointment->scheduled_at->translatedFormat(__('l, F j, Y')),
                'time' => $appointment->scheduled_at->translatedFormat(__('g:i A')),
                'isPast' => $appointment->isPast(),
                'status' => $appointment->status,
                'name' => $appointment->guest_name ?? $appointment->visitor?->name,
                'email' => $appointment->guest_email ?? $appointment->visitor?->email,
                'phone' => $appointment->guest_phone,
                'service' => $appointment->service_name,
                'member' => [
                    'id' => $appointment->profile->id,
                    'name' => $appointment->profile->name,
                    'title' => $appointment->profile->title,
                    'avatarUrl' => $appointment->profile->avatarUrl(),
                    'avatarBackground' => $appointment->profile->avatar_background,
                    'department' => $appointment->profile->department?->name,
                ],
                'googleCalendarUrl' => CalendarLinks::forOwner($appointment),
            ])->all(),
            'people' => Profile::query()
                ->where('company_id', $company->id)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Profile $profile): array => ['id' => $profile->id, 'name' => $profile->name])
                ->all(),
            'departments' => $company->departments()->orderBy('position')->get(['id', 'name'])->all(),
        ]);
    }

    /**
     * Confirm, cancel or complete a booking on someone's behalf.
     */
    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorise($this->company($request), $appointment);

        return $this->changeAppointment($request, $appointment);
    }

    /**
     * Email the booker a reminder now.
     */
    public function remind(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorise($this->company($request), $appointment);

        return $this->sendReminder($appointment);
    }

    private function authorise(Company $company, Appointment $appointment): void
    {
        abort_unless($appointment->profile()->where('company_id', $company->id)->exists(), 403);
    }
}
