@php
  $lampiran = $tugas->daftarLampiran();
  $tombol = 'inline-flex min-h-10 items-center justify-center rounded-lg px-3 py-2 text-sm
             font-semibold no-underline focus-visible:outline-2 focus-visible:outline-offset-2
             focus-visible:outline-[#2b62a8]';
  $utama = 'bg-[#173d6e] text-white hover:bg-[#2b62a8]';
  $sekunder = 'border border-[#acd6fb] bg-white text-[#173d6e] hover:bg-[#dfeffe]';
@endphp

@if ($lampiran)
  <div id="lampiran-tugas" class="mt-4 scroll-mt-4 border-t border-slate-100 pt-4">
    <h3 class="mb-2 text-sm font-bold text-[#173d6e]">Lampiran Dosen</h3>

    <ul class="m-0 grid list-none gap-2 p-0">
      @foreach ($lampiran as $indeks => $file)
        @php
          $nama = $file['nama'];
          $mimeVideo = \App\Support\PratinjauLampiran::mimeVideo($nama);
          $bisaDilihat = \App\Support\PratinjauLampiran::mime($nama) !== null
            || \App\Support\PratinjauLampiran::excel($nama);
          $aktif = ($pratinjau['indeks'] ?? null) === $indeks;
          $parameter = [$tugas, 'lihat' => 1, 'lampiran' => $indeks];
          $tautanPratinjau = fn (array $tambahan = []) =>
            route($ruteTugas, $parameter + $tambahan) . '#lampiran-tugas';
        @endphp

        <li class="min-w-0 rounded-lg border border-slate-200 p-3">
          <div class="flex flex-wrap items-center gap-3">
            <span class="min-w-0 flex-1 text-sm font-semibold text-[#173d6e] [overflow-wrap:anywhere]">
              {{ $nama }}
            </span>

            <div class="flex flex-wrap gap-2">
              @if ($aktif)
                <a href="{{ route($ruteTugas, $tugas) }}#lampiran-tugas"
                   class="{{ $tombol }} {{ $sekunder }}">Tutup Pratinjau</a>
              @elseif ($bisaDilihat)
                <a href="{{ $tautanPratinjau() }}" class="{{ $tombol }} {{ $utama }}"
                   aria-label="{{ $mimeVideo ? 'Putar' : 'Lihat' }} {{ $nama }}">
                  {{ $mimeVideo ? 'Putar Video' : 'Lihat Lampiran' }}
                </a>
              @endif

              <a href="{{ route('file.tugas', [$tugas, 'lampiran' => $indeks, 'unduh' => 1]) }}"
                 class="{{ $tombol }} {{ $bisaDilihat ? $sekunder : $utama }}"
                 aria-label="Unduh {{ $nama }}">Unduh</a>
            </div>
          </div>

          @if ($aktif)
            <div class="mt-3 min-w-0">
              @if ($pratinjau['xlsx'])
                @include('partials.pratinjau-excel', [
                  'excel' => $pratinjau['excel'],
                  'tautanExcel' => $tautanPratinjau,
                ])
              @elseif ($mimeVideo)
                <video controls playsinline preload="metadata" aria-label="{{ $nama }}"
                       class="block max-h-[65vh] w-full rounded-lg bg-black">
                  <source src="{{ route('file.tugas', $parameter) }}" type="{{ $mimeVideo }}">
                  Gunakan tombol Unduh jika pemutar video tidak didukung.
                </video>
              @else
                <iframe src="{{ route('file.tugas', $parameter) }}" title="Pratinjau {{ $nama }}"
                        class="block h-[65vh] min-h-72 w-full rounded-lg border border-slate-200 bg-slate-50"></iframe>
              @endif
            </div>
          @endif
        </li>
      @endforeach
    </ul>
  </div>
@endif