<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfileOrder;
use App\Notifications\OrderUpdated;
use App\Support\Locales;
use App\Support\PhoneCountries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Response as InertiaResponse;

/**
 * Order requests for the products on the owner's current profile.
 */
class OrderController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $profile = $this->currentProfile($request);

        $orders = $profile->orders()->latest('id')->get();

        return inertia('owner/shop/orders', [
            'orders' => $orders->map(fn (ProfileOrder $order): array => [
                'id' => $order->id,
                'item' => $order->item_name,
                'quantity' => $order->quantity,
                'unitPrice' => $order->unit_price,
                'total' => $order->total(),
                'currency' => $order->currency,
                'name' => $order->name,
                'email' => $order->email,
                'phone' => $order->phone === null
                    ? null
                    : trim((PhoneCountries::dialFor($order->phone_country) ?? '').' '.$order->phone),
                'note' => $order->note,
                'status' => $order->status,
                'date' => $order->created_at?->translatedFormat(__('l, F j, Y')),
                'ago' => $order->created_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    /**
     * Confirm, complete or cancel an order. Confirming and cancelling email
     * the buyer.
     */
    public function update(Request $request, ProfileOrder $order): RedirectResponse
    {
        abort_unless($order->profile_id === $this->currentProfile($request)->id, 403);

        $status = $request->validate([
            'status' => ['required', 'in:confirmed,completed,cancelled'],
        ])['status'];

        $changed = $order->status !== $status;

        $order->forceFill(['status' => $status])->save();

        $emailed = $changed && in_array($status, ['confirmed', 'cancelled'], true)
            && $this->emailBuyer($order, $status === 'confirmed' ? OrderUpdated::CONFIRMED : OrderUpdated::CANCELLED);

        $done = match ($status) {
            'confirmed' => __('Order confirmed.'),
            'completed' => __('Order marked as completed.'),
            default => __('Order cancelled.'),
        };

        return back()->with('status', $emailed
            ? $done.' '.__('An email was sent to :email.', ['email' => $order->email])
            : $done);
    }

    private function emailBuyer(ProfileOrder $order, string $change): bool
    {
        $order->loadMissing('profile');

        $locale = Locales::supports($order->locale) ? $order->locale : Locales::siteDefault();

        try {
            Notification::route('mail', $order->email)
                ->notify((new OrderUpdated($order, $change))->locale($locale));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }

    private function currentProfile(Request $request): Profile
    {
        $user = $request->user('web');

        $profile = $user->currentProfile()->first() ?? $user->profiles()->first();

        abort_if($profile === null, 404);

        return $profile;
    }
}
