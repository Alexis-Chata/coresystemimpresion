<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Impresora extends Model
{
    use HasFactory;

    protected $table = 'impresoras';

    protected $fillable = [
        'nombre',
        'descripcion',
        'sede_id',
        'line_spacing',
        'activo',
    ];

    protected $casts = [
        'line_spacing' => 'integer',
        'activo' => 'boolean',
    ];

    public function sede()
    {
        return $this->belongsTo(FSede::class, 'sede_id');
    }
}
