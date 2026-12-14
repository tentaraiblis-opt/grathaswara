<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'font_size' => ['sometimes', 'integer', 'min:14', 'max:32'],
            'line_height' => ['sometimes', 'numeric', 'min:1.2', 'max:2.4'],
            'font_family' => ['sometimes', 'string', 'in:inter,literata,lora,system'],
            'theme' => ['sometimes', 'string', 'in:light,sepia,dark'],
            'text_width' => ['sometimes', 'string', 'in:narrow,medium,wide'],
            'playback_speed' => ['sometimes', 'numeric', 'min:0.75', 'max:2.0'],
            'sleep_timer_minutes' => ['sometimes', 'integer', 'in:0,15,30,45,60'],
            'locale' => ['sometimes', 'string', 'in:id,en'],
        ];
    }
}
