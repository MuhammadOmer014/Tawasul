<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Someone signed in to interact with a public profile.
 *
 * @property int $id
 * @property string $provider
 * @property string $provider_id
 * @property string $name
 * @property string|null $email
 * @property string|null $avatar_url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['provider', 'provider_id', 'name', 'email', 'avatar_url'])]
#[Hidden(['remember_token'])]
class Visitor extends Authenticatable
{
    //
}
