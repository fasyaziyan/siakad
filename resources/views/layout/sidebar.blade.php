@php
    // Menu per peran. 'aktif' berisi pola nama route yang menandai menu itu.
    $modul = \App\Support\ModulSekolah::untuk();
    // Menu keuangan dan tabungan untuk admin dan guru bendahara.
    $menuKeuangan = [];
    if ($modul->pakai('keuangan')) {
        $menuKeuangan = [
            ['Tunggakan & Siswa', 'keuangan.index', 'icon-[lucide--wallet]', ['keuangan.index', 'keuangan.kelas', 'keuangan.siswa']],
            ['Terbitkan Tagihan', 'keuangan.terbitkan', 'icon-[lucide--file-plus-2]', ['keuangan.terbitkan']],
            ['Penerimaan', 'keuangan.pembayaran', 'icon-[lucide--receipt]', ['keuangan.pembayaran']],
            ['Jenis Tagihan', 'keuangan.jenis.index', 'icon-[lucide--tags]', ['keuangan.jenis.*']],
        ];
    }
    if ($modul->pakai('tabungan')) {
        $menuKeuangan[] = ['Tabungan', 'tabungan.index', 'icon-[lucide--piggy-bank]', ['tabungan.*']];
    }
    if (Auth::guard('ortu')->check() && ! Auth::guard('user')->check() && ! Auth::guard('guru')->check() && ! Auth::guard('siswa')->check()) {
        $grup = [
            '' => [
                ['Beranda', 'ortu.index', 'icon-[lucide--house]', ['ortu.index', 'ortu.pengumuman']],
            ],
        ];
        if ($modul->pakai('notifikasi')) {
            $grup[''][] = ['Notifikasi', 'ortu.notifikasi.index', 'icon-[lucide--bell]', ['ortu.notifikasi.*']];
        }
        foreach (Auth::guard('ortu')->user()->anakAktif() as $anak) {
            $grup['Anak'][] = [$anak->nama, ['ortu.anak', $anak], 'icon-[lucide--graduation-cap]', ['ortu.anak', 'ortu.rapor']];
        }
    } elseif (Auth::guard('siswa')->check() && ! Auth::guard('siswa')->user()->isAktif()) {
        // Siswa lulus atau keluar: hanya rapor (EnsureSiswaAktif).
        $grup = [
            '' => [
                ['Rapot', 'siswa.index_rapot', 'icon-[lucide--book-open-check]', ['siswa.index_rapot', 'siswa.rapot_detail']],
            ],
        ];
    } elseif (Auth::guard('siswa')->check()) {
        $grup = [
            '' => [
                ['Dashboard', 'dashboard2', 'icon-[lucide--layout-dashboard]', ['dashboard2']],
                ['Profil', 'siswa.profile', 'icon-[lucide--user-round]', ['siswa.profile']],
                ['Rapot', 'siswa.index_rapot', 'icon-[lucide--book-open-check]', ['siswa.index_rapot', 'siswa.rapot_detail']],
            ],
        ];
        if ($modul->pakai('presensi')) {
            $grup[''][] = ['Presensi', 'presensi.siswa', 'icon-[lucide--calendar-check-2]', ['presensi.siswa']];
        }
        if ($modul->pakai('pengumuman')) {
            $grup[''][] = ['Pengumuman', 'pengumuman.papan', 'icon-[lucide--megaphone]', ['pengumuman.papan', 'pengumuman.baca']];
        }
        if ($modul->pakai('keuangan')) {
            $grup[''][] = ['Tagihan', 'keuangan.saya', 'icon-[lucide--wallet]', ['keuangan.saya']];
        }
        if ($modul->pakai('tabungan')) {
            $grup[''][] = ['Tabungan', 'tabungan.saya', 'icon-[lucide--piggy-bank]', ['tabungan.saya']];
        }
    } elseif (Auth::guard('guru')->check()) {
        $idGuru = Auth::guard('guru')->user()->getKey();
        $grup = [
            '' => [
                ['Dashboard', 'dashboard', 'icon-[lucide--layout-dashboard]', ['dashboard', 'home']],
                ['Profil', 'profile.gur', 'icon-[lucide--user-round]', ['profile.gur', 'password.edit']],
                ['Daftar Pelajaran', 'raport.mapel', 'icon-[lucide--book-open]', ['raport.mapel', 'nilai.show']],
            ],
        ];
        if (DB::table('ekstrakurikuler')->where('id_pembina', $idGuru)->where('aktif', true)->exists()) {
            $grup[''][] = ['Ekstrakurikuler', 'ekskul.saya', 'icon-[lucide--tent]', ['ekskul.saya', 'ekskul.anggota']];
        }
        if (DB::table('kokurikuler')->where('id_koordinator', $idGuru)->exists()) {
            $grup[''][] = ['Kokurikuler', 'kokurikuler.saya', 'icon-[lucide--sprout]', ['kokurikuler.saya', 'kokurikuler.nilai']];
        }
        if ($modul->pakai('presensi') && app(\App\Services\PresensiHarian::class)->guruBisaMengisi(Auth::guard('guru')->user())) {
            $grup[''][] = ['Presensi Harian', 'presensi.index', 'icon-[lucide--calendar-check-2]', ['presensi.index', 'presensi.isi', 'presensi.rekap']];
        }
        if ($modul->pakai('pengumuman')) {
            $grup[''][] = ['Pengumuman', 'pengumuman.papan', 'icon-[lucide--megaphone]', ['pengumuman.papan', 'pengumuman.baca']];
        }
        if ($menuKeuangan !== [] && app(\App\Services\KeuanganSiswa::class)->guruBendahara(Auth::guard('guru')->user())) {
            $grup['Keuangan'] = $menuKeuangan;
        }
        if (DB::table('kelas')->where('id_wali', $idGuru)->exists()) {
            $grup['Wali kelas'] = [
                ['Rapot Siswa', 'wali.index_rapot', 'icon-[lucide--clipboard-list]', ['wali.*']],
            ];
        }
    } else {
        $grup = [
            '' => [
                ['Dashboard', 'dashboard', 'icon-[lucide--layout-dashboard]', ['dashboard', 'home']],
            ],
            'Data master' => [
                ['Guru', 'guru.index', 'icon-[lucide--contact-round]', ['guru.*']],
                ['Siswa', 'siswa.index', 'icon-[lucide--users-round]', ['siswa.*']],
                ['Kelas', 'kelas.index', 'icon-[lucide--school]', ['kelas.*']],
                ['Mata Pelajaran', 'mata-pelajaran.index', 'icon-[lucide--library]', ['mata-pelajaran.*']],
                ['Penugasan Mengajar', 'mapel.index', 'icon-[lucide--book-open]', ['mapel.*']],
                ['Kurikulum', 'kurikulum.index', 'icon-[lucide--layers]', ['kurikulum.*']],
                ['Tingkat', 'tingkat.index', 'icon-[lucide--chart-no-axes-column]', ['tingkat.*']],
                ['Impor Excel', 'impor.index', 'icon-[lucide--file-spreadsheet]', ['impor.*']],
            ],
            'Nilai & Rapot' => [
                ['Nilai per Mapel', 'nilai.mapel', 'icon-[lucide--clipboard-check]', ['nilai.mapel', 'nilai.showmapel', 'nilai.showmapel_detail']],
                ['Rapot Siswa', 'nilai.show2', 'icon-[lucide--file-text]', ['nilai.show2', 'nilai.showadmin']],
                ['Penerbitan Rapor', 'rapor_kelas.index', 'icon-[lucide--send]', ['rapor_kelas.*']],
                ['Ekstrakurikuler', 'ekskul.index', 'icon-[lucide--tent]', ['ekskul.*']],
                ['Kokurikuler', 'kokurikuler.index', 'icon-[lucide--sprout]', ['kokurikuler.*']],
                ['Jadwal Input Nilai', 'nilai.jadwal', 'icon-[lucide--calendar-clock]', ['nilai.jadwal']],
            ],
            'Pengaturan' => [
                ['Persiapan Sekolah', 'persiapan.index', 'icon-[lucide--list-checks]', ['persiapan.*']],
                ['Identitas Sekolah', 'sekolah.edit', 'icon-[lucide--building-2]', ['sekolah.*']],
                ['Penilaian', 'penilaian.edit', 'icon-[lucide--sliders-horizontal]', ['penilaian.*']],
                ['Rapor', 'pengaturan-rapor.edit', 'icon-[lucide--file-cog]', ['pengaturan-rapor.*']],
                ['Modul', 'modul.edit', 'icon-[lucide--blocks]', ['modul.*']],
                ['Semester', 'semester.index', 'icon-[lucide--calendar-check]', ['semester.*']],
                ['Admin', 'admin.index', 'icon-[lucide--shield-user]', ['admin.*']],
                ['Log Akses Data', 'log-akses.index', 'icon-[lucide--scroll-text]', ['log-akses.*']],
                ['Langganan', 'langganan.show', 'icon-[lucide--receipt-text]', ['langganan.*']],
                ['Catatan Perubahan', 'catatan-perubahan', 'icon-[lucide--sparkles]', ['catatan-perubahan']],
            ],
        ];
        if ($modul->pakai('presensi')) {
            $grup[''][] = ['Presensi Harian', 'presensi.index', 'icon-[lucide--calendar-check-2]', ['presensi.*']];
        }
        if ($modul->pakai('pengumuman')) {
            $grup[''][] = ['Pengumuman', 'pengumuman.index', 'icon-[lucide--megaphone]', ['pengumuman.*']];
        }
        if ($modul->pakai('ortu')) {
            $grup['Data master'][] = ['Akun Orang Tua', 'orang-tua.index', 'icon-[lucide--users]', ['orang-tua.*']];
        }
        if ($menuKeuangan !== []) {
            $grup = array_slice($grup, 0, 3, true) + ['Keuangan' => $menuKeuangan] + array_slice($grup, 3, null, true);
        }
    }
