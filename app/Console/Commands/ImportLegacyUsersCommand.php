<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Import user dari MOOC lama (Moodle 3.11) ke MOOC baru.
 *
 * Masukan berupa file JSON Lines hasil ekspor tabel user Moodle (satu objek per baris:
 * id, username, email, firstname, lastname, password, auth, confirmed, lastlogin,
 * timecreated, nip, pangkat, jabatan, unit, hp).
 *
 * - Hash bcrypt Moodle ($2y$) dipakai apa adanya, jadi peserta login dengan password lama.
 *   Akun tanpa password lokal (Google/LDAP tanpa cache) diberi password acak dan perlu
 *   "Lupa Password".
 * - Email ganda: hanya akun yang paling baru login yang diambil.
 * - NIP disimpan bila 18 digit dan unik; bila dipakai beberapa akun, NIP diberikan ke akun
 *   yang paling baru login.
 * - User yang emailnya sudah ada di MOOC baru tidak diubah sama sekali.
 * - Bisa dijalankan ulang: user yang sudah diimpor (legacy_moodle_id) diperbarui profilnya,
 *   password tidak ditimpa.
 */
class ImportLegacyUsersCommand extends Command
{
    protected $signature = 'mooc:import-legacy-users
        {file : Path file JSON Lines hasil ekspor user MOOC lama}
        {--dry-run : Hanya hitung, tidak menyimpan apa pun}
        {--report= : Simpan daftar akun yang dilewati ke file CSV}';

