<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property int $user_id
 * @property string $username
 * @property string|null $name
 * @property string|null $bio
 * @property string $email
 * @property int $likes_count
 * @property \Carbon\Carbon|null $last_scraped_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @method static Builder<static> highEngagement()
 * @method static Builder<static> lowEngagement()
 */
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;
    use Searchable;

    protected $fillable = [
        'user_id',
        'username',
        'name',
        'bio',
        'email',
        'likes_count',
        'last_scraped_at',
    ];

    protected $casts = [
        'likes_count'     => 'integer',
        'last_scraped_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{id: int, username: string, name: string, bio: string}
     */
    public function toSearchableArray(): array
    {
        return [
            'id'       => $this->id,
            'username' => $this->username,
            'name'     => $this->name ?? '',
            'bio'      => $this->bio ?? '',
        ];
    }

    /**
     * @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeHighEngagement(Builder $query): Builder
    {
        return $query->where('likes_count', '>', 100_000);
    }

    /**
     * @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeLowEngagement(Builder $query): Builder
    {
        return $query->where('likes_count', '<=', 100_000);
    }
}
