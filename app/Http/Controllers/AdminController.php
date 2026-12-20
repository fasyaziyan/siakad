<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\User;
use Illuminate\Support\Facades\Hash;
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
        $this->cekEmail($request);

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
        $this->cekEmail($request, $admin);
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

    /** Email login admin unik di sekolah ini. */
    private function cekEmail(Request $request, ?User $admin = null): void
    {
        $unik = SekolahAktif::unique('users', 'email');
        $request->validate(
            ['email' => ['required', 'email', $admin ? $unik->ignore($admin->id) : $unik]],
            [
                'email.required' => 'Email harus diisi!',
                'email.email' => 'Email harus valid!',
                'email.unique' => 'Email ini sudah dipakai admin lain di sekolah ini.',
            ],
        );
    }

    public function destroy(User $admin){
        $admin -> delete();
        return redirect()->back();
    }
}
