<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\DataKepegawaian;
use App\Models\PegawaiChangeRequest;
use App\Services\PegawaiChangeWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeManagementController extends Controller
{
    public function index(Request $request, PegawaiChangeWorkflow $workflow)
    {
        $workflow->assertActiveOperator($request->user());

        $validated = $request->validate([
            'tab' => ['nullable', 'in:data,changes'],
        ]);
        $query = $request->query();
        unset($query['tab']);

        return redirect()->route(
            ($validated['tab'] ?? 'data') === 'changes'
                ? 'tu.pegawai-changes.index'
                : 'tu.datakepegawaian.index',
            $query
        );
    }

    public function employees(Request $request, PegawaiChangeWorkflow $workflow)
    {
        $workflow->assertActiveOperator($request->user());
        $filters = $this->validatedFilters($request);

        $data = DataKepegawaian::query()
            ->with('user')
            ->when(
                ! empty($filters['selectedJabatan']),
                fn ($query) => $query->whereIn('jabatan', $filters['selectedJabatan'])
            )
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $query->where(function ($subQuery) use ($filters) {
                    $subQuery
                        ->where('nama', 'like', '%'.$filters['search'].'%')
                        ->orWhere('nip', 'like', '%'.$filters['search'].'%')
                        ->orWhere('jabatan', 'like', '%'.$filters['search'].'%');
                });
            })
            ->orderBy('created_at', 'asc')
            ->paginate(25)
            ->withQueryString();

        return view('tu.pegawai-changes.employees', [
            'data' => $data,
            ...$filters,
        ]);
    }

    public function changes(Request $request, PegawaiChangeWorkflow $workflow)
    {
        $workflow->assertActiveOperator($request->user());
        $filters = $this->validatedFilters($request);
        $search = $filters['search'];

        $requests = PegawaiChangeRequest::with(['pegawai', 'submittedBy', 'items'])
            ->whereHas('items', fn ($query) => $query->where('status', 'pending'))
            ->where('data_kepegawaian_id', '!=', $request->user()->pegawai_id)
            ->when(
                ! empty($filters['selectedJabatan']),
                fn ($query) => $query->whereHas(
                    'pegawai',
                    fn ($pegawaiQuery) => $pegawaiQuery->whereIn(
                        'jabatan',
                        $filters['selectedJabatan']
                    )
                )
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas('pegawai', function ($pegawaiQuery) use ($search) {
                        $pegawaiQuery
                            ->where('nama', 'like', '%'.$search.'%')
                            ->orWhere('nip', 'like', '%'.$search.'%');
                    });

                    if (ctype_digit($search)) {
                        $subQuery->orWhereKey((int) $search);
                    }
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('tu.pegawai-changes.index', [
            'requests' => $requests,
            ...$filters,
        ]);
    }

    private function validatedFilters(Request $request): array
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
}
