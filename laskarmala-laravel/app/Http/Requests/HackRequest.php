<?php

namespace App\Http\Requests;

use App\Support\HackCategories;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HackRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Routes are protected by the existing admin role middleware.
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'category' => ['required', Rule::in(HackCategories::OPTIONS)],
            'summary' => ['required', 'string', 'min:10', 'max:300'],
            'steps' => ['required', 'string'],
            'quick' => ['required', 'string', 'min:5'],
            'keywords' => ['nullable', 'string'],
            'intent' => ['required', Rule::in(['check', 'publish'])],
            'confirm_warnings' => ['nullable', 'accepted'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $lines = preg_split('/\R/u', trim((string) $this->input('steps'))) ?: [];
            $steps = array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));

            if (count($steps) < 2) {
                $validator->errors()->add('steps', 'Isi minimal 2 langkah (satu langkah per baris).');
            }
        });
    }
}
