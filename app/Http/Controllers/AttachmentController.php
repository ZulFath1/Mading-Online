<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        $post = $attachment->post;
        Gate::authorize('view', $post);

        // Lampiran non-terbit wajib melalui signed URL (STRIDE: Information Disclosure)
        if (! in_array($post->status, [PostStatus::Published, PostStatus::Archived], true)) {
            if (! $request->hasValidSignature()) {
                abort(403, 'Tautan unduhan lampiran tidak valid atau telah kedaluwarsa.');
            }
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        return Storage::disk($attachment->disk)->download(
            $attachment->file_path,
            $attachment->original_name
        );
    }
}
