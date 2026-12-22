<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Support\DataTablesSql;
use App\Support\SekolahAktif;
class AdminController extends Controller
{
    public function index(Request $request) {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                User::query(),
                [
                    'name' => 'users.name',
                    'email' => 'users.email',
                ],
                ['users.id'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return view('admin.index');
    }

    public function create(){
        return view('admin.create');
    }

    public function store(Request $request){
        $this->cekIsian($request);

        $admin = new User;
        $admin->name = $request->name;
        $admin->email = $request->email;
        $admin->password = Hash::make($request['password']);
        // Password diketik admin lain: pemilik akun menggantinya saat login pertama.
        $admin->harus_ganti_password = true;
        $admin->save();

        return redirect()->route('admin.index')->with('simpan', 'Data Berhasil Ditambah');
    }

    public function edit(Request $request, User $admin){
        return view('admin.edit', compact('admin'));
    }

    public function update(Request $request, User $admin){
        $this->cekIsian($request, $admin);
        $admin->name = $request->name;
        $admin->email = $request->email;

        // Form edit tidak punya kolom password, jadi password lama tetap dipakai.
        // Password hanya diganti kalau request membawa password baru yang tidak kosong.
        if ($request->filled('password')) {
            $admin->password = Hash::make($request->input('password'));
        }

        $admin -> update();
        return redirect()->route('admin.index')->with('edit', 'Data Berhasil Diubah');
    }

    /**
     * Email login admin unik di sekolah ini. Password wajib untuk admin baru,
     * minimal 8 karakter seperti di Ganti password.
     */
    private function cekIsian(Request $request, ?User $admin = null): void
    {
        $unik = SekolahAktif::unique('users', 'email');
        $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', $admin ? $unik->ignore($admin->id) : $unik],
                'password' => [$admin ? 'nullable' : 'required', 'string', Password::min(8)],
            ],
            [
                'name.required' => 'Nama harus diisi!',
                'name.max' => 'Nama maksimal 255 karakter!',
                'password.required' => 'Password harus diisi!',
                'password.min' => 'Password minimal 8 karakter!',
                'email.required' => 'Email harus diisi!',
                'email.email' => 'Email harus valid!',
                'email.unique' => 'Email ini sudah dipakai admin lain di sekolah ini.',
            ],
        );
    }

    public function destroy(Request $request, User $admin){
        // Akun sendiri tidak bisa dihapus. Dengan begitu selalu ada paling
        // sedikit satu admin yang bisa login di sekolah ini.
        if ($admin->is(Auth::guard('user')->user())) {
            $pesan = 'Akunmu sendiri tidak bisa dihapus. Minta admin lain yang menghapusnya.';

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['message' => $pesan], 422)
                : redirect()->back()->with('gagal', $pesan);
        }

        $admin -> delete();

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->back();
    }
}
