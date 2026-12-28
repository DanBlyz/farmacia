<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Detalle extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'detalles';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'factura_id',
        'producto_id',
        'lote_id',
        'punto_venta_id',
        'sucursal_id',
        'nombre_producto',
        'numero_lote',
        'fecha_vencimiento',
        'descripcion_adicional',
        'precio',
        'cantidad',
        'descuento',
        'total',
        'importe',
        'fecha',
        'estado',
        'deleted_at',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'fecha' => 'datetime',
        'precio' => 'decimal:2',
        'cantidad' => 'decimal:2',
        'descuento' => 'decimal:2',
        'total' => 'decimal:2',
        'importe' => 'decimal:2',
    ];

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function puntoVenta(): BelongsTo
    {
        return $this->belongsTo(PuntoVenta::class, 'punto_venta_id');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_creador_id');
    }

    /**
     * Obtiene el costo unitario de adquisición exacto del lote físico del cual salió el producto.
     * Incluye lotes/productos con soft-delete para no distorsionar utilidades históricas.
     */
    public function costoUnitarioLote(): float
    {
        $lote = $this->relationLoaded('lote')
            ? $this->getRelation('lote')
            : ($this->lote_id ? Lote::withTrashed()->find($this->lote_id) : null);

        if (! $lote && ! empty($this->numero_lote) && $this->producto_id) {
            $lote = Lote::withTrashed()
                ->where('producto_id', $this->producto_id)
                ->when($this->sucursal_id, fn ($q) => $q->where('sucursal_id', $this->sucursal_id))
                ->where('numero_lote', $this->numero_lote)
                ->first();
        }

        if ($lote && $lote->precio_compra !== null) {
            return (float) $lote->precio_compra;
        }

        $producto = $this->relationLoaded('producto')
            ? $this->getRelation('producto')
            : ($this->producto_id ? Producto::withTrashed()->find($this->producto_id) : null);

        return (float) ($producto?->precio_compra ?? 0);
    }

    /**
     * Calcula el costo total de la línea según la cantidad vendida y el costo del lote despachado.
     */
    public function costoTotalLote(): float
    {
        return round((float) $this->cantidad * $this->costoUnitarioLote(), 2);
    }
}
