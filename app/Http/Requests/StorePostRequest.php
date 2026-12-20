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

    public function postData(): array
    {
        $data = $this->validated();
        if (! empty($data['expired_at'])) {
            $data['expired_at'] = \Carbon\Carbon::parse($data['expired_at'], \App\Support\CampusTime::ZONE)
                ->utc()->toDateTimeString();
        }

        return $data;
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
            'expired_at' => [
                'exclude_unless:is_pinned,1', 'bail', 'nullable', 'date_format:Y-m-d\TH:i',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (\Carbon\Carbon::parse($value, \App\Support\CampusTime::ZONE)->isPast()) {
                        $fail('Batas sematan harus setelah waktu sekarang (WITA).');
                    }
                },
            ],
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

                        return;
                    }

                    if ($isPdf && $sizeBytes > 5 * 1024 * 1024) {
                        $fail('Ukuran berkas PDF melebihi batas maksimal 5 MB (RB-06).');

                        return;
                    }

                    // Verifikasi magic-byte signature berkas untuk mencegah MIME spoofing (mis. skrip PHP menyamar .jpg)
                    $realPath = $value->getRealPath();
                    if ($realPath && is_file($realPath) && filesize($realPath) > 0) {
                        $header = (string) file_get_contents($realPath, false, null, 0, 12);
                        $validMagic = match ($mime) {
                            'image/jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
                            'image/png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
                            'image/webp' => str_starts_with($header, 'RIFF') && substr($header, 8, 4) === 'WEBP',
                            'application/pdf' => str_starts_with($header, '%PDF-'),
                            default => false,
                        };

                        if (! $validMagic) {
                            $fail('Isi berkas tidak cocok dengan format yang dinyatakan (terdeteksi potensi MIME spoofing).');
                        }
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
