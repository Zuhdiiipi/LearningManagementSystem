<?php

namespace App\Support;

use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PratinjauLampiran
{
    private const MIME = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'txt' => 'text/plain',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
    ];

    public static function mime(string $nama): ?string
    {
        $ekstensi = strtolower(pathinfo($nama, PATHINFO_EXTENSION));

        return self::MIME[$ekstensi] ?? null;
    }

    public static function mimeVideo(string $nama): ?string
    {
        $mime = self::mime($nama);

        return str_starts_with($mime ?? '', 'video/') ? $mime : null;
    }

    public static function excel(string $nama): bool
    {
        return strtolower(pathinfo($nama, PATHINFO_EXTENSION)) === 'xlsx';
    }

    public static function untukTugas(Request $request, Tugas $tugas): ?array
    {
        if (! $request->boolean('lihat')) {
            return null;
        }

        $file = self::pilih($tugas->daftarLampiran(), $request->query('lampiran', 0));
        $xlsx = self::excel($file['nama']);

        abort_unless($xlsx || self::mime($file['nama']) !== null, 404);

        return [
            'indeks' => $file['indeks'],
            'xlsx' => $xlsx,
            'excel' => $xlsx
                ? PratinjauExcel::dariPermintaan($request, $file['path'])
                : null,
        ];
    }
    
    public static function pilih(array $lampiran, mixed $pilihan): array
    {
        $indeks = filter_var($pilihan, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0],
        ]);

        abort_if($indeks === false || ! isset($lampiran[$indeks]), 404);

        $file = $lampiran[$indeks];
        abort_unless(Storage::exists($file['path']), 404);

        return ['indeks' => $indeks] + $file;
    }
}
