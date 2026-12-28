<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Kejuruan;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    use RegistersUsers;

    protected $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Validator utama untuk pendaftaran
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'unique:users,nip'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'user_type' => ['required', 'in:instruktur,pegawai_biasa'], // Menambah 'pegawai'
            // Kejuruan wajib diisi HANYA jika user_type adalah instruktur
            'kejuruan_id' => ['required_if:user_type,instruktur', 'nullable', 'exists:kejuruan,id'],
        ]);
    }

    /**
     * Method untuk menampilkan form
     */
    public function showPegawaiRegistrationForm()
    {
        $kejuruanList = Kejuruan::all();
        return view('auth.register_pegawai', compact('kejuruanList'));
    }

    /**
     * Handle proses pendaftaran
     */
    public function registerPegawai(Request $request)
    {
        // 1. Jalankan Validasi
        $this->validator($request->all())->validate();

        // 2. Logika penentuan kejuruan_id
        // Jika pegawai biasa, pastikan kejuruan_id bernilai null
        $kejuruanId = ($request->user_type === 'instruktur') ? $request->kejuruan_id : null;

        // 3. Simpan User
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'nip' => $request->nip,
            'password' => Hash::make($request->password),
            'role' => $request->user_type, // Role mengikuti pilihan (instruktur/pegawai)
            'user_type' => $request->user_type,
            'kejuruan_id' => $kejuruanId,
            'is_verified' => false,
        ]);

        return redirect()->route('registration.success');
    }

    public function showRegistrationSuccess()
    {
        return view('auth.registration_success');
    }
}