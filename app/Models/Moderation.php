<?php

namespace App\Models;

use App\Enums\ModerationAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Moderation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'post_id',
        'moderator_id',
        'action',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'action' => ModerationAction::class,
            'created_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }
}
