<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\PostType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    protected static function booted(): void
    {
        static::deleting(function (Post $post): void {
            $post->loadMissing('attachments');
            foreach ($post->attachments as $attachment) {
                if (Storage::disk($attachment->disk)->exists($attachment->file_path)) {
                    Storage::disk($attachment->disk)->delete($attachment->file_path);
                }
            }
            Storage::disk('local')->deleteDirectory('attachments/'.$post->id);
        });
    }

    protected $fillable = [
        'user_id',
        'category_id',
        'semester_id',
        'title',
        'slug',
        'body',
        'type',
        'status',
        'is_important',
        'is_pinned',
        'published_at',
        'expired_at',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'status' => PostStatus::class,
            'is_important' => 'boolean',
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
            'expired_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'post_tag');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function moderations(): HasMany
    {
        return $this->hasMany(Moderation::class)->latest('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->where('is_hidden', false)->latest();
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(PostRead::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PostStatus::Published->value);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [PostStatus::Published->value, PostStatus::Archived->value]);
    }

    public function isOfficial(): bool
    {
        return $this->user && $this->user->isModerator();
    }

    public function isLikedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->relationLoaded('likes')) {
            return $this->likes->contains('user_id', $user->id);
        }

        return $this->likes()->where('user_id', $user->id)->exists();
    }
}
