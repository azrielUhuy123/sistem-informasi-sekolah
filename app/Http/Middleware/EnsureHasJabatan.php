<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasJabatan
{
    public function handle(Request $request, Closure $next, string ...$jabatans): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $jabatans = collect($jabatans)
            ->flatMap(fn (string $jabatan) => explode(',', $jabatan))
            ->map(fn (string $jabatan) => trim($jabatan))
            ->filter()
            ->unique()
            ->values()
            ->all();

        abort_unless($user->hasJabatan($jabatans), 403, 'Jabatan yang diperlukan tidak dimiliki pengguna.');

        return $next($request);
    }
}
