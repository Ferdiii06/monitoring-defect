<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DefectImport extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'file_name',
        'file_hash',
        'source',
        'imported_by',
        'final_assy_rows',
        'pre_assy_rows',
        'created_at',
    ];

    protected $casts = [
        'final_assy_rows' => 'integer',
        'pre_assy_rows'   => 'integer',
        'created_at'      => 'datetime',
    ];

    public function defects()
    {
        return $this->hasMany(Defect::class, 'import_batch_id');
    }
}
