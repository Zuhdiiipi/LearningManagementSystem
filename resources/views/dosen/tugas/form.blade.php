@extends('layouts.panel')


@php
    $ubah = $tugas->exists;
    $jenis = old('jenis', $tugas->jenis ?? 'tugas');
    $judulHalaman = ($ubah ? 'Ubah ' : 'Tambah ') . ($jenis === 'praktikum' ? 'Praktikum' : 'Tugas');
    $kembali = route('dosen.kelas.show', [$kelas, 'tab' => 'tugas']);

    $label = 'mb-1.5 block text-sm font-semibold text-lms-navy';
    $input = 'box-border block min-h-11 w-full min-w-0 rounded-lg border border-solid border-slate-300
            bg-white px-3 py-2 text-base text-slate-900 focus:border-lms-blue focus:outline-none
            focus:ring-2 focus:ring-lms-sky aria-invalid:border-red-400';
    $opsiRadio = 'flex min-h-10 cursor-pointer items-center gap-2.5 rounded-lg border border-solid
                border-slate-200 bg-white px-3 py-2 text-sm font-medium text-lms-navy
                hover:bg-slate-50 has-checked:border-lms-blue has-checked:bg-lms-wash';
    $fokus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lms-blue';
    $tombol = "inline-flex min-h-11 items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold no-underline $fokus";

    $lampiran = $tugas->daftarLampiran();
    $errorFile =
        $errors->first('files') ?: $errors->first('files.*') ?: $errors->first('file') ?: $errors->first('jumlah_file');
@endphp

@section('title', $judulHalaman)
@section('kembali', $kembali)

