<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();
        $activePenugasan = $user->getDefaultPenugasan();

        if ($user->hasJabatan('Kepala Sekolah')) {
            return redirect()->route('kepsek.dashboard');
        }

        if ($activePenugasan) {
            $request->session()->put('active_penugasan', $activePenugasan);

            return redirect()->route($user->getAssignmentModes()[$activePenugasan]['route']);
        }

        return redirect($user->getDashboardUrl());
    }
}
