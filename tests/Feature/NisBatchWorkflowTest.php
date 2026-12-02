<?php

namespace Tests\Feature;

use App\Exports\NisPreviewExport;
use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\PenempatanSiswa;
use App\Models\PindahanPendaftar;
use App\Models\PpdbPendaftar;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Mail\PpdbDaftarUlangCredentialsMail;
use App\Services\NisGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class NisBatchWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_operator_with_nis_generate_assignment_can_access_generate_nis_pages(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);

        $ppdbAdmin = $this->createAssignedTeacher('ppdb', array_keys(config('assignment_menus.types.ppdb.menus')));
        $operatorWithoutNis = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.students']);
        $operatorWithNis = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.nis_generate']);

        $this->actingAs($ppdbAdmin)
            ->get(route('operator.generate-nis.index'))
            ->assertForbidden();

        $this->actingAs($ppdbAdmin)
            ->post(route('operator.generate-nis.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
            ])
            ->assertForbidden();

        $this->actingAs($operatorWithoutNis)
            ->get(route('operator.generate-nis.index'))
            ->assertForbidden();

        $this->actingAs($operatorWithNis)
            ->get(route('operator.dashboard'))
            ->assertOk()
            ->assertSee('Generate NIS')
            ->assertSee(route('operator.generate-nis.index'), false);

        $this->actingAs($operatorWithNis)
            ->get(route('operator.generate-nis.index'))
            ->assertOk()
            ->assertSee('Generate NIS Siswa')
            ->assertSee('Rombel')
            ->assertSee('Nama')
            ->assertSee('NIS');

        $this->assertFalse(Route::has('operator.ppdb.generate-nis.index'));
        $this->assertFalse(Route::has('operator.ppdb.generate-nis.store'));
    }

    public function test_preview_search_and_pagination_preserve_full_batch_nis_order(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $operator = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.nis_generate']);
        $previewRows = [];

        for ($number = 1; $number <= 26; $number++) {
            $previewRows[] = [
                'siswa_id' => $number,
                'nama' => sprintf('Siswa %02d', $number),
                'rombel' => 'I-A',
                'nis_preview' => sprintf('2627.1.%03d', $number),
            ];
        }

        $nisService = \Mockery::mock(NisGeneratorService::class);
        $nisService->shouldReceive('preview')->times(3)->andReturn($previewRows);
        $nisService->shouldReceive('countBelumDitempatkan')->times(3)->andReturn(0);
        $this->instance(NisGeneratorService::class, $nisService);

        $previewResponse = $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', ['tahun_ajaran_id' => $tahunAjaran->id]))
            ->assertOk()
            ->assertSee('2627.1.025')
            ->assertDontSee('2627.1.026')
            ->assertSee('page=2', false)
            ->assertSee('dt-filter-chips', false)
            ->assertSee('Tahun Ajaran: 2026/2027')
            ->assertSee('Urutan NIS berdasarkan rombel lalu abjad nama.')
            ->assertDontSee('Tahun Ajaran 2026/2027 —')
            ->assertSee('Cari rombel atau nama siswa...')
            ->assertSee('data-title="Generate NIS untuk Tahun Ajaran 2026/2027?"', false)
            ->assertSee('untuk semua 26 siswa', false)
            ->assertDontSee('name="konfirmasi"', false)
            ->assertSee('id="nis-tahun-ajaran"', false)
            ->assertSee('onchange="this.form.submit()"', false)
            ->assertSeeInOrder(['Cari rombel atau nama siswa...', 'Tahun Ajaran', 'Generate NIS (26)'])
            ->assertDontSee('data-dt-column-toggle', false)
            ->assertDontSee('bi-arrow-clockwise', false);

        $this->assertStringContainsString('form="operator-generate-nis-form"', $previewResponse->getContent());

        $searchResponse = $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'search' => 'Siswa 26',
            ]))
            ->assertOk()
            ->assertSee('Siswa 26')
            ->assertSee('2627.1.026')
            ->assertDontSee('2627.1.001')
            ->assertSee('Tahun Ajaran: 2026/2027');

        $this->assertSame(1, $searchResponse->viewData('preview')->total());

        $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'page' => 2,
            ]))
            ->assertOk()
            ->assertSee('Siswa 26')
            ->assertSee('2627.1.026')
            ->assertDontSee('Siswa 01');
    }

    public function test_empty_preview_distinguishes_no_ready_students_from_no_search_results(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $operator = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.nis_generate']);

        $nisService = \Mockery::mock(NisGeneratorService::class);
        $nisService->shouldReceive('preview')->twice()->andReturn([]);
        $nisService->shouldReceive('countBelumDitempatkan')->twice()->andReturn(0);
        $this->instance(NisGeneratorService::class, $nisService);

        $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', ['tahun_ajaran_id' => $tahunAjaran->id]))
            ->assertOk()
            ->assertSee('Belum ada siswa baru yang siap mendapatkan NIS pada tahun ajaran ini.')
            ->assertSee('Tahun Ajaran: 2026/2027');

        $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'search' => 'tidak ada',
            ]))
            ->assertOk()
            ->assertSee('Tidak ada siswa yang sesuai dengan kata kunci pencarian.')
            ->assertDontSee('Belum ada siswa baru yang siap mendapatkan NIS pada tahun ajaran ini.');
    }

    public function test_nis_preview_export_uses_selected_year_search_and_ignores_page(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $operator = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.nis_generate']);
        $previewRows = [
            [
                'siswa_id' => 1,
                'nama' => 'Siswa Cocok',
                'rombel' => 'I-A',
                'nis_preview' => '2627.1.001',
            ],
            [
                'siswa_id' => 2,
                'nama' => 'Siswa Lain',
                'rombel' => 'I-A',
                'nis_preview' => '2627.1.002',
            ],
        ];

        $nisService = \Mockery::mock(NisGeneratorService::class);
        $nisService->shouldReceive('preview')
            ->twice()
            ->with(\Mockery::on(fn (TahunAjaran $year): bool => $year->is($tahunAjaran)))
            ->andReturn($previewRows);
        $nisService->shouldReceive('countBelumDitempatkan')->once()->andReturn(0);
        $this->instance(NisGeneratorService::class, $nisService);
        Excel::fake();

        $filters = [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'search' => 'Cocok',
        ];
        $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee(e(route('operator.generate-nis.export', $filters)), false);

        $this->actingAs($operator)
            ->get(route('operator.generate-nis.export', $filters + ['page' => 2]))
            ->assertOk();

        Excel::assertDownloaded(
            'PREVIEW NIS TAHUN 2026-2027.xlsx',
            function (NisPreviewExport $export): bool {
                $rows = $export->collection()->all();

                return count($rows) === 1
                    && $rows[0]['nama'] === 'Siswa Cocok'
                    && $export->map($rows[0])[3] === '2627.1.001';
            }
        );
    }

    public function test_batch_nis_orders_by_rombel_then_alphabetical_student_name_and_updates_username(): void
    {
        Mail::fake();

        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $ppdbAdmin = $this->createAssignedTeacher('ppdb', array_keys(config('assignment_menus.types.ppdb.menus')));
        $operator = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.nis_generate']);

        // Daftar ulang dikonfirmasi tidak berurutan (Ade/Ardi lebih dulu)
        $ade = $this->createConfirmedPendaftar($tahunAjaran, 'ade', 'PPDB-2627-001', $ppdbAdmin);
        $ardi = $this->createConfirmedPendaftar($tahunAjaran, 'ardi', 'PPDB-2627-002', $ppdbAdmin);
        $charlie = $this->createConfirmedPendaftar($tahunAjaran, 'charlie', 'PPDB-2627-003', $ppdbAdmin);
        $budy = $this->createConfirmedPendaftar($tahunAjaran, 'budy', 'PPDB-2627-004', $ppdbAdmin);
        $andy = $this->createConfirmedPendaftar($tahunAjaran, 'andy', 'PPDB-2627-005', $ppdbAdmin);

        $angkatan = Angkatan::where('tahun', 2026)->firstOrFail();
        $gradeOne = KelasGrup::where('angkatan_id', $angkatan->id)
            ->whereHas('kelasMaster', fn ($query) => $query->where('tingkat', 'I'))
            ->firstOrFail();
        $this->assertSame(
            ['IA', 'IB', 'IC', 'ID'],
            Kelas::where('kelas_grup_id', $gradeOne->id)->orderBy('nama_kelas')->pluck('nama_kelas')->all()
        );
        $kelasMaster = KelasMaster::firstOrCreate(['tingkat' => 'I']);
        $kelasGrup = KelasGrup::firstOrCreate([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
        ]);

        $kelas1A = Kelas::firstOrCreate(['kelas_grup_id' => $kelasGrup->id, 'nama_kelas' => 'IA']);
        $kelas1B = Kelas::firstOrCreate(['kelas_grup_id' => $kelasGrup->id, 'nama_kelas' => 'IB']);

        // Tempatkan kelas: 1A = andy, budy, charlie; 1B = ade, ardi
        foreach ([$charlie, $andy, $budy] as $p) {
            $this->actingAs($ppdbAdmin)->post(route('operator.ppdb.penempatan-kelas.simpan', $p), ['kelas_id' => $kelas1A->id]);
        }
        foreach ([$ardi, $ade] as $p) {
            $this->actingAs($ppdbAdmin)->post(route('operator.ppdb.penempatan-kelas.simpan', $p), ['kelas_id' => $kelas1B->id]);
        }

        // Pastikan sebelum generate: siswa belum punya NIS dan preview terurut benar
        $preview = app(NisGeneratorService::class)->preview($tahunAjaran);
        $this->assertCount(5, $preview);
        $this->assertSame([
            ['nama' => 'andy', 'rombel' => 'I-A', 'nis_preview' => '2627.1.001'],
            ['nama' => 'budy', 'rombel' => 'I-A', 'nis_preview' => '2627.1.002'],
            ['nama' => 'charlie', 'rombel' => 'I-A', 'nis_preview' => '2627.1.003'],
            ['nama' => 'ade', 'rombel' => 'I-B', 'nis_preview' => '2627.1.004'],
            ['nama' => 'ardi', 'rombel' => 'I-B', 'nis_preview' => '2627.1.005'],
        ], array_map(fn ($row) => [
            'nama' => $row['nama'],
            'rombel' => $row['rombel'],
            'nis_preview' => $row['nis_preview'],
        ], $preview));

        $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', ['tahun_ajaran_id' => $tahunAjaran->id]))
            ->assertOk()
            ->assertSee('Preview NIS yang Akan Di-generate')
            ->assertSeeInOrder([
                '2627.1.001',
                '2627.1.002',
                '2627.1.003',
                '2627.1.004',
                '2627.1.005',
            ]);

        foreach ([$ade, $ardi, $charlie, $budy, $andy] as $pendaftar) {
            $this->assertNull(Siswa::findOrFail($pendaftar->fresh()->siswa_id)->nis);
        }

        // Eksekusi generate batch oleh operator
        $this->actingAs($operator)
            ->post(route('operator.generate-nis.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'NIS berhasil di-generate untuk 5 siswa.');

        Mail::assertSent(PpdbDaftarUlangCredentialsMail::class, 5);
        Mail::assertSent(
            PpdbDaftarUlangCredentialsMail::class,
            fn (PpdbDaftarUlangCredentialsMail $mail) => $mail->hasTo($andy->email)
                && $mail->nis === '2627.1.001'
                && str_contains($mail->resetUrl, '/reset-password/')
        );

        $expected = [
            [$andy, '2627.1.001'],
            [$budy, '2627.1.002'],
            [$charlie, '2627.1.003'],
            [$ade, '2627.1.004'],
            [$ardi, '2627.1.005'],
        ];

        foreach ($expected as [$pendaftar, $expectedNis]) {
            $siswa = Siswa::findOrFail($pendaftar->fresh()->siswa_id);
            $this->assertSame($expectedNis, $siswa->nis);
            $this->assertSame($expectedNis, $siswa->user->username);
            $this->assertFalse($siswa->user->is_active);
            $this->assertTrue($siswa->user->must_change_password);
        }
    }

    public function test_operator_can_print_student_activation_card_and_password_reset_activates_login(): void
    {
        $student = User::factory()->create([
            'name' => 'Siswa Uji',
            'email' => 'siswa-aktivasi@example.test',
            'username' => '2627.1.020',
            'role' => 'siswa',
            'approval_status' => 'approved',
            'is_active' => false,
            'must_change_password' => true,
        ]);
        $siswa = Siswa::create([
            'user_id' => $student->id,
            'nama' => $student->name,
            'nis' => $student->username,
            'jenis_kelamin' => 'L',
        ]);
        $student->update(['siswa_id' => $siswa->id]);
        $operator = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.students']);

        $this->actingAs($operator)
            ->get(route('operator.siswa.show', $siswa))
            ->assertOk()
            ->assertSee('Cetak Kartu Aktivasi / Reset Password')
            ->assertSee(route('operator.siswa.reset-password', $siswa), false);

        $response = $this->actingAs($operator)
            ->post(route('operator.siswa.reset-password', $siswa))
            ->assertOk()
            ->assertViewIs('tu.siswa.account-card')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('2627.1.020');

        $resetUrl = $response->viewData('resetUrl');
        $token = basename(parse_url($resetUrl, PHP_URL_PATH));

        $this->post(route('logout'));
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $student->email,
            'password' => 'student-new-password-123',
            'password_confirmation' => 'student-new-password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue($student->fresh()->is_active);
        $this->assertFalse($student->fresh()->must_change_password);
        $this->post(route('login'), [
            'username' => '2627.1.020',
            'password' => 'student-new-password-123',
        ])->assertRedirect(route('siswa.dashboard.index'));
        $this->assertAuthenticatedAs($student->fresh());
    }

    public function test_preview_warns_about_unplaced_students_and_supports_latecomer_susulan(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $ppdbAdmin = $this->createAssignedTeacher('ppdb', array_keys(config('assignment_menus.types.ppdb.menus')));
        $operator = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.nis_generate']);

        $andy = $this->createConfirmedPendaftar($tahunAjaran, 'Andy', 'PPDB-2627-101', $ppdbAdmin);
        $susulan = $this->createConfirmedPendaftar($tahunAjaran, 'Aaron', 'PPDB-2627-102', $ppdbAdmin);

        $angkatan = Angkatan::where('tahun', 2026)->firstOrFail();
        $kelasMaster = KelasMaster::firstOrCreate(['tingkat' => 'I']);
        $kelasGrup = KelasGrup::firstOrCreate([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
        ]);
        $kelas1A = Kelas::firstOrCreate(['kelas_grup_id' => $kelasGrup->id, 'nama_kelas' => 'IA']);

        // Baru Andy yang ditempatkan ke kelas; Aaron belum ditempatkan
        $this->actingAs($ppdbAdmin)
            ->post(route('operator.ppdb.penempatan-kelas.simpan', $andy), ['kelas_id' => $kelas1A->id]);

        $this->actingAs($operator)
            ->get(route('operator.generate-nis.index', ['tahun_ajaran_id' => $tahunAjaran->id]))
            ->assertOk()
            ->assertSee('1 siswa')
            ->assertSee('belum ditempatkan ke kelas')
            ->assertSee('Andy')
            ->assertDontSee('Aaron');

        // Operator tetap boleh generate untuk yang sudah ditempatkan
        $this->actingAs($operator)
            ->post(route('operator.generate-nis.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'NIS berhasil di-generate untuk 1 siswa.');

        $andySiswa = Siswa::findOrFail($andy->fresh()->siswa_id);
        $this->assertSame('2627.1.001', $andySiswa->nis);
        $this->assertNull(Siswa::findOrFail($susulan->fresh()->siswa_id)->nis);

        // Sekarang susulan ditempatkan -> harus lanjut 2627.1.002 tanpa mengubah Andy
        $this->actingAs($ppdbAdmin)
            ->post(route('operator.ppdb.penempatan-kelas.simpan', $susulan), ['kelas_id' => $kelas1A->id]);

        $this->actingAs($operator)
            ->post(route('operator.generate-nis.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'NIS berhasil di-generate untuk 1 siswa.');

        $this->assertSame('2627.1.001', $andySiswa->fresh()->nis);
        $this->assertSame('2627.1.002', Siswa::findOrFail($susulan->fresh()->siswa_id)->nis);
    }

    public function test_next_urut_handles_four_digit_nis_and_syncs_with_pindahan_grade_one(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);

        // Uji angka urutan > 999
        Siswa::create(['nama' => 'Siswa 999', 'nis' => '2526.1.999', 'jenis_kelamin' => 'L']);
        Siswa::create(['nama' => 'Siswa 1000', 'nis' => '2526.1.1000', 'jenis_kelamin' => 'P']);
        $this->assertSame(1001, app(NisGeneratorService::class)->nextUrut('2526.1.'));

        // Uji sinkronisasi dengan PindahanPendaftar tingkat I
        Siswa::create(['nama' => 'Siswa Batch 1', 'nis' => '2627.1.001', 'jenis_kelamin' => 'L']);
        $ppdbAdmin = $this->createAssignedTeacher('ppdb', array_keys(config('assignment_menus.types.ppdb.menus')));

        $pindahan = PindahanPendaftar::create([
            'no_pendaftaran' => 'PIND-2026/2027-999',
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => 'diterima',
            'status_daftar_ulang' => 'sudah',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'jenis_registrasi' => '02',
            'tingkat_tujuan' => 'I',
            'nama' => 'Pindahan Kelas 1',
            'jenis_kelamin' => 'L',
            'nomor_kk' => '6543210987654321',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2018-04-12',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => '1234567890123999',
            'alamat' => 'Jl. Merdeka No. 9',
            'desa' => 'Dago',
            'kecamatan' => 'Coblong',
            'kabupaten' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'jenis_pendidikan_asal' => 'SD',
            'nama_sekolah_asal' => 'SDN 02 Jakarta',
            'nisn_sekolah_asal' => '9876543219',
            'nomor_hp' => '081234567899',
            'email' => 'pindahan-sync@example.test',
        ]);

        $this->actingAs($ppdbAdmin)
            ->post(route('operator.pindahan.daftar-ulang.konfirmasi', $pindahan))
            ->assertRedirect();

        $this->assertSame('2627.1.002', $pindahan->fresh()->siswa->nis);
    }

    public function test_student_cannot_login_with_temporary_no_pendaftaran_before_or_after_nis_generation(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $ppdbAdmin = $this->createAssignedTeacher('ppdb', array_keys(config('assignment_menus.types.ppdb.menus')));
        $operator = $this->createAssignedTeacher('operator', ['operator.dashboard', 'operator.nis_generate']);

        $pendaftar = $this->createConfirmedPendaftar($tahunAjaran, 'Budi Login', 'PPDB-2627-LOGIN', $ppdbAdmin);
        $this->post(route('logout'));

        $siswa = Siswa::findOrFail($pendaftar->fresh()->siswa_id);
        $user = User::findOrFail($siswa->user_id);
        $user->update([
            'password' => Hash::make('secret123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        // Sebelum NIS digenerate: tidak bisa login memakai no_pendaftaran
        $this->post(route('login'), [
            'username' => 'PPDB-2627-LOGIN',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // Tempatkan & generate NIS
        $angkatan = Angkatan::where('tahun', 2026)->firstOrFail();
        $kelasMaster = KelasMaster::firstOrCreate(['tingkat' => 'I']);
        $kelasGrup = KelasGrup::firstOrCreate([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
        ]);
        $kelas1A = Kelas::firstOrCreate(['kelas_grup_id' => $kelasGrup->id, 'nama_kelas' => 'IA']);

        $this->actingAs($ppdbAdmin)
            ->post(route('operator.ppdb.penempatan-kelas.simpan', $pendaftar), ['kelas_id' => $kelas1A->id]);

        $this->actingAs($operator)
            ->post(route('operator.generate-nis.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
            ]);

        $this->post(route('logout'));

        // Setelah NIS digenerate: no_pendaftaran tetap ditolak, hanya NIS yang bisa login
        $this->post(route('login'), [
            'username' => 'PPDB-2627-LOGIN',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post(route('login'), [
            'username' => '2627.1.001',
            'password' => 'secret123',
        ])->assertRedirect(route('siswa.dashboard.index'));
        $this->assertAuthenticatedAs($user->fresh());
    }

    private function createConfirmedPendaftar(
        TahunAjaran $tahunAjaran,
        string $nama,
        string $noPendaftaran,
        User $ppdbAdmin
    ): PpdbPendaftar {
        $pendaftar = PpdbPendaftar::create([
            'no_pendaftaran' => $noPendaftaran,
            'tanggal_pendaftaran' => now()->toDateString(),
            'status' => 'diterima',
            'status_daftar_ulang' => 'sudah',
            'tanggal_daftar_ulang' => '2026-09-30',
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
            'nomor_kk' => '1234567890123456',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2018-01-01',
            'agama' => 'Islam',
            'kewarganegaraan' => 'Indonesia',
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
            'alamat' => 'Alamat peserta',
            'desa' => 'Desa',
            'kecamatan' => 'Kecamatan',
            'kabupaten' => 'Kabupaten',
            'provinsi' => 'Provinsi',
            'email' => strtolower(str_replace(' ', '-', $noPendaftaran)) . '@example.test',
        ]);

        $this->actingAs($ppdbAdmin)
            ->post(route('operator.ppdb.daftar-ulang.konfirmasi', $pendaftar))
            ->assertRedirect()
            ->assertSessionHas('success');

        return $pendaftar->fresh();
    }
}
