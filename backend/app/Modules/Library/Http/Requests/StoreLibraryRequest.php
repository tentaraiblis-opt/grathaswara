<?php

namespace App\Modules\Library\Http\Requests;

use App\Enums\LibraryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLibraryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'library_status' => ['sometimes', Rule::in(LibraryStatus::values())],
            'is_favorite' => ['sometimes', 'boolean'],
        ];
    }
}
