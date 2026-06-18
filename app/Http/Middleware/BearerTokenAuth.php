<?php

namespace App\Http\Middleware;

use App\Services\MysqliDatabase;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BearerTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');

        if (! preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
            return $this->unauthorized('Authentication required. Provide a valid Bearer token.');
        }

        $admin = MysqliDatabase::fetchOne(
            'SELECT a.id, a.names, a.email, a.phone, a.national_id
             FROM admin_tokens t
             JOIN admins a ON a.id = t.admin_id
             WHERE t.token = ? AND t.expires_at > NOW()
             LIMIT 1',
            's',
            [$matches[1]]
        );

        if (! $admin) {
            return $this->unauthorized('Invalid or expired token. Please log in again.');
        }

        $request->attributes->set('admin', (object) $admin);

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 401);
    }
}
