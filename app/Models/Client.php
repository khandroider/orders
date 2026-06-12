<?php

namespace App\Models;

use App\Enums\ClientRole;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'slug',
    ];

    protected static function booted(): void
    {
        // The slug is "<full name> + id", so it can only be built once the
        // record has an id — generate it right after the insert.
        static::created(function (Client $client): void {
            $client->slug = static::makeSlug($client->name, $client->getKey());
            $client->saveQuietly();
        });

        // Keep it in sync when the name changes (the id stays the same).
        static::updating(function (Client $client): void {
            if ($client->isDirty('name')) {
                $client->slug = static::makeSlug($client->name, $client->getKey());
            }
        });
    }

    public static function makeSlug(string $name, int $id): string
    {
        return Str::slug($name).'-'.$id;
    }

    /**
     * The login account this client belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * The client's segment role, derived from its user's spatie role.
     */
    protected function role(): Attribute
    {
        return Attribute::make(
            get: function (): ?ClientRole {
                $name = $this->user?->roles
                    ->pluck('name')
                    ->intersect(ClientRole::values())
                    ->first();

                return $name ? ClientRole::from($name) : null;
            },
            // Returns no attributes — `role` is virtual, the value is stored
            // as a spatie role on the related user, not as a column.
            set: function (ClientRole|string|null $value): array {
                $this->setRole($value);

                return [];
            },
        );
    }

    /**
     * Assign the given segment role to the client's user account.
     */
    public function setRole(ClientRole|string|null $value): void
    {
        if ($value === null || $this->user === null) {
            return;
        }

        $role = $value instanceof ClientRole ? $value->value : $value;

        $this->user->syncRoles([$role]);
    }
}
