<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan {user} di URL adalah user yang sedang login,
 * jadi user A tidak bisa membuka akun atau koleksi milik user B.
 */
class EnsureOwnsAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeUser = $request->route('user');
        $targetId = $routeUser instanceof User ? $routeUser->getKey() : $routeUser;

        if ((int) auth('api')->id() !== (int) $targetId) {
            return response()->json([
                'message' => 'You can only access your own account and collection',
            ], 403);
        }

        return $next($request);
    }
}
