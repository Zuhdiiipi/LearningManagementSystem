@extends('layouts.panel')

@section('title', 'Notifikasi')
@section('kembali', route('mahasiswa.dashboard'))

@section('content')
  @php
    $ikon = [
      'Materi' => 'fa-book-open',
      'Tugas' => 'fa-file-pen',
      'Nilai' => 'fa-star',
      'Pengingat' => 'fa-clock',
      'Quiz' => 'fa-circle-question',
      'Kuis' => 'fa-circle-question',
      'Absensi' => 'fa-calendar-check',
    ];
    $fokus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2b62a8]';
    $filter = "inline-flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold no-underline $fokus";
  @endphp

  <div class="mx-auto w-full max-w-4xl space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-2xl font-bold tracking-tight text-[#173d6e] sm:text-3xl">Notifikasi</h1>
      @if ($jumlahBelum)
        <form method="POST" action="{{ route('mahasiswa.notifikasi.baca-semua') }}">
          @csrf
          <button type="submit" class="{{ $fokus }} inline-flex min-h-10 cursor-pointer items-center gap-2
                         rounded-lg border-0 bg-[#173d6e] px-3 py-2 text-sm font-semibold text-white hover:bg-[#2b62a8]">
            <i class="fa-solid fa-check-double" aria-hidden="true"></i>
            Tandai semua dibaca
          </button>
        </form>
      @endif
    </header>

    <section aria-label="Daftar notifikasi" class="rounded-xl border border-slate-200 bg-white shadow-sm">
      <nav aria-label="Filter notifikasi" class="flex flex-wrap gap-2 border-b border-slate-200 px-3 py-2.5 sm:px-4">
        <a href="{{ route('mahasiswa.notifikasi') }}" @if (! $hanyaBelum) aria-current="page" @endif
           class="{{ $filter }} {{ $hanyaBelum ? 'text-slate-700 hover:bg-slate-100' : 'bg-[#dfeffe] text-[#173d6e]' }}">
          Semua
        </a>
        <a href="{{ route('mahasiswa.notifikasi', ['status' => 'belum-dibaca']) }}"
           @if ($hanyaBelum) aria-current="page" @endif
           class="{{ $filter }} {{ $hanyaBelum ? 'bg-[#dfeffe] text-[#173d6e]' : 'text-slate-700 hover:bg-slate-100' }}">
          Belum dibaca
          <span class="rounded-full bg-white px-2 py-0.5 text-xs tabular-nums text-[#173d6e]">{{ $jumlahBelum }}</span>
        </a>
      </nav>

      @if ($notifikasi->isEmpty())
        <div class="px-5 py-10 text-center text-slate-600">
          <i class="fa-regular fa-bell mb-3 text-xl text-[#4d6a92]" aria-hidden="true"></i>
          <p>{{ $notifikasi->total() ? 'Tidak ada notifikasi di halaman ini.' : ($hanyaBelum ? 'Semua notifikasi sudah dibaca.' : 'Belum ada notifikasi.') }}</p>
        </div>
      @else
        <ul class="divide-y divide-slate-100">
          @foreach ($notifikasi as $n)
            @php
              $jenis = $n->data['jenis'] ?? 'Info';
              $belum = $n->read_at === null;
            @endphp
            <li>
              <a href="{{ route('mahasiswa.notifikasi.buka', $n->id) }}"
                 class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-3 px-4 py-3 no-underline
                        focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#2b62a8]
                        sm:px-5 {{ $belum ? 'bg-[#f4f8ff] hover:bg-[#eaf3ff]' : 'hover:bg-slate-50' }}">
                <span class="grid size-9 place-items-center rounded-lg bg-[#dfeffe] text-[#173d6e]">
                  <i class="fa-solid {{ $ikon[$jenis] ?? 'fa-bell' }}" aria-hidden="true"></i>
                </span>
                <div class="min-w-0 [overflow-wrap:anywhere]">
                  <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-600">
                    <span class="font-semibold text-[#173d6e]">{{ $jenis === 'Quiz' ? 'Kuis' : $jenis }}</span>
                    <span aria-hidden="true">·</span>
                    <time datetime="{{ $n->created_at->toIso8601String() }}">{{ $n->created_at->translatedFormat('j M Y, H:i') }}</time>
                  </p>
                  <h2 class="mt-1 text-sm font-semibold text-[#173d6e] sm:text-base">{{ $n->data['judul'] ?? 'Pemberitahuan' }}</h2>
                  @if (filled($n->data['pesan'] ?? null))
                    <p class="mt-1 text-sm leading-5 text-slate-700">{{ $n->data['pesan'] }}</p>
                  @endif
                </div>
                @if ($belum)
                  <span class="mt-1.5 size-2.5 rounded-full bg-[#2b62a8]">
                    <span class="sr-only">Belum dibaca</span>
                  </span>
                @else
                  <i class="fa-solid fa-chevron-right mt-1 text-xs text-slate-400" aria-hidden="true"></i>
                @endif
              </a>
            </li>
          @endforeach
        </ul>
      @endif

      @if ($notifikasi->hasPages())
        <div class="border-t border-slate-200 px-4 py-3">{{ $notifikasi->links() }}</div>
      @endif
    </section>
  </div>
@endsection