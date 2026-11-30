@php
  $metrik = [
    ['Tugas & Praktikum', 'dikumpulkan', 'total_tugas', 'Belum ada tugas'],
    ['Kuis', 'kuis_dikerjakan', 'total_kuis', 'Belum ada kuis'],
    ['Kehadiran', 'hadir', 'total_sesi', 'Belum ada sesi'],
  ];
  $barProgres = 'mt-1.5 block h-1.5 w-full max-w-32 overflow-hidden rounded-full bg-[#dfeffe]
                 [&::-webkit-progress-bar]:bg-[#dfeffe] [&::-webkit-progress-value]:bg-[#2b62a8]
                 [&::-moz-progress-bar]:bg-[#2b62a8]';
@endphp

<section class="{{ $panel }}" aria-labelledby="judul-progres">
  <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
    <h2 id="judul-progres" class="text-base font-bold text-[#173d6e]">Progres Mahasiswa</h2>
    <span class="text-sm text-slate-600">{{ count($rekap) }} mahasiswa</span>
  </header>

  @if ($rekap === [])
    <p class="{{ $kosong }}">Belum ada mahasiswa di kelas ini.</p>
  @else
    <div class="overflow-x-auto {{ $fokus }}" tabindex="0" role="region" aria-labelledby="judul-progres">
      <table class="w-full min-w-[40rem] text-left text-sm tabular-nums">
        <thead class="bg-[#eff6ff] text-[#173d6e]">
          <tr>
            <th scope="col" class="px-4 py-3 font-semibold">Mahasiswa</th>
            @foreach ($metrik as [$label])
              <th scope="col" class="px-4 py-3 font-semibold">{{ $label }}</th>
            @endforeach
            <th scope="col" class="px-4 py-3 font-semibold">Nilai Sementara</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($rekap as $r)
            <tr class="hover:bg-slate-50">
              <th scope="row" class="min-w-32 px-4 py-3 align-top font-semibold text-[#173d6e] [overflow-wrap:anywhere]">
                {{ $r['mahasiswa']->name }}
                @if ($r['mahasiswa']->nim_nidn)
                  <span class="mt-0.5 block text-xs font-normal text-slate-600">{{ $r['mahasiswa']->nim_nidn }}</span>
                @endif
              </th>

              @foreach ($metrik as [$label, $selesai, $total, $belumAda])
                <td class="px-4 py-3 align-top">
                  @if ($r[$total] > 0)
                    <span class="font-semibold text-[#173d6e]">{{ $r[$selesai] }} / {{ $r[$total] }}</span>
                    <progress value="{{ $r[$selesai] }}" max="{{ $r[$total] }}"
                              class="{{ $barProgres }}" aria-hidden="true"></progress>
                  @else
                    <span class="text-xs text-slate-600">{{ $belumAda }}</span>
                  @endif
                  @if ($selesai === 'hadir')
                    <span class="mt-1.5 block text-xs text-slate-600">Nilai kehadiran {{ $angka($r['kehadiran']) }}/100</span>
                  @endif
                </td>
              @endforeach

              <td class="px-4 py-3 align-top">
                <span class="inline-flex whitespace-nowrap rounded-lg bg-[#dfeffe] px-2.5 py-1 font-semibold text-[#173d6e]">{{ $angka($r['akhir']) }} ({{ $r['huruf'] }})</span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="{{ $panel }}" aria-labelledby="judul-aktivitas">
  <h2 id="judul-aktivitas" class="{{ $judulBagian }}">Aktivitas Terbaru</h2>
  <ol class="divide-y divide-slate-100">
    @forelse ($aktivitas as $a)
      <li class="flex items-start gap-3 px-4 py-3 sm:px-5">
        <span class="{{ $ikon }}"><i class="fa-solid {{ $a['ikon'] }}" aria-hidden="true"></i></span>
        <div class="min-w-0 flex-1 [overflow-wrap:anywhere]">
          <p class="text-sm text-slate-700"><strong class="font-semibold text-[#173d6e]">{{ $a['nama'] }}</strong> {{ $a['teks'] }}</p>
          <time datetime="{{ $a['waktu']->toIso8601String() }}" class="{{ $meta }} block">
            {{ \App\Support\Waktu::singkat($a['waktu']) }}
          </time>
        </div>
      </li>
    @empty
      <li class="{{ $kosong }}">Belum ada aktivitas mahasiswa.</li>
    @endforelse
  </ol>
</section>