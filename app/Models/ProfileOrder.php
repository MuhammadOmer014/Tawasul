<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A visitor's request to buy a product.
 *
 * Nothing is paid online: the owner confirms the order and arranges payment
 * and delivery with the buyer.
 *
 * @property int $id
 * @property int $profile_id
 * @property int|null $profile_offering_id
 * @property int|null $visitor_id
 * @property string $item_name
 * @property string|null $unit_price
 * @property string|null $currency
 * @property int $quantity
 * @property string $name
 * @property string $email
 * @property string|null $phone_country
 * @property string|null $phone
 * @property string|null $note
 * @property string $status new, confirmed, completed or cancelled
 * @property string|null $locale the language it was ordered in
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'profile_offering_id', 'visitor_id', 'item_name', 'unit_price',
    'currency', 'quantity', 'name', 'email', 'phone_country', 'phone', 'note',
    'status', 'locale',
])]
class ProfileOrder extends Model
{
    public const STATUSES = ['new', 'confirmed', 'completed', 'cancelled'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    /**
     * The price of the whole order, if the item had one.
     */
    public function total(): ?string
    {
        return $this->unit_price === null
            ? null
            : number_format((float) $this->unit_price * $this->quantity, 2, '.', '');
    }

    /**
     * The profile it was ordered from.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * The product, while it still exists.
     *
     * @return BelongsTo<ProfileOffering, $this>
     */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ProfileOffering::class, 'profile_offering_id');
    }

    /**
     * The signed-in visitor who ordered, if they were signed in.
     *
     * @return BelongsTo<Visitor, $this>
     */
    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }
}
