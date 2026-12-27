<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Kejuruan; // Tambahkan ini
use App\Models\ProgramPelatihan; // Tambahkan ini
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // Tambahkan ini di setiap fungsi (index, create, store, edit, update, destroy)
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses Manajemen User.');
        }

        $users = User::with(['kejuruan', 'programPelatihan'])->orderBy('created_at', 'desc')->get();
        return view('user_management.index', compact('users'));
    }

    // --- FITUR BARU: CREATE & STORE --- //
    public function create()
    {
        $kejuruans = Kejuruan::all();
        $programs = ProgramPelatihan::all();
        return view('user_management.create', compact('kejuruans', 'programs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,instruktur,super_admin,pegawai_biasa', // Tambahkan super_admin
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_verified' => true 
        ]);

        return redirect()->route('user-management.index')->with('success', 'User berhasil ditambahkan.');
    }

    // --- FITUR BARU: EDIT & UPDATE --- //
    public function edit($id)
    {
        $user = User::findOrFail($id);
        $kejuruans = Kejuruan::all();
        $programs = ProgramPelatihan::all();
        return view('user_management.edit', compact('user', 'kejuruans', 'programs'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$id,
            'nip' => 'nullable|string|max:255|unique:users,nip,'.$id,
            // UPDATE: Sesuaikan role di sini
            'role' => 'required|in:admin,instruktur,super_admin,pegawai_biasa', 
            'kejuruan_id' => 'nullable|exists:kejuruan,id',
            'program_pelatihan_id' => 'nullable|exists:program_pelatihans,id',
            'password' => 'nullable|string|min:8',
            'is_admin_gudang' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'nip' => $request->nip,
            'role' => $request->role, // Ini akan menyimpan 'admin', 'instruktur', atau 'super_admin'
            'kejuruan_id' => $request->kejuruan_id,
            'program_pelatihan_id' => $request->program_pelatihan_id,
            // Tanda Admin Gudang hanya berlaku untuk role admin.
            'is_admin_gudang' => $request->role === 'admin' && $request->boolean('is_admin_gudang'),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('user-management.index')->with('success', 'Data User berhasil diperbarui.');
    }

     public function verify($id)
{
    $user = User::findOrFail($id);
    
    // IZINKAN jika role-nya adalah 'instruktur' ATAU 'admin'
    if (in_array($user->role, ['instruktur', 'admin', 'pegawai_biasa'])) {
        $user->update(['is_verified' => true]);
        return redirect()->back()->with('success', 'User berhasil diverifikasi!');
    }

    return redirect()->back()->with('error', 'Role user tidak dapat diverifikasi.');
}

public function unverify($id)
{
    $user = User::findOrFail($id);
    
    // IZINKAN jika role-nya adalah 'instruktur' ATAU 'admin'
    if (in_array($user->role, ['instruktur', 'admin', 'pegawai_biasa'])) {
        $user->update(['is_verified' => false]);
        return redirect()->back()->with('success', 'Verifikasi user berhasil dibatalkan.');
    }

    return redirect()->back()->with('error', 'Role user tidak dapat dibatalkan verifikasinya.');
}

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        // Tidak bisa menghapus diri sendiri
        if (auth()->user()->getKey() === $user->getKey()) {
            return redirect()->route('user-management.index')->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('user-management.index')->with('success', 'User berhasil dihapus.');
    }
}