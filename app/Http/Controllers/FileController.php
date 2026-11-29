<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Pengumpulan;
use App\Models\Tugas;
use App\Models\User;
use App\Support\PratinjauLampiran;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Local\LocalFilesystemAdapter;

class FileController extends Controller
{
    public function materi(Materi $materi)
    {
        $this->bolehAksesKelas($materi->kelas);
        abort_unless($materi->tipe === 'file', 404);

        $file = $this->pilihLampiran($materi->daftarLampiran());

        return $this->responsLampiran(
            $file['path'],
            $file['nama'],
            ! request()->boolean('unduh')
        );
    }

    public function tugas(Tugas $tugas)
    {
        $this->bolehAksesKelas($tugas->kelas);

        $file = $this->pilihLampiran($tugas->daftarLampiran());

        return $this->responsLampiran(
            $file['path'],
            $file['nama'],
            request()->boolean('lihat') && ! request()->boolean('unduh')
        );
    }

    public function pengumpulan(Pengumpulan $pengumpulan)
    {
        $user = auth()->user();

        $boleh = $pengumpulan->mahasiswa_id === $user->id
            || $pengumpulan->tugas->kelas->dosen_id === $user->id;

        abort_unless($boleh, 403);

        $file = $this->pilihLampiran($pengumpulan->daftarLampiran());

        return $this->responsLampiran(
            $file['path'],
            $file['nama'],
            request()->boolean('lihat') && ! request()->boolean('unduh')
        );
    }

    public function foto(User $user)
    {
        abort_unless($user->foto && Storage::exists($user->foto), 404);

        return Storage::response($user->foto);
    }

    private function responsLampiran(string $path, string $nama, bool $lihat)
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        $mime = $lihat ? PratinjauLampiran::mime($nama) : null;

        if ($mime === null) {
            return Storage::download($path, $nama, $headers);
        }

        $headers += [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ];

        // Dukungan byte range memungkinkan pengguna menggeser posisi video.
        if (
            str_starts_with($mime, 'video/')
            && Storage::getAdapter() instanceof LocalFilesystemAdapter
        ) {
            return response()->file(Storage::path($path), $headers)
                ->setPrivate()
                ->setContentDisposition('inline', $nama);
        }

        return Storage::response($path, $nama, $headers);
    }

    private function pilihLampiran(array $lampiran): array
    {
        return PratinjauLampiran::pilih(
            $lampiran,
            request()->query('lampiran', 0)
        );
    }

    private function bolehAksesKelas($kelas): void
    {
        if (auth()->user()->role === 'dosen') {
            $this->pastikanPengampu($kelas);
        } else {
            $this->pastikanAnggota($kelas);
        }
    }
}
