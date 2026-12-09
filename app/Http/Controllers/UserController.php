<?php

namespace App\Http\Controllers;

use App\Models\History;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {

        $users = User::all();
        return view('user', [
            'title' => 'Pengguna',
            'users' => $users
        ]);
    }

    public function add()
    {
        return view('add-user', [
            'title' => 'Tambah Pengguna'
        ]);
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'name' => 'required|unique:users,name',
            'role' => 'required',
        ], [
            'name.required' => 'Nama wajib diisi',
            'name.unique' => 'Nama sudah terdaftar',
            'role.required' => 'Peran wajib dipilih',
        ]);

        try {
            $password = Str::lower($validated['name'] . "123");
            DB::transaction(function () use ($validated, $password) {
                $user = User::create([
                    'name' => $validated['name'],
                    'password' => bcrypt($password)
                ]);
                $user->assignRole($validated['role']);

                History::create([
                    'user_id' => Auth::id(),
                    'keterangan' => Auth::user()->name . " Menambahkan " . $validated['name'] . ' Kedalam sistem',
                    'tanggal' => Carbon::now()
                ]);
            });

            return redirect('/users')->with('success', 'Pengguna berhasil ditambah');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function delete($id)
    {


        try {
            $user = User::where('id', $id)->firstOrFail();

            if ($user->id === Auth::id()) {
                throw new Exception("Anda tidak bisa menghapus diri sendiri");
            }

            History::create([
                'user_id' => Auth::id(),
                'keterangan' => Auth::user()->name . " Menonaktifkan " . $user->name . " pada sistem",
                'tanggal' => Carbon::now()
            ]);

            $user->delete();
            return redirect('/users')->with('success', "Pengguna berhasil dinonaktifkan");
        } catch (\Exception $e) {
            return back()
                ->with('error', $e->getMessage());
        }
    }

    public function update($id)
    {

        $user = User::where('id', $id)->firstOrFail();
        $roles = Role::all();
        return view('update-user', [
            'title' => 'Ubah Pengguna',
            'roles' => $roles,
            'user' => $user
        ]);
    }

    public function edit(Request $request, $id)
    {

        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('users','name')->ignore($id)
            ],
            'role' => 'required'
        ], [
            'name.required' => 'Nama wajib diisi',
            'name.unique' => 'Nama sudah terdaftar',
            'role.required' => 'Peran wajib dipilih'
        ]);

        $user = User::where('id', $id)->firstOrFail();
        $user->name = $validated['name'];
        $user->syncRoles([$validated['role']]);
        $user->save();

        return redirect('/users')->with('success', 'Pengguna berhasil diubah');
    }

    public function changePassword()
    {
        return view('barang.change-password', [
            'title' => 'Ubah Kata Sandi'
        ]);
    }

    public function storePassword(Request $request)
    {
        $validated = $request->validate([
            'password' => 'required|min:5|confirmed',
            'password_confirmation' => 'required|min:5'
        ], [
            'password.required' => 'Kata sandi wajib diisi',
            'password.min' => 'Kata sandi minimal 5 karakter',
            'password.confirmed' => 'Kata sandi dan konfirmasi kata sandi berbeda',
            'password_confirmation.required' => 'Konfirmasi kata sandi wajib diisi',
            'password_confirmation.min' => 'Konfirmasi kata sandi minimal 5 karakter'
        ]);
        try {

            $user = Auth::user();

            if (Hash::check($request->password, $user->password)) {
                throw new Exception('Kata sandi baru tidak boleh sama dengan kata sandi lama');
            }

            $request->user()->update([
                'password' => bcrypt($validated['password'])
            ]);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->with('success', 'Mengubah kata sandi berhasil dilakukan');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }
}
