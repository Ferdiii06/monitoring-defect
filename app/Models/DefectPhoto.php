<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DefectPhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'defect_id',
        'path',
        'thumb_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'sort_order',
        'uploaded_by',
    ];

    protected $casts = [
        'defect_id'   => 'integer',
        'size_bytes'  => 'integer',
        'sort_order'  => 'integer',
        'uploaded_by' => 'integer',
    ];

    public function defect(): BelongsTo
    {
        return $this->belongsTo(Defect::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
