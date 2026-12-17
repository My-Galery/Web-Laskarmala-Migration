<?php

namespace App\Http\Requests;

use App\Support\BeritaCategories;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBeritaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route is protected by admin.role.
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'excerpt' => ['required', 'string', 'min:10', 'max:300'],
            'category' => ['required', Rule::in(BeritaCategories::OPTIONS)],
            'date' => ['required', 'date_format:Y-m-d'],
            'author' => ['required', 'string', 'max:120'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string', 'min:30'],
            'intent' => ['required', Rule::in(['check', 'publish'])],
            'confirm_warnings' => ['nullable', 'accepted'],
        ];
    }
}