@endphp
<aside class="drawer-side z-30">
    <label for="sidebar" aria-label="Tutup menu" class="drawer-overlay"></label>
    <div class="flex min-h-full w-64 flex-col border-r border-base-300 bg-base-100">
        <a href="{{ Auth::guard('siswa')->check() ? route('dashboard2') : (Auth::guard('ortu')->check() && ! Auth::guard('user')->check() && ! Auth::guard('guru')->check() ? route('ortu.index') : route('dashboard')) }}" class="flex h-16 shrink-0 items-center gap-3 px-5">
            <img src="{{ asset('images/Logo.png') }}" alt="" class="h-9 w-auto">
            <div class="leading-tight">
                <div class="font-bold tracking-tight">SIAKAD</div>
                <div class="text-xs text-base-content/50">{{ $sekolahIni?->nama }}</div>
            </div>
        </a>
        <ul class="menu w-full gap-0.5 px-3 pb-6">
            @foreach ($grup as $judul => $menu)
            @if ($judul !== '')
            <li class="menu-title mt-3">{{ $judul }}</li>
            @endif
            @foreach ($menu as [$label, $route, $ikon, $aktif])
            <li>
                <a href="{{ is_array($route) ? route(...$route) : route($route) }}" @class(['menu-active' => is_array($route) ? request()->fullUrlIs(route(...$route).'*') : Request::routeIs(...$aktif)])>
                    <span class="{{ $ikon }} size-[1.1rem]"></span>
                    {{ $label }}
                </a>
            </li>
            @endforeach
            @endforeach
        </ul>
    </div>
</aside>
