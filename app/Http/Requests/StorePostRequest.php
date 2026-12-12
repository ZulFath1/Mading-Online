<?php

namespace App\Http\Requests;

use App\Enums\PostType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'type' => ['required', Rule::in(array_column(PostType::cases(), 'value'))],
            'tags' => ['nullable', 'string', 'max:255'],
            'is_important' => ['nullable', 'boolean'],
            'is_pinned' => ['nullable', 'boolean'],
            'expired_at' => ['nullable', 'date', 'after:now'],
            'submit_action' => ['nullable', Rule::in(['publish', 'submit', 'draft'])],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $mime = $value->getMimeType();
                    $allowedImages = ['image/jpeg', 'image/png', 'image/webp'];
                    $isPdf = $mime === 'application/pdf';
                    $isImage = in_array($mime, $allowedImages, true);

                    if (! $isImage && ! $isPdf) {
                        $fail('Format berkas tidak didukung. Hanya JPG, PNG, WebP, atau PDF yang diizinkan (RB-06).');

                        return;
                    }

                    $sizeBytes = $value->getSize();
                    if ($isImage && $sizeBytes > 2 * 1024 * 1024) {
                        $fail('Ukuran gambar melebihi batas maksimal 2 MB (RB-06).');
                    }

                    if ($isPdf && $sizeBytes > 5 * 1024 * 1024) {
                        $fail('Ukuran berkas PDF melebihi batas maksimal 5 MB (RB-06).');
                    }
                },
            ],
        ];
    }

    public function parsedTags(): array
    {
        $raw = (string) $this->input('tags', '');
        $items = array_filter(array_map('trim', explode(',', $raw)));
        $unique = array_values(array_unique($items));

        return array_slice($unique, 0, 5); // RB-05: maksimal 5 tag
    }

    public function messages(): array
    {
        return [
            'attachments.max' => 'Maksimal 5 lampiran per postingan (RB-06).',
            'attachments.*.mimes' => 'Format/ukuran berkas tidak didukung. Hanya JPG, PNG, WebP (≤ 2 MB) atau PDF (≤ 5 MB).',
        ];
    }
}