    protected $description = 'Import user MOOC lama (Moodle) ke MOOC baru, password lama tetap berlaku';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_readable($file)) {
            $this->error("File tidak bisa dibaca: {$file}");

            return self::FAILURE;
        }

        $rows = [];
        $skipped = [];
        $total = 0;
        foreach (new \SplFileObject($file) as $line) {
            $line = trim((string) $line);
            if ($line === '') {
                continue;
            }
            $r = json_decode($line, true, 512, JSON_INVALID_UTF8_SUBSTITUTE); // sebagian data lama bukan UTF-8 valid
            if (! is_array($r) || empty($r['id'])) {
                continue;
            }
            $total++;
            $email = Str::lower(trim((string) ($r['email'] ?? '')));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || in_array($r['username'] ?? '', ['guest'], true)) {
                $skipped[] = [$r['id'], $r['username'] ?? '', $email, 'email tidak valid / akun sistem'];

                continue;
            }
            $r['email'] = $email;
            $rows[] = $r;
        }

        // Akun paling baru login didahulukan untuk email & NIP ganda.
        usort($rows, fn ($a, $b) => [(int) $b['lastlogin'], (int) $b['id']] <=> [(int) $a['lastlogin'], (int) $a['id']]);

        $existingEmails = DB::table('users')->whereNull('legacy_moodle_id')->pluck('email')
            ->map(fn ($e) => Str::lower($e))->flip();
        $takenNip = DB::table('users')->whereNull('legacy_moodle_id')->whereNotNull('nip')->pluck('nip')->flip();

        $seenEmail = [];
        $seenNip = [];
        $records = [];
        $stats = ['bcrypt' => 0, 'tanpa_password' => 0, 'nip' => 0];
        $unusable = null;
        foreach ($rows as $r) {
            if (isset($existingEmails[$r['email']])) {
                $skipped[] = [$r['id'], $r['username'], $r['email'], 'email sudah ada di MOOC baru'];

                continue;
            }
            if (isset($seenEmail[$r['email']])) {
                $skipped[] = [$r['id'], $r['username'], $r['email'], 'email ganda (dipakai akun lain yang lebih baru login: '.$seenEmail[$r['email']].')'];

                continue;
            }
            $seenEmail[$r['email']] = $r['id'];

            $nip = preg_replace('/\D/', '', (string) ($r['nip'] ?? ''));
            if (strlen($nip) !== 18 && preg_match('/^\d{18}$/', (string) $r['username'])) {
                $nip = $r['username'];
            }
            if (strlen($nip) !== 18 || isset($seenNip[$nip]) || isset($takenNip[$nip])) {
                $nip = null;
            } else {
                $seenNip[$nip] = true;
                $stats['nip']++;
            }

            $hash = (string) ($r['password'] ?? '');
            if (str_starts_with($hash, '$2y$') && strlen($hash) === 60) {
                $stats['bcrypt']++;
            } else {
                $hash = $unusable ??= Hash::make(Str::random(64)); // tidak ada yang tahu passwordnya
                $stats['tanpa_password']++;
            }

            $phone = preg_replace('/[^\d+]/', '', (string) ($r['hp'] ?? ''));
            $name = trim(preg_replace('/\s+/', ' ', ($r['firstname'] ?? '').' '.($r['lastname'] ?? '')));
            $created = (int) ($r['timecreated'] ?? 0) > 0 ? date('Y-m-d H:i:s', (int) $r['timecreated']) : now()->toDateTimeString();

            $records[] = [
                'legacy_moodle_id' => (int) $r['id'],
                'name' => Str::limit($name !== '' ? $name : $r['username'], 250, ''),
                'nip' => $nip,
                'pangkat_golongan' => $this->clean($r['pangkat'] ?? null),
                'jabatan' => $this->clean($r['jabatan'] ?? null),
                'unit_organisasi' => $this->clean($r['unit'] ?? null),
                'email' => $r['email'],
                'phone' => strlen($phone) >= 8 && strlen($phone) <= 20 ? $phone : null,
                'email_verified_at' => (int) ($r['confirmed'] ?? 0) === 1 ? $created : null,
                'password' => $hash,
                'created_at' => $created,
                'updated_at' => now()->toDateTimeString(),
            ];
        }

        $this->table(['Keterangan', 'Jumlah'], [
            ['Baris di file', $total],
            ['Akan diimpor / diperbarui', count($records)],
            ['  - password lama (bcrypt) tetap berlaku', $stats['bcrypt']],
            ['  - tanpa password lokal (perlu Lupa Password)', $stats['tanpa_password']],
            ['  - dengan NIP (bisa login pakai NIP)', $stats['nip']],
            ['Dilewati', count($skipped)],
        ]);

        if ($report = $this->option('report')) {
            $fh = fopen($report, 'w');
            fputcsv($fh, ['moodle_id', 'username', 'email', 'alasan']);
            foreach ($skipped as $s) {
                fputcsv($fh, $s);
            }
            fclose($fh);
            $this->line("Daftar akun dilewati: {$report}");
        }

        if ($this->option('dry-run')) {
            $this->warn('Dry run: tidak ada data yang disimpan.');

            return self::SUCCESS;
        }

        $role = Role::findByName('peserta', 'web');
        $bar = $this->output->createProgressBar(count($records));
        DB::transaction(function () use ($records, $role, $bar) {
            // NIP yang dipindah antar-akun hasil import sebelumnya dikosongkan dulu agar tidak bentrok unique.
            DB::table('users')->whereNotNull('legacy_moodle_id')->update(['nip' => null]);

            foreach (array_chunk($records, 500) as $chunk) {
                DB::table('users')->upsert(
                    $chunk,
                    ['legacy_moodle_id'],
                    // Password tidak ditimpa pada import ulang: peserta mungkin sudah menggantinya.
                    ['name', 'nip', 'pangkat_golongan', 'jabatan', 'unit_organisasi', 'email', 'phone', 'updated_at']
                );

                $ids = DB::table('users')->whereIn('legacy_moodle_id', array_column($chunk, 'legacy_moodle_id'))->pluck('id');
                DB::table('model_has_roles')->insertOrIgnore($ids->map(fn ($id) => [
                    'role_id' => $role->id,
                    'model_type' => \App\Models\User::class,
                    'model_id' => $id,
                ])->all());
                $bar->advance(count($chunk));
            }
        });
        $bar->finish();
        $this->newLine();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->info('Selesai. Total user hasil import: '.DB::table('users')->whereNotNull('legacy_moodle_id')->count());

        return self::SUCCESS;
    }

    private function clean(?string $value): ?string
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        return in_array($value, ['', '-', '0', '1'], true) ? null : Str::limit($value, 250, '');
    }
}
