<?php

namespace App\Support;

use App\Models\DataKepegawaian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DataKepegawaianFilters
{
    public static function validated(Request $request): array
    {
        $jabatanOptions = DataKepegawaian::query()
            ->whereNotNull('jabatan')
            ->where('jabatan', '<>', '')
            ->distinct()
            ->orderBy('jabatan')
            ->pluck('jabatan')
            ->map(fn ($jabatan) => [
                'value' => $jabatan,
                'label' => $jabatan,
            ])
            ->values()
            ->all();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'array'],
            'jabatan.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(collect($jabatanOptions)->pluck('value')->all()),
            ],
            'status' => ['nullable', 'array'],
            'status.*' => ['required', 'string', 'distinct', Rule::in(['approved', 'rejected', 'pending'])],
            'status_akun' => ['nullable', 'array'],
            'status_akun.*' => ['required', 'string', 'distinct', Rule::in(['terdaftar', 'belum_terdaftar'])],
        ]);

        return [
            'jabatanOptions' => $jabatanOptions,
            'selectedJabatan' => $validated['jabatan'] ?? [],
            'selectedStatuses' => $validated['status'] ?? [],
            'selectedAccountStatuses' => $validated['status_akun'] ?? [],
            'search' => trim($validated['search'] ?? ''),
        ];
    }

    public static function apply(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                ! empty($filters['selectedStatuses']),
                fn (Builder $query) => $query->whereIn('approval_status', $filters['selectedStatuses'])
            )
            ->when(! empty($filters['selectedAccountStatuses']), function (Builder $query) use ($filters) {
                $accountStatuses = $filters['selectedAccountStatuses'];
                if (count($accountStatuses) === 1) {
                    if ($accountStatuses[0] === 'terdaftar') {
                        $query->whereHas('user');
                    } else {
                        $query->whereDoesntHave('user');
                    }
                }
            })
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $query->where(function (Builder $subQuery) use ($filters) {
                    $subQuery
                        ->where('nama', 'like', '%'.$filters['search'].'%')
                        ->orWhere('nip', 'like', '%'.$filters['search'].'%')
                        ->orWhere('jabatan', 'like', '%'.$filters['search'].'%');
                });
            });
    }
}
