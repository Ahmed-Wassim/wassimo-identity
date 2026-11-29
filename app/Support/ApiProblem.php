<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiProblem
{
    /**
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    public static function make(int $status, string $detail, ?string $title = null, array $extra = [], array $headers = []): JsonResponse
    {
        $payload = [
            'type' => 'about:blank',
            'title' => $title ?? self::titleFor($status),
            'status' => $status,
            'detail' => $detail,
        ] + $extra;

        return response()->json($payload, $status, ['Content-Type' => 'application/problem+json'] + $headers);
    }

    private static function titleFor(int $status): string
    {
        return match ($status) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            409 => 'Conflict',
            422 => 'Unprocessable Content',
            429 => 'Too Many Requests',
            503 => 'Service Unavailable',
            default => 'Error',
        };
    }
}
