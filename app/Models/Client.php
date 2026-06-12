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
        static::saving(function (Client $client): void {
            if (empty($client->slug) || $client->isDirty('name')) {
                $client->slug = static::uniqueSlug($client->name, $client->getKey());
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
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
