@extends('pengelola.layout')
@section('title', $sekolah->nama)
@section('content')
<x-page-header :judul="$sekolah->nama" icon="icon-[lucide--school]" :breadcrumb="['Pengelola', 'Sekolah']"
    :keterangan="$sekolah->namaJenjang().' · '.$sekolah->namaNaungan()">
    <a href="{{ route('pengelola.sekolah.edit', $sekolah) }}" class="btn">
        <span class="icon-[lucide--pencil] size-4"></span> Ubah
    </a>
</x-page-header>

@include('pengelola._pesan')

<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat label="Siswa aktif" :nilai="$pemakaian['siswa']" icon="icon-[lucide--users]" warna="bg-info/10 text-info" />
    <x-stat label="Guru" :nilai="$pemakaian['guru']" icon="icon-[lucide--contact-round]" warna="bg-success/10 text-success" />
    <x-stat label="Kelas" :nilai="$pemakaian['kelas']" icon="icon-[lucide--door-open]" />
    <x-stat label="Nilai terakhir disimpan" :nilai="$pemakaian['nilai_terakhir']?->translatedFormat('j M Y') ?? 'Belum ada'" icon="icon-[lucide--clock]" warna="bg-warning/10 text-warning" />
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <x-card judul="Alamat dan status">
        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <dt class="text-base-content/60">Alamat</dt>
            <dd>
                @if ($sekolah->host())
                <a href="{{ $sekolah->url() }}" class="link" target="_blank" rel="noopener">{{ $sekolah->host() }}</a>
                @else
                Alamat server ini (SIAKAD_DOMAIN belum diatur)
                @endif
            </dd>
            <dt class="text-base-content/60">Slug</dt>
            <dd class="font-mono">{{ $sekolah->slug }}</dd>
            <dt class="text-base-content/60">Status</dt>
            <dd>
                @if ($sekolah->aktif)
                <span class="badge badge-success badge-soft">Aktif</span>
                @else
                <span class="badge badge-error badge-soft">Dihentikan</span>
                @endif
            </dd>
            <dt class="text-base-content/60">Nilai terisi</dt>
            <dd class="tabular-nums">{{ $pemakaian['nilai'] }}</dd>
        </dl>

        <form action="{{ route('pengelola.sekolah.status', $sekolah) }}" method="post" class="mt-6 flex flex-wrap items-end gap-3 border-t border-base-300 pt-6">
            @csrf
            <input type="hidden" name="aktif" value="{{ $sekolah->aktif ? 0 : 1 }}">
            <label class="grow">
                <span class="mb-1 block text-sm">Alasan (dicatat di log)</span>
                <input type="text" name="alasan" class="input input-sm w-full" placeholder="{{ $sekolah->aktif ? 'Misalnya: masa langganan habis' : 'Misalnya: sudah membayar' }}">
            </label>
            @if ($sekolah->aktif)
            <button type="submit" class="btn btn-error btn-soft btn-sm">Hentikan sekolah</button>
            @else
            <button type="submit" class="btn btn-success btn-sm">Aktifkan sekolah</button>
            @endif
        </form>
        @if ($sekolah->aktif)
        <p class="mt-2 text-xs text-base-content/60">Sekolah yang dihentikan tidak bisa dibuka siapa pun (admin, guru, siswa). Datanya tetap utuh.</p>
        @endif
    </x-card>

    <x-card judul="Masuk sebagai admin sekolah" keterangan="Untuk membantu sekolah. Alasan, waktu mulai dan selesai dicatat di log.">
        @if (! $sekolah->aktif)
        <p class="text-sm text-base-content/60">Sekolah ini sedang dihentikan. Aktifkan dulu untuk masuk.</p>
        @elseif ($admin->isEmpty())
        <p class="text-sm text-base-content/60">Sekolah ini belum punya akun admin.</p>
        @else
        <form action="{{ route('pengelola.sekolah.masuk', $sekolah) }}" method="post" target="_blank" class="grid gap-3">
            @csrf
            <x-select label="Akun admin" name="user_id">
                @foreach ($admin as $a)
                <option value="{{ $a->id }}" @selected((int) old('user_id') === $a->id)>{{ $a->name }} ({{ $a->email }})</option>
                @endforeach
            </x-select>
            <x-input label="Alasan" name="alasan" :value="old('alasan')" placeholder="Misalnya: admin minta bantuan atur semester baru" bantuan="Admin sekolah bisa membaca alasan ini." />
            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary btn-sm">
                    <span class="icon-[lucide--log-in] size-4"></span> Masuk di tab baru
                </button>
            </div>
        </form>
        <p class="mt-2 text-xs text-base-content/60">Tautan masuk berlaku {{ \App\Models\LogPengelola::MENIT_TOKEN }} menit dan hanya sekali. Tekan Selesai di spanduk atas halaman sekolah setelah membantu.</p>
        @endif
    </x-card>
</div>

<x-card judul="Akun admin" class="mt-6" :padding="false">
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($admin as $a)
                <tr>
                    <td>{{ $a->name }}</td>
                    <td>{{ $a->email }}</td>
                    <td class="text-right">
                        <form action="{{ route('pengelola.sekolah.password-admin', [$sekolah, $a->id]) }}" method="post"
                            onsubmit="return confirm('Buat password baru untuk admin ini? Password lamanya tidak berlaku lagi.')">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-xs">Buat password baru</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="text-base-content/60">Belum ada akun admin.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@php($langganan = $sekolah->langganan())
