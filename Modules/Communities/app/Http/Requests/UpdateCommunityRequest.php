<?php

namespace Modules\Communities\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Communities\Models\Community;

class UpdateCommunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $community = $this->route('community');

        if (! $community instanceof Community) {
            return false;
        }

        return $this->user()?->can('update', $community) ?? false;
    }

    public function rules(): array
    {
        $community = $this->route('community');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('communities', 'slug')->ignore($community?->id),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
