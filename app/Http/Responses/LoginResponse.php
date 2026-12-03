<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Support\Facades\Auth;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = Auth::user();

        if ($user->hasJabatan('Kepala Sekolah')) {
            return redirect()->route('kepsek.dashboard');
        }

        $activePenugasan = $user->getDefaultPenugasan();
        if ($activePenugasan) {
            $request->session()->put('active_penugasan', $activePenugasan);

            return redirect()->route($user->getAssignmentModes()[$activePenugasan]['route']);
        }

        return redirect($user->getDashboardUrl());
    }
}
