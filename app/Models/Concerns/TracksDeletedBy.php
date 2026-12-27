<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat siapa yang menghapus data (kolom deleted_by) untuk model
 * yang memakai SoftDeletes, dan mengosongkannya lagi saat dipulihkan.
 */
trait TracksDeletedBy
{
    protected static function bootTracksDeletedBy(): void
    {
        static::restoring(function ($model) {
            $model->deleted_by = null;
        });
    }

    public function delete()
    {
        $result = parent::delete();

        // Hapus permanen (forceDelete) barisnya sudah hilang, tidak dicatat.
        $forceDeleting = method_exists($this, 'isForceDeleting') && $this->isForceDeleting();

        if ($result && ! $forceDeleting && Auth::check()) {
            DB::table($this->getTable())
                ->where($this->getKeyName(), $this->getKey())
                ->update(['deleted_by' => Auth::user()->getKey()]);

            $this->deleted_by = Auth::user()->getKey();
        }

        return $result;
    }
}
