<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    /**
     * Bookings run in 30-minute slots.
     */
    private const SLOT_MINUTES = 30;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'profileId' => $this->profile_id,
            'status' => $this->status,
            'name' => $this->guest_name ?? $this->visitor?->name,
            'email' => $this->guest_email ?? $this->visitor?->email,
            'phone' => $this->guest_phone,
            'service' => $this->service_name,
            // Local wall-clock time, the way the owner's calendar shows it.
            'date' => $this->scheduled_at->toDateString(),
            'startsAt' => $this->scheduled_at->format('H:i'),
            'endsAt' => $this->scheduled_at->copy()->addMinutes(self::SLOT_MINUTES)->format('H:i'),
            'isPast' => $this->isPast(),
            'bookedWithAccount' => $this->visitor_id !== null,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
