<?php

namespace App\Http\Requests;

use App\Enums\ModerationAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModeratePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isModerator() ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(array_column(ModerationAction::cases(), 'value'))],
            'note' => [
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $action = $this->input('action');
                    if (in_array($action, [ModerationAction::Reject->value, ModerationAction::Revise->value], true)) {
                        if (mb_strlen(trim((string) $value)) < 10) {
                            $fail('Alasan penolakan atau permintaan revisi wajib diisi minimal 10 karakter (RB-04).');
                        }
                    }
                },
            ],
        ];
    }
}
