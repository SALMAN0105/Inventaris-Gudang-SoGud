<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class Paket extends Model
{
    use SoftDeletes, TracksDeletedBy;

    use HasFactory;

    protected $table = 'paket';

    protected $fillable = [
        'program_pelatihan_id',
        'kode_paket',
        'nama_paket',
        'deskripsi'
    ];

    public function programPelatihan()
    {
        return $this->belongsTo(ProgramPelatihan::class);
    }
}