<?php

namespace App\Modules\Library\Http\Resources;

use App\Modules\Catalog\Http\Resources\BookResource;
use App\Modules\Library\Models\UserLibrary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserLibrary */
class LibraryEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'library_status' => $this->library_status?->value,
            'is_favorite' => (bool) $this->is_favorite,
            'last_opened_at' => $this->last_opened_at?->toIso8601String(),
            'book' => new BookResource($this->whenLoaded('book')),
            'progress' => $this->when(isset($this->progress), fn () => $this->progress),
        ];
    }
}
