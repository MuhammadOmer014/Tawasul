<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AppointmentResource;
use App\Http\Resources\Api\V1\InquiryResource;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Models\Appointment;
use App\Models\ProfileInquiry;
use App\Notifications\AppointmentUpdated;
use App\Support\Locales;
use App\Support\OwnerInbox;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Bookings, enquiries and reviews left on any of the user's cards.
 */
class InboxController extends Controller
{
    public function appointments(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:pending,confirmed,cancelled,completed']]);

        $query = OwnerInbox::appointments($request->user())
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status));

        return $this->page(AppointmentResource::collection($query->paginate($this->perPage($request))));
    }

    /**
     * Confirm, cancel or complete a booking, or move it to another time.
     *
     * Confirming, moving and cancelling email the booker; completing is
     * bookkeeping and does not.
     */
    public function updateAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        abort_unless($request->user()->profiles()->whereKey($appointment->profile_id)->exists(), 403);

        $data = $request->validate([
            'status' => ['required_without:date', 'nullable', 'in:confirmed,cancelled,completed'],
            'date' => ['required_with:time', 'nullable', 'date_format:Y-m-d'],
            'time' => ['required_with:date', 'nullable', 'date_format:H:i'],
        ]);

        if (filled($data['date'] ?? null)) {
            $this->reschedule($appointment, $data['date'], $data['time']);
        } else {
            $changed = $appointment->status !== $data['status'];

            $appointment->forceFill(['status' => $data['status']])->save();

            if ($changed && in_array($data['status'], ['confirmed', 'cancelled'], true)) {
                $this->emailBooker($appointment, $data['status'] === 'confirmed'
                    ? AppointmentUpdated::CONFIRMED
                    : AppointmentUpdated::CANCELLED);
            }
        }

        return response()->json([
            'data' => new AppointmentResource($appointment->fresh(['visitor:id,name,email'])),
        ]);
    }

    public function inquiries(Request $request): JsonResponse
    {
        $query = OwnerInbox::inquiries($request->user())
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'));

        return $this->page(InquiryResource::collection($query->paginate($this->perPage($request))));
    }

    public function readInquiry(Request $request, ProfileInquiry $inquiry): JsonResponse
    {
        abort_unless($request->user()->profiles()->whereKey($inquiry->profile_id)->exists(), 403);

        if ($inquiry->read_at === null) {
            $inquiry->forceFill(['read_at' => now()])->save();
        }

        return response()->json(['data' => new InquiryResource($inquiry)]);
    }

    public function reviews(Request $request): JsonResponse
    {
        return $this->page(ReviewResource::collection(
            OwnerInbox::reviews($request->user())->paginate($this->perPage($request)),
        ));
    }

    public function counts(Request $request): JsonResponse
    {
        return response()->json(['data' => OwnerInbox::counts($request->user())]);
    }

    /**
     * Move a booking to a new time. The owner picks it, so that also counts
     * as confirming it.
     */
    private function reschedule(Appointment $appointment, string $date, string $time): void
    {
        $moment = CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time)->startOfMinute();

        if (! $moment->greaterThan($appointment->localNow())) {
            throw ValidationException::withMessages(['date' => [__('Choose a time in the future.')]]);
        }

        $clash = Appointment::where('profile_id', $appointment->profile_id)
            ->where('scheduled_at', $moment)
            ->whereKeyNot($appointment->getKey())
            ->exists();

        if ($clash) {
            throw ValidationException::withMessages(['time' => [__('You already have an appointment at that time.')]]);
        }

        if ($moment->equalTo($appointment->scheduled_at)) {
            return;
        }

        // A new time deserves its own reminders.
        $appointment->forceFill([
            'scheduled_at' => $moment,
            'status' => 'confirmed',
            'reminded_at' => null,
            'reminded_soon_at' => null,
        ])->save();

        $this->emailBooker($appointment, AppointmentUpdated::RESCHEDULED);
    }

    /**
     * Tell the booker what changed, in the language they booked in. A mail
     * server being down must not undo the owner's change, so a failure is
     * logged rather than thrown.
     */
    private function emailBooker(Appointment $appointment, string $change): void
    {
        $appointment->loadMissing(['profile', 'visitor']);
        $email = $appointment->guest_email ?? $appointment->visitor?->email;

        if ($email === null) {
            return;
        }

        $locale = Locales::supports($appointment->locale) ? $appointment->locale : Locales::siteDefault();

        try {
            Notification::route('mail', $email)
                ->notify((new AppointmentUpdated($appointment, $change))->locale($locale));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function perPage(Request $request): int
    {
        return max(1, min(100, (int) $request->query('per_page', 20)));
    }

    /**
     * A resource collection as { data, meta }, the shape the app reads.
     */
    private function page($collection): JsonResponse
    {
        $paginator = $collection->resource;

        return response()->json([
            'data' => $collection->resolve(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
