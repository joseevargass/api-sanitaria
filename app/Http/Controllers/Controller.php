<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

abstract class Controller
{
    /**
     * Return a standardized successful JSON response.
     */
    protected function successResponse(string $message, mixed $data = null, int $status = 200): JsonResponse
    {
        return ApiResponse::success($message, $data, $status);
    }

    /**
     * Return a standardized error JSON response.
     */
    protected function errorResponse(string $message, mixed $data = null, int $status = 500): JsonResponse
    {
        return ApiResponse::error($message, $data, $status);
    }
}
