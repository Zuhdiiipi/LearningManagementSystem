@extends('layouts.panel')

@php
    $ubah = $kuis->exists;
    $judulHalaman = $ubah ? 'Ubah Kuis' : 'Tambah Kuis';
    $kembali = route('dosen.kelas.show', [$kelas, 'tab' => 'kuis']);
    $berlangsung = $ubah && $kuis->sedangDibuka();
    $jadwal = $kuis->mulai?->format('Y-m-d\TH:i');

    $daftarSoal = old('soal', $soal->map(fn($s) => $s->getAttributes())->all());
    $daftarSoal = is_array($daftarSoal) ? array_filter($daftarSoal, 'is_array') : [];
    $opsi = ['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E'];

    $panel = 'min-w-0 rounded-xl border border-solid border-slate-200 bg-white p-4 shadow-sm sm:p-6';
    $label = 'mb-1.5 block text-sm font-semibold text-lms-navy';
    $input = 'box-border block min-h-11 w-full min-w-0 rounded-lg border border-solid border-slate-300
            bg-white px-3 py-2 text-base text-slate-900 focus:border-lms-blue focus:outline-none
            focus:ring-2 focus:ring-lms-sky aria-invalid:border-red-400 read-only:bg-slate-100';
    $galat = 'mt-1 text-sm text-red-700';
    $fokus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lms-blue';
    $tombol = "inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold no-underline $fokus";
@endphp

@section('title', $judulHalaman)
@section('kembali', $kembali)

