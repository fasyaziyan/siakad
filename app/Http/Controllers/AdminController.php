<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\User;
use Illuminate\Support\Facades\Hash;
use App\Support\DataTablesSql;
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
        $levels = 'admin';

        $admin = new User;
        $admin->name = $request->name;
        $admin->email = $request->email;
        $admin->password = Hash::make($request['password']);
        $admin->level = $levels;
        $admin->save();

        return redirect()->route('admin.index')->with('simpan', 'Data Berhasil Ditambah');
    }

    public function edit(Request $request, User $admin){
        return view('admin.edit', compact('admin'));
    }

    public function update(Request $request, User $admin){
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

    public function destroy(User $admin){
        $admin -> delete();
        return redirect()->back();
    }
}
