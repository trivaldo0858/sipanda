<?php

namespace App\Http\Middleware;

use App\Models\Anak;
use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /**
     * Penggunaan di route:
     * middleware('role:Kader,Bidan')
     */
    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Anak dikenali sebagai OrangTua.
        if ($user instanceof Anak) {
            $userRole = 'OrangTua';
        } else {
            // Pengguna menggunakan role dari database.
            $userRole = $user->role ?? null;
        }

        // Cocokkan role dengan daftar role yang diizinkan.
        if (!in_array($userRole, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Role tidak diizinkan.',
            ], 403);
        }

        return $next($request);
    }
}
