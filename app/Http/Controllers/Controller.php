<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function success(array $data = [], string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json(array_merge([
            'success' => true,
            'message' => $message,
        ], $data), $status);
    }

    protected function error(string $message, int $status = 400, array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'success' => false,
            'message' => $message,
        ], $extra), $status);
    }

    protected function perPage(): int
    {
        $perPage = (int) request()->query('per_page', config('vts.records_per_page', 10));

        return max(1, min(50, $perPage));
    }

    protected function page(): int
    {
        return max(1, (int) request()->query('page', 1));
    }
}
