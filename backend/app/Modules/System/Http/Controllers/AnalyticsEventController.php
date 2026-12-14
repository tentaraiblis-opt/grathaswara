<?php

namespace App\Modules\System\Http\Controllers;

use App\Modules\System\Services\AnalyticsLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsEventController
{
    public function store(Request $request, AnalyticsLogger $logger): JsonResponse
    {
        $logger->recordFromRequest($request);

        return ApiResponse::ok(null, 'Event diterima.');
    }
}
