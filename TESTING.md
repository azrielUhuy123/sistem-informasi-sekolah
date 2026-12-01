# QA Testing Environment

This project has a separate browser-testing environment. It must never use the production `.env`, production database, or production SMTP credentials.

## Environment

- Environment: `testing`
- Database: MySQL database `sekolah_app_testing`
- Mailer: Laravel `log`
- Mail log: `storage/logs/testing.log`
- Application URL: `http://127.0.0.1:8001`
- QA admin login (enter this NIP): `9000000000000001`
- QA admin password: `qa_admin_123`
- QA admin role: `guru` with PPDB access

The QA credential is only for local testing. Do not copy it into `.env` or production secrets.

### Login accounts for `sekolah_app_pegawai_qa`

These are separate from the `sekolah_app_testing` account above. The login form's **Username** field expects the employee NIP; enter the NIP shown below, not an email or a display name.

| Login (NIP) | Account / access | Role | Password |
|---|---|---|---|
| `9999000000000001` | QA Kepala Sekolah | `superadmin` | `QaLogin2026!` |
| `9999000000000002` | QA Guru Wali Kelas | `guru` - Wali Kelas | `QaLogin2026!` |
| `9999000000000003` | QA Guru Mata Pelajaran | `guru` - Guru Bidang | `QaLogin2026!` |
| `9999000000000004` | QA Guru PPDB | `guru` - PPDB | `QaLogin2026!` |
| `9999000000000005` | QA Guru Operator | `guru` - Operator | `QaLogin2026!` |
| `9999000000000006` | QA Guru Ekstrakurikuler | `guru` - Pembina Ekskul | `QaLogin2026!` |

The database also has a generic demo teacher account from `DatabaseSeeder`: NIP `9000000000000012`, password `guru123`. That is not one of the `PegawaiQaLoginSeeder` accounts.

Create or refresh the `sekolah_app_pegawai_qa` accounts with:

```powershell
php artisan db:seed --database=mysql --class="Database\Seeders\PegawaiQaLoginSeeder" --force
```

The seeder refuses to run unless the active database is exactly `sekolah_app_pegawai_qa`; it does not delete other users.

## Setup

Run these commands from the project root in PowerShell:

The current migration history contains a legacy MySQL index migration that fails on a fresh database because the index is still required by a foreign key. Do not run `migrate:fresh` against production or use it as the testing setup until that migration is fixed separately.

Provision the isolated test schema without copying production rows:

```powershell
$env:APP_ENV = 'testing'
$mysqldump = 'C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe'
$mysql = 'C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe'
New-Item -ItemType Directory -Force storage\testing | Out-Null
& $mysqldump --protocol=tcp -h 127.0.0.1 -P 3306 -u root --no-data --skip-triggers sekolah_app | Set-Content -Encoding utf8 storage\testing\schema.sql
cmd /c "`"$mysql`" --protocol=tcp -h 127.0.0.1 -P 3306 -u root sekolah_app_testing < storage\testing\schema.sql"
php artisan db:seed --class=Database\\Seeders\\TestingSeeder --env=testing --force
```

The dump uses `--no-data`; it copies schema only and must target `sekolah_app_testing`.
The testing seeder also initializes the active academic year and its initial rombel groups, so the QA assignment form has classes available immediately. The standard `DatabaseSeeder` and the database-guarded `PegawaiQaLoginSeeder` initialize the same academic baseline for their respective setups.

Start the testing server with the testing environment:

```powershell
php artisan serve --env=testing --host=127.0.0.1 --port=8001
```

The database name is intentionally different from the production database. Confirm the active environment before running destructive commands:

```powershell
php artisan about --env=testing
```

## Academic year rollover smoke test

Use an isolated test database and non-production student records:

1. Confirm the next Ganjil period exists. On activation, the system ensures the new intake cohort has only Grade I groups and rooms, copying Grade I room names from the latest earlier cohort or using IA-ID as a fallback.
2. Record and approve teacher promotion decisions for the source Genap period.
3. Activate/close the year. For active cohorts in Grade I-V, the system creates the next grade and copies the source room layout. Only approved `naik` decisions receive next-year placements; source placements are closed with `tanggal_keluar` and remain in history. `tinggal`, pending, rejected, and missing decisions receive no automatic target placement. Grade VI approved as `naik` is closed as a graduate.
4. Use **Assign Siswa** for approved repeaters, eligible PPDB entrants, or accepted transfers. Repeaters may be assigned across cohorts only at the same grade; PPDB is limited to Grade I and transfers to their registered target grade, using rooms that are active in the current school year.
5. After PPDB students have active class placements, test batch NIS generation.

Focused regression tests:

```powershell
php artisan test tests/Feature/AnnualRolloverTest.php tests/Feature/StudentAssignmentEligibilityTest.php tests/Feature/NisBatchWorkflowTest.php tests/Feature/TahunAjaranSemesterTransitionTest.php
```

## Email verification

Testing uses the Laravel `log` mailer and the isolated `testing` log channel. Email creation is verifiable from `storage/logs/testing.log`, including recipient, sender, subject, and rendered message content.

This is not an inbox-level mail capture server. Email delivery to an inbox and client rendering remain BLOCKED until an approved local Mailpit, MailHog, or Mailtrap service is provided. Do not point the testing environment at the production Gmail SMTP server.

For every email test, report separately:

- `EMAIL CREATED`: the application invoked the Mailable.
- `EMAIL CAPTURED`: the message appears in `storage/logs/testing.log`.
- `EMAIL CONTENT VERIFIED`: the logged HTML contains the expected fields/link.
- `EMAIL DELIVERY VERIFIED`: a test inbox received the message.

## Cleanup

After QA, remove only testing data:

```powershell
Remove-Item storage/logs/testing.log -ErrorAction SilentlyContinue
```

Do not run these commands without `--env=testing`.
