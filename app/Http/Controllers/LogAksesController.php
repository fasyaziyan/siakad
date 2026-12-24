<?php

namespace App\Http\Controllers;

use App\Models\LogAkses;
use App\Models\LogPengelola;
use App\Models\Siswa;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Log akses data pribadi siswa untuk admin sekolah: siapa melihat, mengubah,
 * mencetak atau mengunduh data siswa, dan kapan. Bisa disaring per siswa,
 * tindakan, peran dan tanggal.
 */
class LogAksesController extends Controller
{
    public function index(Request $request)
    {
        $saring = $request->validate([
            'siswa' => 'nullable|string|max:40',
            'aksi' => ['nullable', Rule::in(array_keys(LogAkses::AKSI))],
            'peran' => ['nullable', Rule::in(array_keys(LogAkses::PERAN))],
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
        ]);

        $siswa = isset($saring['siswa']) ? Siswa::whereKey($saring['siswa'])->first() : null;

        $log = LogAkses::with(['siswa', 'kelas'])
            ->when(isset($saring['siswa']), fn ($q) => $q->where('subjek_tipe', 'siswa')->where('subjek_id', $saring['siswa']))
            ->when(isset($saring['aksi']), fn ($q) => $q->where('aksi', $saring['aksi']))
            ->when(isset($saring['peran']), fn ($q) => $q->where('peran', $saring['peran']))
            ->when(isset($saring['dari']), fn ($q) => $q->where('created_at', '>=', \Illuminate\Support\Carbon::parse($saring['dari'])->startOfDay()))
            ->when(isset($saring['sampai']), fn ($q) => $q->where('created_at', '<=', \Illuminate\Support\Carbon::parse($saring['sampai'])->endOfDay()))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('log_akses.index', [
            'log' => $log,
            'siswa' => $siswa,
            'saring' => $saring,
            'hari' => LogAkses::hari(),
        ]);
    }

    /** Kapan penyedia aplikasi membuka data sekolah ini, dan alasannya. */
    public function penyedia()
    {
        return view('log_akses.penyedia', [
            'log' => LogPengelola::aksesSekolah(SekolahAktif::id())->with('admin')->latest('id')->paginate(50),
        ]);
    }
}
