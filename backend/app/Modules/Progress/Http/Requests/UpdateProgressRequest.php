<?php

namespace App\Modules\Progress\Http\Requests;

use App\Enums\ProgressMode;
use App\Modules\Catalog\Models\Chapter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'chapter_id' => ['required', 'integer', 'exists:chapters,id'],
            'mode' => ['required', Rule::in(ProgressMode::values())],
            'position_value' => ['required', 'integer', 'min:0'],
            'progress_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'device_id' => ['nullable', 'string', 'max:100'],
            'client_updated_at' => ['nullable', 'date'],
        ];
    }

    /**
     * The chapter must belong to the book. Checked server side, every time.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $chapter = Chapter::query()->find($this->input('chapter_id'));

            if ($chapter && (int) $chapter->book_id !== (int) $this->input('book_id')) {
                $validator->errors()->add('chapter_id', 'Bab ini bukan bagian dari buku tersebut.');
            }
        });
    }
}
