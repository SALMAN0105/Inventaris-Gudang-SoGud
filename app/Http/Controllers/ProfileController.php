<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('profile.index');
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $user->id,
            'photo' => 'sometimes|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'photo.image' => 'File yang diupload harus berupa gambar.',
            'photo.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'photo.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        if ($request->has('name')) {
            $user->name = $request->name;
        }

        if ($request->has('email')) {
            $user->email = $request->email;
        }

        if ($request->hasFile('photo')) {
            // Hapus foto lama jika ada
            if ($user->photo && file_exists(public_path('image/' . $user->photo))) {
                unlink(public_path('image/' . $user->photo));
            }

            $image = $request->file('photo');
            $imageName = time().'.'.$image->extension();
            $destinationPath = public_path('image');
            $fullDestinationPath = $destinationPath . DIRECTORY_SEPARATOR . $imageName;

            if (!File::isDirectory($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $tempPath = $image->store('temp', 'local');
            $tempFullPath = storage_path('app' . DIRECTORY_SEPARATOR . $tempPath);

            $watermarkService = new \App\Services\WatermarkService();
            if (!$watermarkService->saveWatermarkedImage($tempFullPath, $fullDestinationPath)) {
                if (File::exists($tempFullPath)) {
                    if (!@rename($tempFullPath, $fullDestinationPath)) {
                        File::move($tempFullPath, $fullDestinationPath);
                    }
                }
            }

            if (File::exists($tempFullPath)) {
                File::delete($tempFullPath);
            }

            $user->photo = $imageName;
        }
        
        $user->save();

        return redirect()->route('profile.index')->with('success', 'Profile berhasil diupdate!');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('profile.index')->with('success', 'Password berhasil diubah!');
    }
}
