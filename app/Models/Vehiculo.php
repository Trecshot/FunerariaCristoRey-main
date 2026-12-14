<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HashedRouteKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehiculo extends Model
{
    use Auditable, HashedRouteKey, SoftDeletes;

    protected $table = 'vehiculos';

    protected $fillable = [
        'patente', 'marca_modelo', 'tipo_vehiculo', 'anio',
        'kilometraje', 'estado_vehiculo', 'creado_por_id', 'tipo_vehiculo',
    ];

    public function expedientes()
    {
        return $this->hasMany(Expediente::class, 'vehiculo_id');
    }
}
