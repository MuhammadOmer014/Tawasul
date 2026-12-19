<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\ProfileHour;
use App\Models\ProfileOffering;
use App\Models\ProfileOrder;
use App\Models\User;
use App\Notifications\OrderUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Notification::fake();
        Date::setTestNow('2026-08-05 08:00:00');

        $this->owner = User::factory()->create(['username' => 'layla']);
        $this->owner->completeOnboarding();

        $this->profile = $this->owner->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Layla Haddad',
        ]);

        $this->owner->forceFill(['current_profile_id' => $this->profile->id])->save();
    }

    protected function tearDown(): void
    {
        Date::setTestNow();

        parent::tearDown();
    }

    private function offering(string $type, array $attributes = []): ProfileOffering
    {
        return $this->profile->offerings()->create([
            'type' => $type,
            'name' => $type === 'service' ? 'Consultation' : 'Gift box',
            'price' => '120.00',
            'currency' => 'AED',
            ...$attributes,
        ]);
    }

    public function test_the_owner_adds_a_product_with_a_picture(): void
    {
        $this->actingAs($this->owner)->post('/my/shop', [
            'type' => 'product',
            'name' => 'Gift box',
            'price' => '49.5',
            'currency' => 'AED',
            'duration_minutes' => '30',
            'image' => UploadedFile::fake()->image('box.jpg'),
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $product = $this->profile->offerings()->sole();

        $this->assertSame('49.50', $product->price);
        // A duration only means something for a service.
        $this->assertNull($product->duration_minutes);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_a_price_needs_a_known_currency(): void
    {
        $this->actingAs($this->owner)
            ->post('/my/shop', ['type' => 'service', 'name' => 'Cut', 'price' => '10', 'currency' => 'XYZ'])
            ->assertSessionHasErrors('currency');
    }

    public function test_editing_keeps_the_type_and_can_drop_the_picture(): void
    {
        $service = $this->offering('service', ['image_path' => UploadedFile::fake()->image('a.jpg')->store('offerings', 'public')]);
        $old = $service->image_path;

        $this->actingAs($this->owner)->post("/my/shop/{$service->id}", [
            'name' => 'Long consultation',
            'duration_minutes' => '90',
            'remove_image' => '1',
        ])->assertSessionHasNoErrors();

        $service->refresh();
        $this->assertSame('service', $service->type);
        $this->assertSame(90, $service->duration_minutes);
        $this->assertNull($service->price);
        $this->assertFalse($service->is_active);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_someone_else_cannot_edit_the_shop(): void
    {
        $product = $this->offering('product');
        $other = User::factory()->create();
        $other->completeOnboarding();
        $other->profiles()->create(['code' => Profile::generateCode(), 'type' => 'personal', 'name' => 'Other']);

        $this->actingAs($other)->post("/my/shop/{$product->id}", ['name' => 'Mine'])->assertForbidden();
        $this->actingAs($other)->delete("/my/shop/{$product->id}")->assertForbidden();
    }

    public function test_visitors_see_only_what_is_shown(): void
    {
        $this->offering('service');
        $this->offering('product', ['is_active' => false]);

        $this->get('/@layla')->assertInertia(fn (Assert $page) => $page
            ->has('offerings', 1)
            ->where('offerings.0.type', 'service')
            ->where('offerings.0.price', '120.00'));
    }

    public function test_a_guest_orders_a_product(): void
    {
        $product = $this->offering('product');

        $this->post('/@layla/order', [
            'offering_id' => $product->id,
            'quantity' => 2,
            'name' => 'Rami Nassar',
            'email' => 'rami@example.com',
            'phone_country' => 'AE',
            'phone' => '50 123 4567',
            'note' => 'Blue ribbon please',
        ])->assertSessionHas('ordered', ['item' => 'Gift box', 'quantity' => 2, 'email' => 'rami@example.com']);

        $order = ProfileOrder::sole();
        $this->assertSame('new', $order->status);
        $this->assertSame('240.00', $order->total());

        // The name and price are copied, so deleting the product leaves the
        // order readable.
        $product->delete();
        $this->assertSame('Gift box', $order->refresh()->item_name);
        $this->assertNull($order->profile_offering_id);
    }

    public function test_a_hidden_product_or_a_service_cannot_be_ordered(): void
    {
        $hidden = $this->offering('product', ['is_active' => false]);
        $service = $this->offering('service');

        foreach ([$hidden, $service] as $offering) {
            $this->post('/@layla/order', [
                'offering_id' => $offering->id,
                'quantity' => 1,
                'name' => 'Rami',
                'email' => 'rami@example.com',
            ])->assertSessionHasErrors('offering_id');
        }

        $this->assertSame(0, ProfileOrder::count());
    }

    public function test_confirming_an_order_emails_the_buyer_in_their_language(): void
    {
        $order = $this->profile->orders()->create([
            'item_name' => 'Gift box', 'unit_price' => '120.00', 'currency' => 'AED', 'quantity' => 1,
            'name' => 'Rami', 'email' => 'rami@example.com', 'status' => 'new', 'locale' => 'de',
        ]);

        $this->actingAs($this->owner)
            ->patch("/my/orders/{$order->id}", ['status' => 'confirmed'])
            ->assertSessionHas('status');

        $this->assertSame('confirmed', $order->refresh()->status);

        Notification::assertSentOnDemand(OrderUpdated::class, fn (OrderUpdated $n, array $c, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'rami@example.com'
            && $n->change === OrderUpdated::CONFIRMED
            && $n->locale === 'de');

        // Completing is bookkeeping, and sends nothing more.
        $this->actingAs($this->owner)->patch("/my/orders/{$order->id}", ['status' => 'completed']);
        Notification::assertSentOnDemandTimes(OrderUpdated::class, 1);
    }

    public function test_a_service_is_carried_into_the_booking(): void
    {
        foreach (range(0, 6) as $day) {
            ProfileHour::create([
                'profile_id' => $this->profile->id, 'day' => $day,
                'opens_at' => '09:00:00', 'closes_at' => '17:00:00', 'is_closed' => $day > 4,
            ]);
        }

        $service = $this->offering('service', ['duration_minutes' => 45]);

        $this->get("/@layla/book?service={$service->id}")->assertInertia(fn (Assert $page) => $page
            ->where('service.name', 'Consultation')
            ->where('service.durationMinutes', 45));

        $this->post('/@layla/book', [
            'date' => '2026-08-06', 'time' => '11:30', 'service_id' => $service->id,
            'guest_name' => 'Rami', 'guest_email' => 'rami@example.com',
            'guest_phone_country' => 'AE', 'guest_phone' => '50 123 4567',
        ])->assertSessionHas('booked.service', 'Consultation');

        $this->assertDatabaseHas('appointments', [
            'profile_offering_id' => $service->id,
            'service_name' => 'Consultation',
            'status' => 'pending',
        ]);

        $this->actingAs($this->owner)->get('/my/appointments')
            ->assertInertia(fn (Assert $page) => $page->where('appointments.0.service', 'Consultation'));
    }

    public function test_new_orders_are_counted_in_the_sidebar(): void
    {
        $this->profile->orders()->create([
            'item_name' => 'Gift box', 'quantity' => 1, 'name' => 'Rami', 'email' => 'rami@example.com', 'status' => 'new',
        ]);

        $this->actingAs($this->owner)->get('/my/shop')
            ->assertInertia(fn (Assert $page) => $page
                ->component('owner/shop/index')
                ->where('navCounts.orders', 1));
    }
}
