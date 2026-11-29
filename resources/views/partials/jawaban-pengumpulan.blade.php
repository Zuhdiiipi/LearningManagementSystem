@php $lampiran = $jawaban->daftarLampiran(); @endphp

<ul class="m-0 grid list-none gap-2 p-0">
  @foreach ($lampiran as $indeks => $file)
    <li class="min-w-0">
      @if (\Illuminate\Support\Facades\Storage::exists($file['path']))
        @php
          $parameter = [$jawaban, 'lampiran' => $indeks];
          $mime = \App\Support\PratinjauLampiran::mime($file['nama']);
          $video = str_starts_with($mime ?? '', 'video/');
          $urlLihat = route('file.pengumpulan', $parameter + ['lihat' => 1]);
        @endphp

        <div class="rounded-lg border border-slate-200 bg-white p-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="m-0 min-w-0 text-sm font-semibold text-[#173d6e] [overflow-wrap:anywhere]">
              {{ $file['nama'] }}
            </p>

            <a href="{{ route('file.pengumpulan', $parameter + ['unduh' => 1]) }}"
               aria-label="Unduh {{ $file['nama'] }}"
               class="rounded-md px-2 py-1 text-sm font-semibold text-[#173d6e] no-underline
                      hover:bg-[#dfeffe] focus-visible:outline-2 focus-visible:outline-[#2b62a8]">
              Unduh
            </a>
          </div>

          @if ($mime)
            <details class="group mt-2 rounded-lg bg-[#f4f7fb]"
                     ontoggle="
                       if (!this.open) {
                         this.querySelector('video')?.pause();
                         return;
                       }

                       const bingkai = this.querySelector('iframe[data-src]');

                       if (bingkai) {
                         bingkai.src = bingkai.dataset.src;
                         bingkai.removeAttribute('data-src');
                       }
                     ">
              <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-[#173d6e]
                              hover:bg-[#dfeffe] focus-visible:outline-2 focus-visible:outline-[#2b62a8]">
                <span class="group-open:hidden">
                  {{ $video ? 'Putar Video' : 'Lihat File' }}
                </span>
                <span class="hidden group-open:inline">Tutup Pratinjau</span>
              </summary>

              <div class="p-2">
                @if ($video)
                  <video controls playsinline preload="none" aria-label="{{ $file['nama'] }}"
                         class="block max-h-[65vh] w-full rounded-lg bg-black">
                    <source src="{{ $urlLihat }}" type="{{ $mime }}">
                    Gunakan tombol Unduh untuk membuka video.
                  </video>
                @else
                  <iframe data-src="{{ $urlLihat }}"
                          title="Pratinjau {{ $file['nama'] }}"
                          class="block h-[65vh] min-h-72 w-full rounded-lg border border-slate-200 bg-white"></iframe>
                @endif
              </div>
            </details>
          @endif
        </div>
      @else
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
          <p class="font-semibold [overflow-wrap:anywhere]">{{ $file['nama'] }}</p>
          <p class="mt-1">File tidak ditemukan di penyimpanan.</p>
        </div>
      @endif
    </li>
  @endforeach

  @if (filled($jawaban->url))
    <li>
      @include('mahasiswa._file', [
        'judul' => 'Buka tautan jawaban',
        'url' => $jawaban->url,
        'link' => true,
      ])
    </li>
  @elseif ($lampiran === [])
    <li class="text-sm text-slate-600">
      Pengumpulan ini belum memiliki file atau tautan.
    </li>
  @endif
</ul>