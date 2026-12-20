{{--
    Kotak "Buat password baru" di halaman ubah akun (guru, siswa, admin).
    Password baru ditampilkan sekali dan wajib diganti pemiliknya saat login.
--}}
<x-card judul="Password" class="mt-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-base-content/70">Kalau pemilik akun lupa password, buat password baru. Password ditampilkan sekali, dan pemilik akun wajib menggantinya saat login.</p>
        <form action="{{ $aksi }}" method="post" onsubmit="return confirm('Buat password baru? Password lama tidak berlaku lagi.')">
            @csrf
            <button type="submit" class="btn btn-soft btn-sm">
                <span class="icon-[lucide--key-round] size-4"></span> Buat password baru
            </button>
        </form>
    </div>
    @error('password')
    <p class="mt-2 text-sm text-error">{{ $message }}</p>
    @enderror
</x-card>
<x-flash />
