<?php

namespace App\Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('chapters.manage');
    }

    public function rules(): array
    {
        $chapterId = $this->route('chapter')?->id;

        return [
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'chapter_number' => [
                'nullable', 'integer', 'min:1', 'max:9999',
                Rule::unique('chapters', 'chapter_number')
                    ->where('book_id', $this->route('book')?->id ?? $this->route('chapter')?->book_id)
                    ->ignore($chapterId),
            ],
            'content_html' => ['nullable', 'string', 'max:2000000'],
            'is_free' => ['nullable', 'boolean'],
        ];
    }
}
