<?php

namespace App\Http\Requests\App;

use App\Models\Event;
use App\Services\MediaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadInvitationMusicRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return $event ? ($this->user()?->can('update', $event) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'artist' => ['nullable', 'string', 'max:150'],
            'audio_file' => [
                'required',
                'file',
                'mimes:'.implode(',', MediaService::ALLOWED_AUDIO_EXTENSIONS),
                'max:15360',
            ],
        ];
    }
}
