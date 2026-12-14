<?php

namespace App\Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission(
            $this->route('book') ? 'books.update' : 'books.create'
        );
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'author_id' => ['required', 'integer', 'exists:authors,id'],
            'synopsis' => ['nullable', 'string', 'max:20000'],
            'genres' => ['nullable', 'array', 'max:10'],
            'genres.*' => ['integer', 'exists:genres,id'],
            'age_rating' => ['nullable', 'integer', 'min:0', 'max:21'],
            'is_completed' => ['nullable', 'boolean'],
            'language' => ['nullable', 'string', 'max:8'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
        ];
    }
}
