<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Tugas;
use App\Support\Lampiran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Support\PratinjauLampiran;
use Closure;

class TugasController extends Controller
{
    public function show(Request $request, Tugas $tugas)
    {
        $this->pastikanAnggota($tugas->kelas);

        return response()->view('mahasiswa.tugas.show', [
            'tugas' => $tugas,
            'kelas' => $tugas->kelas,
            'kumpul' => $tugas->pengumpulan()
                ->where('mahasiswa_id', auth()->id())
                ->first(),
            'pratinjau' => PratinjauLampiran::untukTugas($request, $tugas),
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function kumpul(Request $request, Tugas $tugas)
    {
        $this->pastikanAnggota($tugas->kelas);

        $aturanFile = [
            'bail',
            'file',
            'max:512000',
            'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,png,jpg,jpeg,mp4,webm',
            function (string $atribut, $file, Closure $gagal): void {
                if (
                    $file->getSize() > 20 * 1024 * 1024
                    && ! in_array($file->getMimeType(), ['video/mp4', 'video/webm'], true)
                ) {
                    $gagal('Ukuran setiap file selain video maksimal 20 MB.');
                }
            },
        ];

        $pesanBatas = 'Video MP4 atau WebM maksimal 500 MB per file.';

        $data = $request->validate([
            'files' => 'required_without_all:file,url|nullable|array',
            'files.*' => ['required', ...$aturanFile],
            'file' => ['nullable', ...$aturanFile],
            'url' => 'nullable|string|url:http,https|max:2048',
            'jumlah_file' => 'nullable|integer|min:0',
            'catatan' => 'nullable|max:1000',
        ], [
            'files.required_without_all' => 'Pilih minimal satu file atau isi tautan jawaban.',
            'files.*.max' => $pesanBatas,
            'files.*.mimes' => 'Ada format file yang tidak didukung.',
            'file.max' => $pesanBatas,
            'file.mimes' => 'Format file tidak didukung.',
            'url.url' => 'Tautan jawaban harus menggunakan http:// atau https://.',
            'url.max' => 'Tautan jawaban maksimal 2048 karakter.',
        ]);

        $files = Lampiran::dariInput($data);

        [$kumpul, $lampiranLama] = Lampiran::simpan(
            $files,
            'pengumpulan',
            function (array $atribut) use ($tugas, $data) {
                return DB::transaction(function () use ($tugas, $data, $atribut) {
                    // Cegah dua pengiriman bersamaan membuat dua baris pengumpulan.
                    $terkunci = Tugas::query()->lockForUpdate()->findOrFail($tugas->id);

                    $kumpul = $terkunci->pengumpulan()
                        ->where('mahasiswa_id', auth()->id())
                        ->lockForUpdate()
                        ->first();

                    if ($kumpul?->nilai !== null) {
                        throw ValidationException::withMessages([
                            'files' => 'Tugas sudah dinilai, jawaban tidak bisa diganti.',
                        ]);
                    }

                    $lama = $kumpul?->daftarLampiran() ?? [];

                    $kumpul ??= $terkunci->pengumpulan()->make([
                        'mahasiswa_id' => auth()->id(),
                    ]);

                    $kumpul->fill($atribut + [
                        'url' => $data['url'] ?? null,
                        'catatan' => $data['catatan'] ?? null,
                        'waktu_kumpul' => now(),
                    ])->save();

                    return [$kumpul, $lama];
                });
            }
        );

        Lampiran::hapus($lampiranLama);
        $kumpul->setRelation('tugas', $tugas);

        if ($kumpul->terlambat()) {
            $lamaTerlambat = $kumpul->lamaTerlambat();

            LogAktivitas::catat(
                'Mengumpulkan ' . $tugas->jenis . ' ' . $tugas->judul
                    . ' (terlambat ' . $lamaTerlambat . ')'
            );

            return back()->with(
                'sukses',
                'Jawaban berhasil dikumpulkan, tetapi TERLAMBAT ' . $lamaTerlambat . ' dari batas waktu.'
            );
        }

        LogAktivitas::catat('Mengumpulkan ' . $tugas->jenis . ' ' . $tugas->judul);

        return back()->with('sukses', 'Jawaban berhasil dikumpulkan tepat waktu.');
    }

    public function batal(Tugas $tugas)
    {
        $this->pastikanAnggota($tugas->kelas);

        $lampiran = DB::transaction(function () use ($tugas) {
            $tugasTerkunci = Tugas::query()->lockForUpdate()->findOrFail($tugas->id);

            $kumpul = $tugasTerkunci->pengumpulan()
                ->where('mahasiswa_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($kumpul->nilai !== null) {
                return null;
            }

            $lampiran = $kumpul->daftarLampiran();
            $kumpul->delete();

            return $lampiran;
        });

        if ($lampiran === null) {
            return back()->with('gagal', 'Tugas sudah dinilai, pengiriman tidak bisa dibatalkan.');
        }

        Lampiran::hapus($lampiran);

        LogAktivitas::catat('Membatalkan pengumpulan ' . $tugas->jenis . ' ' . $tugas->judul);

        return back()->with('sukses', 'Pengiriman dibatalkan. Kamu bisa mengunggah file lagi.');
    }
}
