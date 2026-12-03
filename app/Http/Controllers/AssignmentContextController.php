<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssignmentContextController extends Controller
{
    public function switch(Request $request, string $type): RedirectResponse
    {
        $assignments = $request->user()->getAssignmentModes();
        abort_unless(isset($assignments[$type]), 403, 'Penugasan aktif tidak dimiliki pengguna.');

        $request->session()->put('active_penugasan', $type);

        return redirect()->route($assignments[$type]['route']);
    }
}
