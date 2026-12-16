<?php

namespace Modules\Events\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Communities\Models\Community;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventType;
use Modules\Events\Enums\EventVisibility;
use Modules\Interactions\Models\Attachment;
use Modules\Registrations\Models\Registration;

class Event extends Model
{
    protected $fillable = [
        'community_id',
        'organizer_id',
        'category_id',
        'title',
        'slug',
        'description',
        'type',
        'visibility',
        'status',
        'starts_at',
        'ends_at',
        'location',
        'online_url',
        'capacity',
    ];

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'visibility' => EventVisibility::class,
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function coverImage(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable')
            ->where('collection', 'cover');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(
            \Modules\Interactions\Models\Comment::class,
            'commentable'
        );
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(
            \Modules\Interactions\Models\Report::class,
            'reportable'
        );
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', EventStatus::PUBLISHED->value);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->published()
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at');
    }

    public function scopeForCommunity(
        Builder $query,
        int $communityId
    ): Builder {
        return $query->where('community_id', $communityId);
    }
}
