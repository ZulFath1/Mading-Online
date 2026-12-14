<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Attachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        $this->authorizeAttachmentAccess($request, $attachment);

        return Storage::disk($attachment->disk)->download(
            $attachment->file_path,
            $attachment->original_name
        );
    }

    public function preview(Request $request, Attachment $attachment): StreamedResponse
    {
        $this->authorizeAttachmentAccess($request, $attachment);

        if (! $attachment->isImage()) {
            abort(403, 'Pratinjau hanya tersedia untuk berkas gambar.');
        }

        return Storage::disk($attachment->disk)->response(
            $attachment->file_path,
            $attachment->original_name,
            ['Content-Type' => $attachment->mime_type]
        );
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        Gate::authorize('update', $attachment->post);

        if (Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            Storage::disk($attachment->disk)->delete($attachment->file_path);
        }

        $attachment->delete();

        return back()->with('status', 'Lampiran berhasil dihapus.');
    }

    private function authorizeAttachmentAccess(Request $request, Attachment $attachment): void
    {
        $post = $attachment->post;
        Gate::authorize('view', $post);

        if (! in_array($post->status, [PostStatus::Published, PostStatus::Archived], true)) {
            if (! $request->hasValidSignature()) {
                abort(403, 'Tautan lampiran tidak valid atau telah kedaluwarsa.');
            }
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }
    }
}
