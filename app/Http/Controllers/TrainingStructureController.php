<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProgramPelatihan;
use App\Models\Paket;

class TrainingStructureController extends Controller
{
    public function getProgramByKejuruan($kejuruanId)
    {
        try {
            \Log::info('API called for getProgramByKejuruan with kejuruanId: ' . $kejuruanId);
            
            // Validasi bahwa kejuruan_id ada
            $kejuruanExists = \App\Models\Kejuruan::find($kejuruanId);
            if (!$kejuruanExists) {
                \Log::warning('Kejuruan not found with id: ' . $kejuruanId);
                return response()->json([]);
            }
            
            $programs = ProgramPelatihan::where('kejuruan_id', $kejuruanId)->get(['id', 'nama_program']);
            \Log::info('Found ' . $programs->count() . ' programs for kejuruan id: ' . $kejuruanId);
            
            return response()->json($programs);
        } catch (\Exception $e) {
            \Log::error('Error in getProgramByKejuruan: ' . $e->getMessage());
            return response()->json([], 200); // Kembalikan array kosong daripada error
        }
    }
    
    public function getPaketByProgram($programId)
    {
        try {
            \Log::info('API called for getPaketByProgram with programId: ' . $programId);
            
            // Validasi bahwa program_pelatihan_id ada
            $programExists = \App\Models\ProgramPelatihan::find($programId);
            if (!$programExists) {
                \Log::warning('ProgramPelatihan not found with id: ' . $programId);
                return response()->json([]);
            }
            
            $paket = Paket::where('program_pelatihan_id', $programId)->get(['id', 'nama_paket']);
            \Log::info('Found ' . $paket->count() . ' pakets for program id: ' . $programId);
            
            return response()->json($paket);
        } catch (\Exception $e) {
            \Log::error('Error in getPaketByProgram: ' . $e->getMessage());
            return response()->json([], 200); // Kembalikan array kosong daripada error
        }
    }
    
    public function getPerlengkapanByPaket($paketId)
    {
        try {
            \Log::info('API called for getPerlengkapanByPaket with paketId: ' . $paketId);
            
            // Validasi bahwa paket_id ada
            $paketExists = \App\Models\Paket::find($paketId);
            if (!$paketExists) {
                \Log::warning('Paket not found with id: ' . $paketId);
                return response()->json([]);
            }
            
            $perlengkapan = \App\Models\PerlengkapanPelatihan::where('paket_id', $paketId)->get(['id', 'nama_perlengkapan', 'satuan', 'jumlah']);
            \Log::info('Found ' . $perlengkapan->count() . ' perlengkapan for paket id: ' . $paketId);
            
            return response()->json($perlengkapan);
        } catch (\Exception $e) {
            \Log::error('Error in getPerlengkapanByPaket: ' . $e->getMessage());
            return response()->json([], 200); // Kembalikan array kosong daripada error
        }
    }
}