<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicProfile\OrderRequest;
use App\Models\ProfileOffering;
use App\Support\ConnectorDelivery;
use App\Support\PhoneCountries;
use App\Support\PublicProfiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * A visitor asking to buy a product from a profile's shop.
 *
 * Nothing is charged here: the order waits for the owner, who confirms it and
 * arranges payment and delivery with the buyer.
 */
class OrderController extends Controller
{
    public function store(OrderRequest $request, string $key): RedirectResponse
    {
        $profile = PublicProfiles::resolve($request, ['user']);

        $product = $profile->offerings()
            ->active()
            ->where('type', ProfileOffering::PRODUCT)
            ->find($request->integer('offering_id'));

        if ($product === null) {
            throw ValidationException::withMessages([
                'offering_id' => __('That product is no longer available.'),
            ]);
        }

        $visitor = $request->user('visitor');

        $order = $profile->orders()->create([
            'profile_offering_id' => $product->id,
            'visitor_id' => $visitor?->id,
            'item_name' => $product->name,
            'unit_price' => $product->price,
            'currency' => $product->currency,
            'quantity' => $request->integer('quantity'),
            // The name and email come from the account when there is one,
            // never from the payload.
            'name' => $visitor->name ?? $request->validated('name'),
            'email' => $visitor->email ?? $request->validated('email'),
            'phone_country' => $request->validated('phone_country'),
            'phone' => $request->validated('phone'),
            'note' => $request->validated('note'),
            'status' => 'new',
            'locale' => app()->getLocale(),
        ]);

        $total = $order->total();

        ConnectorDelivery::notify($profile, 'order.received', [
            'name' => $order->name,
            'email' => $order->email,
            'phone' => $order->phone === null
                ? null
                : trim((PhoneCountries::dialFor($order->phone_country) ?? '').' '.$order->phone),
            'item' => $order->item_name,
            'quantity' => $order->quantity,
            'total' => $total === null ? null : $order->currency.' '.$total,
            'note' => $order->note,
            // One line for spreadsheets and other connectors that read a
            // single message field.
            'message' => trim($order->quantity.' × '.$order->item_name
                .($total === null ? '' : ' ('.$order->currency.' '.$total.')')
                .($order->note === null ? '' : ' — '.$order->note)),
        ]);

        return back()->with('ordered', [
            'item' => $order->item_name,
            'quantity' => $order->quantity,
            'email' => $order->email,
        ]);
    }
}
