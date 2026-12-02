<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\DataKepegawaian;
use App\Models\PegawaiChangeRequest;
use App\Services\PegawaiChangeWorkflow;
use App\Support\DataKepegawaianFilters;
use Illuminate\Http\Request;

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
                ? 'operator.pegawai-changes.index'
                : 'operator.datakepegawaian.index',
            $query
        );
    }

    public function employees(Request $request, PegawaiChangeWorkflow $workflow)
    {
        $workflow->assertActiveOperator($request->user());
        $filters = DataKepegawaianFilters::validated($request);

        $data = DataKepegawaianFilters::apply(
            DataKepegawaian::query()->with('user'),
            $filters
        )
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
        $filters = DataKepegawaianFilters::validated($request);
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

}
