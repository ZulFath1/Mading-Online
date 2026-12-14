<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class Attachment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'post_id',
        'original_name',
        'file_path',
        'disk',
        'mime_type',
        'size_bytes',
        'alt_text',
        'is_compressed',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_compressed' => 'boolean',
            'size_bytes' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function formattedSize(): string
    {
        if ($this->size_bytes >= 1048576) {
            return number_format($this->size_bytes / 1048576, 2).' MB';
        }

        return number_format($this->size_bytes / 1024, 1).' KB';
    }

    public function signedUrl(): string
    {
        return URL::temporarySignedRoute(
            'attachments.download',
            now()->addMinutes(30),
            ['attachment' => $this->id]
        );
    }

    public function previewSignedUrl(): string
    {
        return URL::temporarySignedRoute(
            'attachments.preview',
            now()->addMinutes(30),
            ['attachment' => $this->id]
        );
    }
}
