<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = User::where('role', 'pegawai')
            ->orderBy('name')
            ->paginate(15);

        return view('pages.akun-pegawai.index', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'username'  => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password'  => ['required', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
        ], [
            'username.unique'     => 'Username sudah digunakan oleh akun lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, atau garis bawah.',
            'password.min'        => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'name'      => trim($validated['name']),
            'username'  => strtolower(trim($validated['username'])),
            'password'  => Hash::make($validated['password']),
            'role'      => 'pegawai',
            'is_active' => $validated['is_active'],
        ]);

        return redirect()->route('akun-pegawai')->with('success', 'Akun pegawai berhasil ditambahkan!');
    }

    public function update(Request $request, User $user)
    {
        if ($user->id === $request->user()->id && !$request->boolean('is_active')) {
            return back()->withErrors(['error' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'username'  => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'password'  => ['nullable', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
        ], [
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'password.min'    => 'Password baru minimal 6 karakter.',
        ]);

        $updateData = [
            'name'      => trim($validated['name']),
            'username'  => strtolower(trim($validated['username'])),
            'is_active' => $validated['is_active'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        if (!$validated['is_active']) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return redirect()->route('akun-pegawai')->with('success', 'Data akun pegawai berhasil diperbarui!');
    }

    public function deactivate(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->update(['is_active' => false]);
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return redirect()->route('akun-pegawai')->with('success', "Akun {$user->name} berhasil dinonaktifkan.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->isPemilik()) {
            return back()->withErrors(['error' => 'Akun pemilik tidak dapat dihapus.']);
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
        ChatMessage::where('user_id', $user->id)->delete();

        try {
            $name = $user->name;
            $user->delete();

            return redirect()->route('akun-pegawai')->with('success', "Akun {$name} berhasil dihapus!");
        } catch (QueryException $e) {
            $user->update(['is_active' => false]);

            return redirect()->route('akun-pegawai')->with('success', "Akun {$user->name} memiliki riwayat transaksi/stok sehingga dinonaktifkan.");
        }
    }
}
