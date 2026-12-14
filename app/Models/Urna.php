<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HashedRouteKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Urna extends Model
{
    use Auditable, HashedRouteKey, SoftDeletes;

    protected $table = 'urnas';

    protected $fillable = [
        'codigo_sku', 'modelo', 'descripcion', 'categoria_tamano',
        'acabado_tallado', 'color', 'largo_cm', 'ancho_cm', 'alto_cm',
        'precio_venta', 'stock_salon', 'stock_taller', 'proveedor_origen',
        'reservada_en_vida', 'rut_reserva_vida', 'nombre_reserva_vida',
        'foto_s3_url', 'estado_urna', 'creado_por_id', 'precio_compra',
    ];

    protected $casts = [
        'reservada_en_vida' => 'boolean',
    ];

    public function getStockTotalAttribute(): int
    {
        return (int) $this->stock_salon + (int) $this->stock_taller;
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class, 'urna_id');
    }
}
