<?php

namespace Database\Seeders;

use App\Models\DataKepegawaian;
use App\Models\Guru;
use App\Models\Penugasan;
use App\Models\PenugasanItem;
use App\Models\PenugasanMenu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PegawaiQaLoginSeeder extends Seeder
{
    private const DATABASE = 'sekolah_app_pegawai_qa';
    private const PASSWORD = 'QaLogin2026!';

    public function run(): void
    {
        if (DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new \RuntimeException('Seeder akun QA hanya boleh dijalankan pada database '.self::DATABASE.'.');
        }

        $this->call(MasterAkademikAwalSeeder::class);

        $accounts = [
            [
                'nip' => '9999000000000001',
                'name' => 'QA Kepala Sekolah',
                'job' => 'Kepala Sekolah',
                'role' => 'superadmin',
                'assignment' => null,
            ],
            [
                'nip' => '9999000000000002',
                'name' => 'QA Guru Wali Kelas',
                'job' => 'Guru - Wali Kelas',
                'role' => 'guru',
                'assignment' => 'wali',
            ],
            [
                'nip' => '9999000000000003',
                'name' => 'QA Guru Mata Pelajaran',
                'job' => 'Guru - Mata Pelajaran',
                'role' => 'guru',
                'assignment' => 'guru',
            ],
            [
                'nip' => '9999000000000004',
                'name' => 'QA Guru PPDB',
                'job' => 'Guru - Petugas PPDB',
                'role' => 'guru',
                'assignment' => 'ppdb',
            ],
            [
                'nip' => '9999000000000005',
                'name' => 'QA Guru Operator',
                'job' => 'Guru - Operator Sekolah',
                'role' => 'guru',
                'assignment' => 'operator',
            ],
            [
                'nip' => '9999000000000006',
                'name' => 'QA Guru Ekstrakurikuler',
                'job' => 'Guru - Pembina Ekstrakurikuler',
                'role' => 'guru',
                'assignment' => 'ekskul',
            ],
        ];

        DB::transaction(function () use ($accounts): void {
            $principal = null;

            foreach ($accounts as $account) {
                $employee = DataKepegawaian::query()->firstOrNew([
                    'nip' => $account['nip'],
                ]);

                if ($employee->exists && $employee->nama !== $account['name']) {
                    throw new \RuntimeException('NIP QA sudah dipakai oleh pegawai lain: '.$account['nip']);
                }

                $employee->fill([
                    'nama' => $account['name'],
                    'jabatan' => $account['job'],
                    'status_kepegawaian' => 'NON_PNS',
                    'approval_status' => 'approved',
                ]);
                $employee->save();

                $username = $account['nip'];
                $email = 'qa_'.$account['nip'].'@sdnmekarjaya.test';
                $conflictingUser = User::query()
                    ->where(function ($query) use ($email, $username): void {
                        $query->where('email', $email)
                            ->orWhere('username', $username);
                    })
                    ->where(function ($query) use ($employee): void {
                        $query->whereNull('pegawai_id')
                            ->orWhere('pegawai_id', '!=', $employee->id);
                    })
                    ->exists();

                if ($conflictingUser) {
                    throw new \RuntimeException('Email atau username QA sudah dipakai akun lain untuk NIP '.$account['nip'].'.');
                }

                $user = User::query()->updateOrCreate(
                    ['pegawai_id' => $employee->id],
                    [
                        'name' => $account['name'],
                        'username' => $username,
                        'email' => $email,
                        'password' => Hash::make(self::PASSWORD),
                        'role' => $account['role'],
                        'approval_status' => 'approved',
                        'approved_at' => now(),
                        'is_active' => true,
                        'must_change_password' => false,
                    ]
                );

                if ($account['role'] === 'superadmin') {
                    $principal = $user;
                }

                if ($account['assignment'] !== null) {
                    Guru::query()->firstOrCreate([
                        'data_kepegawaian_id' => $employee->id,
                    ]);
                }
            }

            if (! $principal) {
                throw new \RuntimeException('Akun Kepala Sekolah untuk akun QA tidak ditemukan.');
            }

            foreach ($accounts as $account) {
                if ($account['assignment'] === null) {
                    continue;
                }

                $employee = DataKepegawaian::query()->where('nip', $account['nip'])->firstOrFail();
                $assignment = Penugasan::query()->firstOrCreate(
                    [
                        'data_kepegawaian_id' => $employee->id,
                        'status' => 'active',
                    ],
                    [
                        'assigned_by' => $principal->id,
                        'published_at' => now(),
                    ]
                );
                $item = PenugasanItem::query()->firstOrCreate([
                    'penugasan_id' => $assignment->id,
                    'type' => $account['assignment'],
                ]);

                $menuKeys = array_keys(config("assignment_menus.types.{$account['assignment']}.menus", []));
                foreach ($menuKeys as $menuKey) {
                    PenugasanMenu::query()->firstOrCreate([
                        'penugasan_item_id' => $item->id,
                        'menu_key' => $menuKey,
                    ]);
                }
            }
        });
    }
}
