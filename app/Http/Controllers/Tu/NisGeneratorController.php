<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Exports\NisPreviewExport;
use App\Mail\PpdbDaftarUlangCredentialsMail;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\NisGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Maatwebsite\Excel\Facades\Excel;

class NisGeneratorController extends Controller
{
    public function index(Request $request, NisGeneratorService $nisService)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['sometimes', 'nullable', 'integer', 'exists:tahun_ajaran,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $semua = TahunAjaran::query()->orderByDesc('id')->get();
        $tahunId = array_key_exists('tahun_ajaran_id', $validated)
            ? $validated['tahun_ajaran_id']
            : TahunAjaran::aktif()?->id;
        $tahun = $tahunId ? $semua->firstWhere('id', (int) $tahunId) : null;
        $search = trim($validated['search'] ?? '');
        $allPreview = $tahun ? $nisService->preview($tahun) : [];
        $totalEligible = count($allPreview);
        $belumDitempatkan = $tahun ? $nisService->countBelumDitempatkan($tahun) : 0;

        $filteredPreview = $this->filterPreview($allPreview, $search);

        $perPage = 25;
        $page = (int) ($validated['page'] ?? 1);
        $preview = new LengthAwarePaginator(
            array_slice($filteredPreview, ($page - 1) * $perPage, $perPage),
            count($filteredPreview),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('tu.siswa.generate-nis', compact(
            'semua',
            'tahun',
            'preview',
            'search',
            'belumDitempatkan',
            'totalEligible'
        ));
    }

    public function export(Request $request, NisGeneratorService $nisService)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $tahun = TahunAjaran::findOrFail($validated['tahun_ajaran_id']);
        $rows = $this->filterPreview(
            $nisService->preview($tahun),
            trim($validated['search'] ?? '')
        );
        $tahunFile = str_replace('/', '-', $tahun->tahun);

        return Excel::download(
            new NisPreviewExport($rows),
            "PREVIEW NIS TAHUN {$tahunFile}.xlsx"
        );
    }

    private function filterPreview(array $rows, string $search): array
    {
        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => $search === ''
                || stripos(
                    $row['rombel'].' '.$row['nama'].' '.$row['nis_preview'],
                    $search
                ) !== false
        ));
    }

    public function store(Request $request, NisGeneratorService $nisService)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
        ]);

        $tahun = TahunAjaran::findOrFail($validated['tahun_ajaran_id']);
        $result = DB::transaction(fn () => $nisService->generateBatch($tahun));

        if ($result['generated'] === 0) {
            return back()->with('error', 'Tidak ada siswa yang siap di-generate NIS.');
        }

        $mailFailures = 0;
        $students = Siswa::with('user')
            ->whereIn('id', $result['generated_student_ids'])
            ->get();

        foreach ($students as $siswa) {
            $user = $siswa->user;
            if (! $user || ! $user->email) {
                $mailFailures++;
                Log::warning('Email aktivasi NIS PPDB tidak dikirim karena akun/email siswa tidak tersedia.', [
                    'siswa_id' => $siswa->id,
                ]);
                continue;
            }

            try {
                $resetUrl = route('password.reset', [
                    'token' => Password::createToken($user),
                    'email' => $user->email,
                ]);

                Mail::to($user->email)->send(new PpdbDaftarUlangCredentialsMail(
                    $siswa->nama,
                    (string) $siswa->nis,
                    $resetUrl,
                ));
            } catch (\Throwable $exception) {
                $mailFailures++;
                Log::error('Email aktivasi NIS PPDB gagal dikirim.', [
                    'siswa_id' => $siswa->id,
                    'exception' => get_class($exception),
                ]);
            }
        }

        $message = "NIS berhasil di-generate untuk {$result['generated']} siswa.";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} siswa dilewati (NIS sudah ada).";
        }

        $response = back()->with('success', $message);
        if ($mailFailures > 0) {
            $response->with(
                'warning',
                "Email aktivasi gagal dikirim untuk {$mailFailures} akun. Operator dapat membuat kartu aktivasi dari Master Data Siswa."
            );
        }

        return $response;
    }
}