<x-card judul="Langganan" class="mt-6">
    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-base-content/60">Status</dt>
                <dd><span class="badge {{ $langganan->warna() }} badge-soft">{{ $langganan->nama() }}</span></dd>
                <dt class="text-base-content/60">Berlaku sampai</dt>
                <dd>{{ $langganan->sampai?->translatedFormat('j F Y') ?? 'Tanpa batas' }}</dd>
                @if ($langganan->tenggangSampai)
                <dt class="text-base-content/60">Baca saja mulai</dt>
                <dd>{{ $langganan->tenggangSampai->copy()->addDay()->translatedFormat('j F Y') }}, kalau belum diperpanjang</dd>
                @endif
            </dl>
            <form action="{{ route('pengelola.sekolah.langganan', $sekolah) }}" method="post" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                @method('PUT')
                @php($paket = old('paket', $sekolah->paket))
                <x-select label="Paket" name="paket">
                    <option value="">Belum dipilih (semua modul)</option>
                    @foreach (\App\Support\Paket::NAMA as $kunci => $nama)
                    <option value="{{ $kunci }}" @selected($paket === $kunci)>{{ $nama }}</option>
                    @endforeach
                    @if ($sekolah->paket && ! isset(\App\Support\Paket::NAMA[$sekolah->paket]))
                    <option value="{{ $sekolah->paket }}" @selected($paket === $sekolah->paket)>{{ $sekolah->paket }} (lama, semua modul)</option>
                    @endif
                </x-select>
                <x-input label="Berlaku sampai (kosong: tanpa batas)" name="langganan_sampai" type="date" :value="old('langganan_sampai', $sekolah->langganan_sampai?->toDateString())" />
                <p class="sm:col-span-2 text-xs text-base-content/60">Modul paket Rapor: {{ \App\Support\Paket::namaModul('rapor') }}. Paket Lengkap: semua modul. Modul di luar paket langsung mati di sekolah, termasuk login orang tua. Datanya tetap tersimpan dan muncul lagi kalau paketnya dinaikkan.</p>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="btn btn-sm">Simpan langganan</button>
                </div>
            </form>
        </div>
        <div>
            <form action="{{ route('pengelola.sekolah.tagihan', $sekolah) }}" method="post" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2 font-medium">Buat tagihan</div>
                <x-input label="Keterangan" name="keterangan" :value="old('keterangan')" placeholder="Langganan siakad 1 tahun" penuh />
                <x-input label="Jumlah (rupiah)" name="nominal" type="number" min="0" :value="old('nominal')" />
                <x-input label="Jatuh tempo" name="jatuh_tempo" type="date" :value="old('jatuh_tempo', \App\Support\WaktuSekolah::hariIni()->addDays(14)->toDateString())" />
                <x-input label="Awal periode" name="periode_mulai" type="date" :value="old('periode_mulai', ($sekolah->langganan_sampai ?? \App\Support\WaktuSekolah::hariIni()->subDay())->copy()->addDay()->toDateString())" />
                <x-input label="Akhir periode" name="periode_sampai" type="date" :value="old('periode_sampai')" />
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="btn btn-primary btn-sm">Buat tagihan</button>
                </div>
            </form>
        </div>
    </div>

    @if ($tagihan->isNotEmpty())
    <div class="-mx-6 mt-6 overflow-x-auto border-t border-base-300">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Keterangan</th>
                    <th class="text-right">Jumlah</th>
                    <th>Jatuh tempo</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tagihan as $t)
                @include('pengelola._tagihan_baris', ['t' => $t])
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>

<x-card judul="Data sekolah" keterangan="Untuk sekolah yang meminta salinan datanya atau berhenti berlangganan. Lihat docs/data-pribadi.md." class="mt-6">
    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <p class="text-sm">Unduh semua data sekolah ini dalam satu file ZIP: satu CSV per tabel dan foto siswa dan guru. Password tidak ikut, NIK siswa sudah dibuka.</p>
            <form action="{{ route('pengelola.sekolah.ekspor', $sekolah) }}" method="post" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-sm">
                    <span class="icon-[lucide--download] size-4"></span> Ekspor data (ZIP)
                </button>
            </form>
            <p class="mt-2 text-xs text-base-content/60">File ini berisi data pribadi anak. Serahkan ke sekolah lewat jalur yang aman dan hapus salinanmu setelahnya.</p>
        </div>
        <div>
            @if ($sekolah->aktif)
            <p class="text-sm text-base-content/60">Hapus semua data hanya bisa dilakukan setelah sekolah dihentikan.</p>
            @else
            <form action="{{ route('pengelola.sekolah.hapus-data', $sekolah) }}" method="post" class="grid gap-3"
                onsubmit="return confirm('Hapus SEMUA data {{ $sekolah->nama }}? Ini tidak bisa dibatalkan.')">
                @csrf
                <p class="text-sm">Hapus semua data sekolah ini: siswa, guru, nilai, rapor, akun dan foto. <span class="font-medium text-error">Tidak bisa dibatalkan.</span> Ekspor dulu kalau sekolah masih memerlukan datanya.</p>
                <x-input label="Ketik slug sekolah ({{ $sekolah->slug }}) untuk menghapus" name="konfirmasi" />
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-error btn-sm">
                        <span class="icon-[lucide--trash-2] size-4"></span> Hapus semua data
                    </button>
                </div>
            </form>
            @endif
        </div>
    </div>
</x-card>

<x-card judul="Log sekolah ini" keterangan="20 catatan terakhir." class="mt-6" :padding="false">
    @include('pengelola._log', ['log' => $log])
</x-card>
@endsection
