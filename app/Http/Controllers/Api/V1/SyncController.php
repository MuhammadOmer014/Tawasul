<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AppointmentResource;
use App\Http\Resources\Api\V1\InquiryResource;
use App\Http\Resources\Api\V1\ProfileResource;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Http\Resources\Api\V1\UserResource;
use App\Support\OwnerInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Everything the app's dashboard shows, in one call, so a refresh brings in
 * whatever changed on the web without a dozen round trips.
 */
class SyncController extends Controller
{
    /**
     * How much of each list the dashboard needs.
     */
    private const RECENT = 50;

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'profiles' => ProfileResource::collection(ProfileController::withStats($request)->get())->resolve(),
                'currentProfileId' => $user->current_profile_id,
                'appointments' => AppointmentResource::collection(OwnerInbox::appointments($user)->limit(self::RECENT)->get())->resolve(),
                'inquiries' => InquiryResource::collection(OwnerInbox::inquiries($user)->limit(self::RECENT)->get())->resolve(),
                'reviews' => ReviewResource::collection(OwnerInbox::reviews($user)->limit(self::RECENT)->get())->resolve(),
                'counts' => OwnerInbox::counts($user),
            ],
        ]);
    }
}
