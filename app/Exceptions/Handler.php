<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as Handler;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\Exceptions\ThrottleRequestsException;

class Handler extends Handler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Throwable  $exception
     * @return void
     */
    public function report(\Throwable $exception)
    {
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Illuminate\Http\Response
     */
    public function render($request, \Throwable $exception)
    {
        // Handle 419 Page Expired - Token Mismatch
        if ($exception instanceof \Illuminate\Session\TokenMismatchException) {
            // Jika request AJAX, kembalikan JSON response
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'CSRF token expired. Silakan reload halaman.',
                ], 419);
            }

            // Jika user masih memiliki session aktif tapi token tidak valid
            if ($request->session()->has('user_id')) {
                // Regenerate CSRF token dan redirect ke halaman yang sama
                $request->session()->regenerateToken();
                return redirect()->to($request->fullUrl())
                    ->with('warning', 'Token CSRF telah expired. Halaman telah di-refresh dengan token baru.');
            }

            // Jika session sudah kadaluwarsa, tunjukkan pesan custom
            if ($request->session()->has('sesi_berakhir')) {
                return redirect()->route('login')
                    ->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
            }

            // Default: redirect ke login dengan pesan
            return redirect()->route('login')
                ->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
        }

        // Handle authentication exceptions
        if ($exception instanceof AuthenticationException) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Token tidak valid atau sudah expired.',
                ], 401);
            }

            // Jika sudah login tapi session expired, redirect ke login dengan pesan
            if ($request->session()->has('user_id')) {
                return redirect()->route('login')
                    ->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
            }

            return redirect()->guest('login');
        }

        // Handle authorization exceptions
        if ($exception instanceof AuthorizationException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak.',
                ], 403);
            }

            return redirect()->intended('home')
                ->with('error', 'Anda tidak memiliki akses untuk halaman ini.');
        }

        return parent::render($request, $exception);
    }
}