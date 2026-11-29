<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Helper untuk menormalisasi parameter pencarian/filter tabel dari HTTP request
 * agar template Blade tidak perlu menulis ulang logika parsing query.
 */
class TableQuery
{
    /**
     * Ambil nilai filter terpilih sebagai array string yang sudah divalidasi (opsional).
     *
     * @param  array<int, string>  $allowed
     * @return array<int, string>
     */
    public static function selected(string $key, array $allowed = [], ?Request $request = null): array
    {
        $request ??= request();
        $raw = $request->input($key, []);
        $values = is_array($raw) ? $raw : (filled($raw) ? [$raw] : []);

        $normalized = collect($values)
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => (string) $value);

        if ($allowed !== []) {
            $allowedStrings = array_map(static fn ($value) => (string) $value, $allowed);
            $normalized = $normalized->filter(fn (string $value) => in_array($value, $allowedStrings, true));
        }

        return $normalized->unique()->values()->all();
    }

    /**
     * Bangun daftar criteria untuk komponen <x-table.chips>.
     *
     * Setiap item pada $definitions dapat berupa:
     * - ['name' => 'search', 'label' => 'Search', 'type' => 'search']
     * - ['name' => 'status', 'label' => 'Status', 'allowed' => ['aktif', 'nonaktif'], 'labels' => ['aktif' => 'Aktif', ...]]
     *
     * @param  array<int, array<string, mixed>>  $definitions
     * @return array<int, array<string, mixed>>
     */
    public static function chips(array $definitions, ?Request $request = null): array
    {
        $request ??= request();
        $criteria = [];

        foreach ($definitions as $definition) {
            $name = $definition['name'] ?? null;
            $label = $definition['label'] ?? $name;
            if (! $name) {
                continue;
            }

            if (($definition['type'] ?? 'array') === 'search') {
                $value = trim((string) $request->input($name, ''));
                if ($value !== '') {
                    $criteria[] = [
                        'name' => $name,
                        'label' => $label,
                        'value' => $value,
                    ];
                }
                continue;
            }

            $allowed = $definition['allowed'] ?? [];
            $displayMap = $definition['labels'] ?? [];
            foreach (self::selected($name, $allowed, $request) as $value) {
                $criteria[] = [
                    'name' => $name,
                    'label' => $label,
                    'value' => $value,
                    'display' => $displayMap[$value] ?? $value,
                ];
            }
        }

        return $criteria;
    }

    /**
     * Periksa apakah salah satu parameter pencarian/filter pada request sedang aktif.
     *
     * @param  array<int, string>  $keys
     */
    public static function hasActive(array $keys, ?Request $request = null): bool
    {
        $request ??= request();

        foreach ($keys as $key) {
            $value = $request->input($key);
            if (is_array($value)) {
                if (collect($value)->contains(fn ($item) => filled($item))) {
                    return true;
                }
            } elseif (filled($value)) {
                return true;
            }
        }

        return false;
    }
}
