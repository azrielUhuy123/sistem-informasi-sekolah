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
        ]);

        return [
            'jabatanOptions' => $jabatanOptions,
            'selectedJabatan' => $validated['jabatan'] ?? [],
            'search' => trim($validated['search'] ?? ''),
        ];
    }

    public static function apply(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                ! empty($filters['selectedJabatan']),
                fn (Builder $query) => $query->whereIn('jabatan', $filters['selectedJabatan'])
            )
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
