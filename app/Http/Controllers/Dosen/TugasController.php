<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\Pengumpulan;
use App\Models\Tugas;
use App\Support\Lampiran;
use App\Support\Notifikasi;
use App\Support\PratinjauLampiran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TugasController extends Controller
{
    public function create(Kelas $kelas)
    {
        $this->pastikanPengampu($kelas);

        return view('dosen.tugas.form', [
            'kelas' => $kelas,
            'tugas' => new Tugas(['jenis' => request('jenis', 'tugas')]),
            'menuAktif' => 'tugas',
        ]);
    }

    public function edit(Tugas $tugas)
    {
        $this->pastikanPengampu($tugas->kelas);

        return view('dosen.tugas.form', [
            'kelas' => $tugas->kelas,
            'tugas' => $tugas,
            'menuAktif' => 'tugas',
        ]);
    }

    public function terkumpul(Tugas $tugas)
    {
        $kelas = $tugas->kelas;
        $this->pastikanPengampu($kelas);

        return view('dosen.tugas.terkumpul', [
            'tugas' => $tugas,
            'kelas' => $kelas,
            'menuAktif' => 'tugas',
            'pengumpulan' => $tugas->pengumpulan()
                ->with('mahasiswa')
                ->get()
                ->sortBy('mahasiswa.name'),
            'belum' => $kelas->mahasiswa()
                ->whereNotIn('users.id', $tugas->pengumpulan()->pluck('mahasiswa_id'))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, Kelas $kelas)
    {
        $this->pastikanPengampu($kelas);

        $data = $this->validasi($request);
        $files = Lampiran::dariInput($data);
        unset($data['files'], $data['file'], $data['jumlah_file']);

        $tugas = Lampiran::simpan(
            $files,
            'tugas',
            fn(array $atribut) => $kelas->tugas()->create($data + $atribut)
        );

        LogAktivitas::catat('Menerbitkan ' . $tugas->jenis . ' ' . $tugas->judul);

        Notifikasi::kirim(
            $kelas->mahasiswa,
            ucfirst($tugas->jenis) . ' baru: ' . $tugas->judul,
            ucfirst($tugas->jenis) . ' baru pada ' . $kelas->nama . '. Batas pengumpulan: '
                . $tugas->deadline->translatedFormat('d M Y H:i') . '.',
            route('mahasiswa.tugas.show', $tugas)
        );

        return redirect()
            ->route('dosen.kelas.show', [$kelas, 'tab' => 'tugas'])
            ->with('sukses', ucfirst($tugas->jenis) . ' diterbitkan dan mahasiswa diberi notifikasi email.');
    }

    public function show(Request $request, Tugas $tugas)
    {
        $kelas = $tugas->kelas;
        $this->pastikanPengampu($kelas);

        return response()->view('dosen.tugas.show', [
            'tugas' => $tugas->loadCount('pengumpulan'),
            'kelas' => $kelas,
            'menuAktif' => 'tugas',
            'jumlahMahasiswa' => $kelas->mahasiswa()->count(),
            'pratinjau' => PratinjauLampiran::untukTugas($request, $tugas),
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function update(Request $request, Tugas $tugas)
    {
        $this->pastikanPengampu($tugas->kelas);

        $data = $this->validasi($request);
        $files = Lampiran::dariInput($data);
        unset($data['files'], $data['file'], $data['jumlah_file']);

        $data['pengingat_terkirim'] = false;

        Lampiran::simpan($files, 'tugas', function (array $atribut) use ($tugas, $data) {
            DB::transaction(function () use ($tugas, $data, $atribut) {
                $terkunci = Tugas::query()->lockForUpdate()->findOrFail($tugas->id);

                if ($atribut['lampiran']) {
                    $lampiran = [
                        ...$terkunci->daftarLampiran(),
                        ...$atribut['lampiran'],
                    ];

                    $data += [
                        'lampiran' => $lampiran,
                        'file_path' => $lampiran[0]['path'],
                        'file_name' => $lampiran[0]['nama'],
                    ];
                }

                $terkunci->update($data);
            });
        });

        return redirect()
            ->route('dosen.tugas.show', $tugas)
            ->with('sukses', ucfirst($data['jenis']) . ' diperbarui.');
    }

    public function destroy(Tugas $tugas)
    {
        $kelas = $tugas->kelas;
        $this->pastikanPengampu($kelas);

        $lampiran = DB::transaction(function () use ($tugas) {
            $terkunci = Tugas::query()->lockForUpdate()->findOrFail($tugas->id);
            $lampiran = $terkunci->daftarLampiran();
            $terkunci->delete();

            return $lampiran;
        });

        Lampiran::hapus($lampiran);

        return redirect()
            ->route('dosen.kelas.show', [$kelas, 'tab' => 'tugas'])
            ->with('sukses', 'Tugas dihapus.');
    }

    public function nilai(Request $request, Pengumpulan $pengumpulan)
    {
        $tugas = $pengumpulan->tugas;
        $this->pastikanPengampu($tugas->kelas);

        $data = $request->validate([
            'nilai' => 'required|integer|min:0|max:100',
            'feedback' => 'nullable|max:1000',
        ], [
            'nilai.max' => 'Nilai maksimal 100.',
            'nilai.integer' => 'Nilai harus angka bulat.',
        ]);

        // Pertahankan waktu pengumpulan saat dosen menyimpan nilai.
        $pengumpulan->timestamps = false;
        $pengumpulan->update($data);

        LogAktivitas::catat(
            'Menilai tugas ' . $tugas->judul . ' milik ' . $pengumpulan->mahasiswa->name
        );

        Notifikasi::kirim(
            $pengumpulan->mahasiswa,
            'Nilai keluar: ' . $tugas->judul,
            'Tugas "' . $tugas->judul . '" sudah dinilai. Nilai kamu: ' . $pengumpulan->nilai . '.',
            route('mahasiswa.tugas.show', $tugas)
        );

        return back()->with('sukses', 'Nilai ' . $pengumpulan->mahasiswa->name . ' disimpan.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'jenis' => 'required|in:tugas,praktikum',
            'judul' => 'required|max:150',
            'instruksi' => 'required|max:5000',
            'deadline' => 'required|date',
            'file' => 'nullable|file|max:20480',
            'files' => 'nullable|array',
            'files.*' => 'required|file|max:20480',
            'jumlah_file' => 'nullable|integer|min:0',
        ], [
            'jenis.required' => 'Pilih Tugas atau Praktikum.',
            'instruksi.required' => 'Instruksi wajib diisi.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
            'files.*.max' => 'Ukuran setiap file maksimal 20 MB.',
        ]);
    }
}
