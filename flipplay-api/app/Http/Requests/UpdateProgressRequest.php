<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // {media} sudah berupa model, jadi batas atas progress = total_units media tersebut
        $total = $this->route('media')?->total_units ?? 0;

        return [
            'progress' => ['required', 'integer', 'min:0', "max:{$total}"],
        ];
    }

    public function messages(): array
    {
        return [
            'progress.required' => 'The progress must be filled in',
            'progress.min' => 'The progress cannot be less than 0',
            'progress.max' => 'The progress cannot exceed the total units of this media',
        ];
    }
}
