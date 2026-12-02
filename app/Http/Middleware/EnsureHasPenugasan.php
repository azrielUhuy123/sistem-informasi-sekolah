<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasPenugasan
{
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $types = collect($types)
            ->flatMap(fn (string $type) => explode(',', $type))
            ->map(fn (string $type) => trim($type))
            ->filter()
            ->unique()
            ->values();

        abort_unless($types->isNotEmpty(), 403, 'Jenis penugasan tidak ditentukan.');

        $availableTypes = $types
            ->filter(fn (string $type) => $user->hasPenugasan($type))
            ->values();

        abort_unless($availableTypes->isNotEmpty(), 403, 'Penugasan aktif tidak dimiliki pengguna.');

        $activePenugasan = $request->session()->get('active_penugasan');
        if (! $availableTypes->contains($activePenugasan)) {
            $activePenugasan = $availableTypes->first();
        }

        $request->session()->put('active_penugasan', $activePenugasan);

        return $next($request);
    }
}
