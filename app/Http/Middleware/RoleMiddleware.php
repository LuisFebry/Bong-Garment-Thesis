<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    private const VALID_ROLES = ['Admin', 'Pemilik', 'Pemotong', 'QC', 'Gudang'];

    /**
     * Resolve the effective active role from authenticated user, cookies, or header.
     */
    public static function resolveActiveRole(Request $request): ?string
    {
        $user = $request->user();

        $authRole = ($_COOKIE['bong_garment_auth_role'] ?? null)
            ?? $request->cookie('bong_garment_auth_role');

        $activeRole = ($_COOKIE['bong_garment_role'] ?? null)
            ?? $request->cookie('bong_garment_role')
            ?? $request->header('X-User-Role');

        if ($user && in_array($user->role, self::VALID_ROLES, true)) {
            return $user->role;
        }

        if ($authRole && in_array($authRole, self::VALID_ROLES, true)) {
            // Only an authenticated Admin is permitted to switch active role via the Mode Tampilan selector
            if ($authRole === 'Admin' && $activeRole && in_array($activeRole, self::VALID_ROLES, true)) {
                return $activeRole;
            }
            return $authRole;
        }

        if ($activeRole && in_array($activeRole, self::VALID_ROLES, true)) {
            return $activeRole;
        }

        return null;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $userRole = self::resolveActiveRole($request);

        // Unauthenticated visitors must log in with valid credentials first
        if (!$userRole) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi tidak ditemukan. Silakan login terlebih dahulu.',
                ], 401);
            }
            return redirect('/login');
        }

        // Strict Owner-only routes (e.g., validating/rejecting Barang Rusak stock deductions)
        $isPemilikStrict = (count($roles) === 1 && $roles[0] === 'Pemilik');
        if ($isPemilikStrict) {
            if ($userRole !== 'Pemilik') {
                $msg = 'Akses ditolak. Validasi penghapusan stok Barang Rusak hanya dapat dilakukan oleh Pemilik.';
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => $msg,
                    ], 403);
                }
                return response()->view('errors.403_role', [
                    'userRole' => $userRole,
                    'allowedRoles' => ['Pemilik'],
                    'requestedUrl' => $request->path(),
                    'customMessage' => $msg,
                ], 403);
            }

            return $next($request);
        }

        // General RBAC: Admin and Pemilik have full access across all operational & administrative modules
        if (!empty($roles) && !in_array($userRole, $roles, true) && !in_array($userRole, ['Admin', 'Pemilik'], true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => "Akses ditolak. Peran '{$userRole}' tidak memiliki hak akses untuk tindakan ini.",
                ], 403);
            }
            return response()->view('errors.403_role', [
                'userRole' => $userRole,
                'allowedRoles' => $roles,
                'requestedUrl' => $request->path(),
            ], 403);
        }

        return $next($request);
    }
}
