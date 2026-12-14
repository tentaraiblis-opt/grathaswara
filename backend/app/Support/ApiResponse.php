<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\AbstractPaginator;

/**
 * One response envelope for every /api/v1 endpoint.
 *
 * Success: { "data": ..., "meta": {...}|null, "message": "..."|null }
 * Error:   { "message": "...", "code": "VALIDATION_ERROR", "errors": {...}|null }
 */
class ApiResponse
{
    public static function ok(mixed $data = null, ?string $message = null, array $meta = []): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => $meta === [] ? null : $meta,
            'message' => $message,
        ]);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::ok($data, $message)->setStatusCode(201);
    }

    public static function error(string $message, string $code = 'ERROR', int $status = 400, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'data' => null,
            'meta' => null,
            'message' => $message,
            'code' => $code,
            'errors' => $errors,
        ], $status);
    }

    /**
     * Attach pagination metadata to a resource collection.
     */
    public static function paginated(AnonymousResourceCollection $collection, ?string $message = null, array $extra = []): JsonResponse
    {
        /** @var AbstractPaginator|null $paginator */
        $paginator = $collection->resource instanceof AbstractPaginator ? $collection->resource : null;

        return response()->json([
            'data' => $collection->resolve(),
            'meta' => array_merge($paginator ? [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ] : [], $extra),
            'message' => $message,
        ]);
    }
}
