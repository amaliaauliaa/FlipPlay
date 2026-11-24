<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk POST (store) dan PATCH (update).
 * POST  -> field wajib diisi (required)
 * PATCH -> field hanya divalidasi kalau dikirim (sometimes)
 */
class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        // Saat PATCH, {media} sudah berupa model (route model binding)
        $media = $this->route('media');
        $type = $this->input('type', $media?->type);

        return [
            'title' => [
                $presence,
                'string',
                'max:255',
                // judul tidak boleh duplikat untuk tipe yang sama; abaikan data sendiri saat PATCH
                Rule::unique('media', 'title')->where('type', $type)->ignore($media),
            ],
            'type' => [$presence, Rule::in(Media::TYPES)],
            'genres' => [$presence, 'array', 'min:1'],
            'genres.*' => ['string', 'max:50'],
            'score' => ['sometimes', 'nullable', 'numeric', 'between:0,10'],
            'total_units' => [$presence, 'integer', 'min:1'],
            'creator' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'The media title must be filled in',
            'title.unique' => 'This title already exists for the selected type',
            'type.required' => 'The media type must be filled in',
            'type.in' => 'The type must be one of: anime, drama, manga, novel',
            'genres.required' => 'At least one genre must be filled in',
            'score.between' => 'The score must be between 0 and 10',
            'total_units.min' => 'The total units must be at least 1',
        ];
    }
}
