<?php

namespace App\Models;

use App\Traits\HashedRouteKey;
use Illuminate\Database\Eloquent\Model;

class Condolencia extends Model
{
    use HashedRouteKey;

    protected $table = 'condolencias';

    protected $fillable = [
        'expediente_id', 'nombre_remitente', 'relacion', 'mensaje', 'aprobado',
    ];

    protected $casts = ['aprobado' => 'boolean'];

    public function expediente()
    {
        return $this->belongsTo(Expediente::class, 'expediente_id');
    }
}
