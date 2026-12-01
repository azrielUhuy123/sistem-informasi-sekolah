<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PegawaiChangeWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        $queryParameters = $request->query();
        foreach (['role', 'status'] as $filter) {
            $value = $queryParameters[$filter] ?? null;
            $queryParameters[$filter] = is_array($value)
                ? $value
                : ($value === null || $value === '' ? [] : [$value]);
        }

        $filters = validator($queryParameters, [
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['array'],
            'role.*' => ['string', 'in:guru,siswa'],
            'status' => ['array'],
            'status.*' => ['string', 'in:1,0'],
        ])->validate();

        $query = User::with([
            'pegawai',
            'siswa',
        ]);

        $keyword = trim($filters['q'] ?? '');
        if ($keyword !== '') {
            $query->where(function ($query) use ($keyword) {
                $query->where('name', 'like', '%' . $keyword . '%')
                    ->orWhere('username', 'like', '%' . $keyword . '%');
            });
        }

        if ($filters['role'] !== []) {
            $query->whereIn('role', $filters['role']);
        }

        if ($filters['status'] !== []) {
            $query->whereIn('is_active', $filters['status']);
        }

        $data = $query
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view(
            'tu.akun.index',
            compact('data')
        );
    }

    public function show(User $user)
    {
        $user->load([
            'pegawai',
            'siswa',
        ]);

        return view(
            'tu.akun.show',
            compact('user')
        );
    }

    public function resetPassword(Request $request, User $user, PegawaiChangeWorkflow $workflow)
    {
        $workflow->assertActiveOperator($request->user(), 'operator.accounts');

        abort_unless(in_array($user->role, ['guru', 'siswa'], true), 403);
        abort_unless($user->approval_status === 'approved', 409, 'Akun harus disetujui sebelum reset password.');

        $token = Password::createToken($user);
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        return response()
            ->view('tu.akun.password-reset-link', compact('resetUrl', 'user'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function toggleStatus(Request $request, User $user, PegawaiChangeWorkflow $workflow)
    {
        $workflow->assertActiveOperator($request->user(), 'operator.accounts');

        abort_unless(in_array($user->role, ['guru', 'siswa'], true), 403);

        if (! $user->is_active) {
            abort_unless(
                $user->approval_status === 'approved' && ! $user->must_change_password,
                409,
                'Akun harus disetujui dan menyelesaikan aktivasi sebelum diaktifkan.'
            );
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Status akun berhasil diubah');
    }
}
