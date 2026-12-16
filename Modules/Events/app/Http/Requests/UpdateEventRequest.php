<?php

namespace Modules\Events\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Events\Enums\EventType;
use Modules\Events\Enums\EventVisibility;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $eventId = $this->route('event')?->id;

        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('events', 'slug')->ignore($eventId),
            ],
            'description' => ['sometimes', 'required', 'string'],
            'type' => ['sometimes', 'required', Rule::enum(EventType::class)],
            'visibility' => ['sometimes', 'required', Rule::enum(EventVisibility::class)],
            'starts_at' => ['sometimes', 'required', 'date', 'after:now'],
            'ends_at' => ['sometimes', 'required', 'date', 'after:starts_at'],
            'location' => [
                'nullable',
                'string',
                'max:255',
                'required_if:type,in_person',
                'prohibited_if:type,online',
            ],

            'online_url' => [
                'nullable',
                'url',
                'max:2048',
                'required_if:type,online',
                'prohibited_if:type,in_person',
            ],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