@section('content')
    <form id="form-quiz" method="POST"
        action="{{ $ubah ? route('dosen.kuis.update', $kuis) : route('dosen.kuis.store', $kelas) }}"
        class="mx-auto w-full max-w-2xl space-y-5">
        @csrf
        @if ($ubah)
            @method('PUT')
        @endif

        <section class="{{ $panel }} space-y-4" aria-labelledby="judul-form-kuis">
            <header class="[overflow-wrap:anywhere]">
                <h1 id="judul-form-kuis" class="text-xl font-semibold text-lms-navy sm:text-2xl">{{ $judulHalaman }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $kelas->mataKuliah->nama }} · {{ $kelas->nama }}</p>
            </header>

            <div>
                <label for="judul" class="{{ $label }}">Judul Kuis</label>
                <input id="judul" name="judul" type="text" value="{{ old('judul', $kuis->judul) }}" maxlength="150"
                    class="{{ $input }}" required
                    @error('judul') aria-invalid="true" aria-describedby="galat-judul" @enderror>
                @error('judul')
                    <p id="galat-judul" class="{{ $galat }}">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="mulai" class="{{ $label }}">Jadwal Kuis</label>
                <input id="mulai" name="mulai" type="datetime-local"
                    value="{{ $berlangsung ? $jadwal : old('mulai', $jadwal) }}" class="{{ $input }}"
                    @readonly($berlangsung) required
                    aria-describedby="petunjuk-jadwal{{ $errors->has('mulai') ? ' galat-mulai' : '' }}"
                    @error('mulai') aria-invalid="true" @enderror>
                <p id="petunjuk-jadwal" class="mt-1.5 text-sm text-slate-600">
                    {{ $berlangsung ? 'Jadwal terkunci selama sesi berlangsung.' : 'Mahasiswa bisa mulai mengerjakan setelah dosen menekan Buka Sesi.' }}
                </p>
                @error('mulai')
                    <p id="galat-mulai" class="{{ $galat }}">{{ $message }}</p>
                @enderror
            </div>

            <div class="max-w-52">
                <label for="durasi_menit" class="{{ $label }}">Durasi (menit)</label>
                <input id="durasi_menit" name="durasi_menit" type="number" min="1" max="600"
                    value="{{ old('durasi_menit', $kuis->durasi_menit) }}" class="{{ $input }}" required
                    @error('durasi_menit') aria-invalid="true" aria-describedby="galat-durasi" @enderror>
                @error('durasi_menit')
                    <p id="galat-durasi" class="{{ $galat }}">{{ $message }}</p>
                @enderror
            </div>
        </section>

        @if ($terkunci)
            <section class="{{ $panel }}" aria-labelledby="judul-soal">
                <h2 id="judul-soal" class="text-base font-semibold text-lms-navy">Daftar Soal</h2>
                <p class="mt-2 rounded-lg bg-lms-surface px-3 py-2 text-sm text-slate-700">
                    Soal terkunci karena sudah ada mahasiswa yang mengerjakan kuis.
                </p>

                <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm text-slate-700">
                    @foreach ($soal as $s)
                        <li class="whitespace-pre-wrap [overflow-wrap:anywhere]">{{ $s->pertanyaan }}</li>
                    @endforeach
                </ol>
            </section>
        @else
            <section aria-labelledby="judul-soal" class="space-y-3">
                <div>
                    <h2 id="judul-soal" class="text-base font-semibold text-lms-navy">Daftar Soal</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Isi pilihan A dan B, lalu tandai jawaban benar di kolom Kunci. Pilihan C–E opsional.
                    </p>
                    @error('soal')
                        <p class="{{ $galat }}">{{ $message }}</p>
                    @enderror
                </div>

                <div id="daftar-soal" class="space-y-3">
                    @foreach ($daftarSoal ?: [[]] as $indeksLama => $s)
                        @php
                            $i = $loop->index;
                            $pesanSoal = $errors->first('soal.' . $indeksLama . '.*');
                        @endphp

                        <article data-soal class="{{ $panel }}">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <h3 data-nomor class="text-base font-semibold text-lms-navy">Soal {{ $loop->iteration }}
                                </h3>

                                <button type="button" data-hapus aria-label="Hapus soal {{ $loop->iteration }}"
                                    class="{{ $fokus }} inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg
                               px-2 text-sm font-semibold text-red-700 hover:bg-red-50
                               disabled:cursor-not-allowed disabled:opacity-40"
                                    @disabled($loop->count === 1)>
                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    Hapus
                                </button>
                            </div>

                            <label class="{{ $label }}">
                                Pertanyaan
                                <textarea name="soal[{{ $i }}][pertanyaan]" rows="2" maxlength="2000" required
                                    class="{{ $input }} mt-1.5 min-h-20 resize-y font-normal" placeholder="Tulis pertanyaan">{{ $s['pertanyaan'] ?? '' }}</textarea>
                            </label>

                            <fieldset class="m-0 mt-4 min-w-0 border-0 p-0">
                                <legend class="{{ $label }} p-0">Pilihan Jawaban</legend>
                                <div aria-hidden="true"
                                    class="mb-1 ml-auto w-11 text-center text-xs font-semibold text-lms-navy">Kunci</div>

                                <div class="space-y-2">
                                    @foreach ($opsi as $o => $huruf)
                                        <div
                                            class="grid min-w-0 grid-cols-[1.5rem_minmax(0,1fr)_2.75rem] items-center gap-2
                                rounded-lg has-checked:bg-lms-wash">
                                            <span aria-hidden="true"
                                                class="text-center text-sm font-semibold text-lms-navy">{{ $huruf }}</span>

                                            <input type="text"
                                                name="soal[{{ $i }}][opsi_{{ $o }}]"
                                                data-opsi="{{ $o }}" value="{{ $s['opsi_' . $o] ?? '' }}"
                                                aria-label="Teks pilihan {{ $huruf }}" maxlength="255"
                                                @required($o === 'a' || $o === 'b')
                                                placeholder="{{ $o === 'a' || $o === 'b' ? 'Isi pilihan' : 'Opsional' }}"
                                                class="{{ $input }}">

                                            <label
                                                class="grid size-11 cursor-pointer place-items-center rounded-lg hover:bg-lms-wash">
                                                <input type="radio" name="soal[{{ $i }}][jawaban]"
                                                    value="{{ $o }}"
                                                    class="size-4 accent-lms-navy {{ $fokus }}"
                                                    @checked(($s['jawaban'] ?? null) === $o) @required($o === 'a')>
                                                <span class="sr-only">Pilihan {{ $huruf }} sebagai jawaban
                                                    benar</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>

                            @if ($pesanSoal)
                                <p data-galat-soal class="{{ $galat }}">{{ $pesanSoal }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>

                <button type="button" id="tambah-soal"
                    class="{{ $tombol }} cursor-pointer border border-solid border-lms-sky bg-white
                       text-lms-navy hover:bg-lms-wash">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Tambah Soal
                </button>
            </section>
        @endif

        <footer class="flex flex-wrap items-center justify-end gap-2 border-t border-solid border-slate-200 pt-4">
            <a href="{{ $kembali }}" class="{{ $tombol }} border border-solid hover:brightness-95"
                style="background-color: var(--color-lms-wash, #dfeffe); border-color: var(--color-lms-sky, #acd6fb); color: var(--color-lms-navy, #173d6e);">
                Batal
            </a>

            <button type="submit" class="{{ $tombol }} cursor-pointer border-0 hover:brightness-110"
                style="background-color: var(--color-lms-navy, #173d6e); color: #fff;">
                {{ $ubah ? 'Simpan Perubahan' : 'Simpan Kuis' }}
            </button>
        </footer>
    </form>
@endsection

@if (!$terkunci)
    @push('scripts')
        <script>
            (() => {
                const daftar = document.getElementById('daftar-soal');
                const tambah = document.getElementById('tambah-soal');
                const pola = daftar.firstElementChild.cloneNode(true);
                pola.querySelector('[data-galat-soal]')?.remove();
                let indeksBerikut = daftar.children.length;

                function perbaruiNomor() {
                    const jumlah = daftar.children.length;

                    Array.from(daftar.children).forEach((soal, indeks) => {
                        const nomor = indeks + 1;
                        soal.querySelector('[data-nomor]').textContent = 'Soal ' + nomor;

                        const hapus = soal.querySelector('[data-hapus]');
                        hapus.setAttribute('aria-label', 'Hapus soal ' + nomor);
                        hapus.disabled = jumlah === 1;
                    });
                }

                function perbaruiPilihanWajib(soal) {
                    const benar = soal.querySelector('input[type="radio"]:checked')?.value;

                    soal.querySelectorAll('[data-opsi]').forEach(input => {
                        const opsi = input.dataset.opsi;
                        input.required = opsi === 'a' || opsi === 'b' || opsi === benar;
                    });
                }

                tambah.addEventListener('click', () => {
                    const soal = pola.cloneNode(true);

                    soal.querySelectorAll('[name]').forEach(input => {
                        input.name = input.name.replace(/^soal\[\d+\]/, 'soal[' + indeksBerikut + ']');

                        if (input.type === 'radio') {
                            input.defaultChecked = false;
                            input.checked = false;
                        } else {
                            input.defaultValue = '';
                            input.value = '';
                        }
                    });

                    indeksBerikut++;
                    daftar.append(soal);
                    perbaruiPilihanWajib(soal);
                    perbaruiNomor();
                    soal.querySelector('textarea').focus();
                });

                daftar.addEventListener('click', event => {
                    const tombol = event.target.closest('[data-hapus]');
                    if (!tombol || daftar.children.length === 1) return;

                    const soal = tombol.closest('[data-soal]');
                    const tujuanFokus = soal.nextElementSibling || soal.previousElementSibling;

                    soal.remove();
                    perbaruiNomor();
                    tujuanFokus.querySelector('textarea').focus();
                });

                daftar.addEventListener('change', event => {
                    if (event.target.matches('input[type="radio"]')) {
                        perbaruiPilihanWajib(event.target.closest('[data-soal]'));
                    }
                });

                Array.from(daftar.children).forEach(perbaruiPilihanWajib);
            })();
        </script>
    @endpush
@endif