@section('content')
    <div class="mx-auto w-full max-w-xl">
        <form method="POST" enctype="multipart/form-data"
            action="{{ $ubah ? route('dosen.tugas.update', $tugas) : route('dosen.tugas.store', $kelas) }}"
            class="overflow-hidden rounded-2xl border border-solid border-slate-200 bg-white shadow-sm">
            @csrf

            @if ($ubah)
                @method('PUT')
            @endif

            <div class="flex flex-col gap-4 p-4 sm:px-6 sm:py-5">
                <div class="min-w-0">
                    <label for="judul" class="{{ $label }}">Judul</label>

                    <input id="judul" name="judul" type="text" value="{{ old('judul', $tugas->judul) }}"
                        class="{{ $input }}" maxlength="150" required
                        @error('judul') aria-invalid="true" aria-describedby="error-judul" @enderror>

                    @error('judul')
                        <p id="error-judul" class="mt-1 mb-0 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset class="m-0 min-w-0 border-0 p-0" @error('jenis') aria-describedby="error-jenis" @enderror>
                    <legend class="{{ $label }} p-0">Jenis</legend>

                    <div class="grid grid-cols-1 gap-2">
                        @foreach (['tugas' => 'Tugas', 'praktikum' => 'Praktikum'] as $nilai => $teks)
                            <label class="{{ $opsiRadio }}">
                                <input type="radio" name="jenis" value="{{ $nilai }}" required
                                    class="size-4 shrink-0 accent-lms-navy" @checked($jenis === $nilai)>
                                {{ $teks }}
                            </label>
                        @endforeach
                    </div>

                    @error('jenis')
                        <p id="error-jenis" class="mt-1 mb-0 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="min-w-0">
                    <label for="deadline" class="{{ $label }}">Batas Pengumpulan</label>

                    <input id="deadline" name="deadline" type="datetime-local"
                        value="{{ old('deadline', $tugas->deadline?->format('Y-m-d\TH:i')) }}" class="{{ $input }}"
                        required @error('deadline') aria-invalid="true" aria-describedby="error-deadline" @enderror>

                    @error('deadline')
                        <p id="error-deadline" class="mt-1 mb-0 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="min-w-0">
                    <label for="instruksi" class="{{ $label }}">Instruksi untuk Mahasiswa</label>

                    <textarea id="instruksi" name="instruksi" rows="4" maxlength="5000" required
                        class="{{ $input }} min-h-28 resize-y"
                        @error('instruksi') aria-invalid="true" aria-describedby="error-instruksi" @enderror>{{ old('instruksi', $tugas->instruksi) }}</textarea>

                    @error('instruksi')
                        <p id="error-instruksi" class="mt-1 mb-0 text-xs text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="min-w-0">
                    <label for="file" class="{{ $label }}">
                        Lampiran <span class="font-normal text-slate-600">(opsional)</span>
                    </label>

                    <input type="hidden" name="jumlah_file">

                    <div id="pilihan-lampiran-tugas" class="space-y-2">
                        <input id="file" name="files[]" type="file" multiple
                            aria-describedby="info-file{{ $errorFile ? ' error-file' : '' }}"
                            @if ($errorFile) aria-invalid="true" @endif
                            class="{{ $fokus }} box-border block w-full min-w-0 rounded-lg border border-slate-300
                  bg-white p-1 text-sm text-slate-700 aria-invalid:border-red-400
                  file:mr-2 file:cursor-pointer file:rounded-md file:border-0
                  file:bg-[#dfeffe] file:px-3 file:py-2 file:font-semibold file:text-[#173d6e]">
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <button id="tambah-lampiran-tugas" type="button" hidden
                            class="{{ $fokus }} cursor-pointer rounded-md border border-[#acd6fb] bg-white
                   px-3 py-2 text-xs font-semibold text-[#173d6e] hover:bg-[#dfeffe]">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah pilihan file
                        </button>

                        <span id="jumlah-lampiran-tugas" class="text-xs text-slate-600" aria-live="polite"></span>
                    </div>

                    <p id="info-file" class="mt-1.5 mb-0 text-xs text-slate-600">Maksimal 20 MB per file.</p>

                    @if ($errorFile)
                        <p id="error-file" class="mt-1 mb-0 text-xs text-red-700">{{ $errorFile }}</p>
                    @endif

                    @if ($lampiran)
                        <div class="mt-3 rounded-lg bg-[#f4f7fb] px-3 py-2 text-xs text-slate-600 [overflow-wrap:anywhere]">
                            <p class="m-0 font-semibold text-[#173d6e]">Lampiran tersimpan</p>

                            <ul class="mt-1 mb-0 list-inside list-disc p-0">
                                @foreach ($lampiran as $file)
                                    <li>{{ $file['nama'] }}</li>
                                @endforeach
                            </ul>

                            <p class="mt-1 mb-0">File baru akan ditambahkan ke daftar ini.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex flex-col gap-1 border-t border-solid border-slate-200 bg-lms-surface px-4 py-3 sm:px-6">
                <button type="submit" class="{{ $tombol }} w-full cursor-pointer border-0 hover:brightness-110"
                    style="background-color: var(--color-lms-navy, #173d6e); color: #fff;">
                    {{ $ubah ? 'Simpan Perubahan' : 'Simpan dan Terbitkan' }}
                </button>
                <a href="{{ $kembali }}" class="{{ $tombol }} self-center text-lms-navy hover:bg-lms-wash">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const awal = document.getElementById('file');
            const wadah = document.getElementById('pilihan-lampiran-tugas');
            const tambah = document.getElementById('tambah-lampiran-tugas');
            const status = document.getElementById('jumlah-lampiran-tugas');

            function hitung() {
                const jumlah = [...wadah.querySelectorAll('input[type="file"]')]
                    .reduce((total, input) => total + input.files.length, 0);

                awal.form.elements.jumlah_file.value = jumlah;
                status.textContent = jumlah ? jumlah + ' file dipilih' : '';
            }

            tambah.addEventListener('click', () => {
                const baris = document.createElement('div');
                baris.className = 'flex items-center gap-2';

                const input = awal.cloneNode();
                input.value = '';
                input.removeAttribute('id');
                input.removeAttribute('aria-invalid');
                input.setAttribute('aria-label', 'Lampiran tambahan');

                const hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className =
                    'shrink-0 cursor-pointer rounded-md border-0 bg-white p-2 text-xs font-semibold text-red-700 hover:bg-red-50';
                hapus.textContent = 'Hapus';
                hapus.setAttribute('aria-label', 'Hapus pilihan lampiran tambahan');
                hapus.addEventListener('click', () => {
                    baris.remove();
                    hitung();
                    tambah.focus();
                });

                baris.append(input, hapus);
                wadah.append(baris);
                input.focus();
            });

            wadah.addEventListener('change', hitung);
            awal.form.addEventListener('submit', hitung);
            tambah.hidden = false;
            hitung();
        })();
    </script>
@endpush
