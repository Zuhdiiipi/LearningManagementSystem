<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->user();
        $hanyaBelum = $request->query('status') === 'belum-dibaca';
        $daftar = $hanyaBelum ? $pengguna->unreadNotifications() : $pengguna->notifications();

        return view('mahasiswa.notifikasi.index', [
            'notifikasi' => $daftar->orderByDesc('id')->paginate(15)
                ->appends($hanyaBelum ? ['status' => 'belum-dibaca'] : []),
            'hanyaBelum' => $hanyaBelum,
            'jumlahBelum' => $pengguna->unreadNotifications()->count(),
        ]);
    }

    public function buka(string $id)
    {
        $notif = auth()->user()->notifications()->findOrFail($id);
        $notif->markAsRead();

        return redirect($notif->data['url'] ?? route('mahasiswa.dashboard'));
    }

    public function bacaSemua()
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
