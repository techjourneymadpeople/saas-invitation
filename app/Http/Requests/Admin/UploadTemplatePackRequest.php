<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadTemplatePackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('templates.max_zip_kb', 15360);

        return [
            'pack_zip' => ['required', 'file', 'mimes:zip', "max:{$maxKb}"],
        ];
    }
}
