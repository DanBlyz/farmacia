<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Factura extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'facturas';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'cufd_id',
        'sucursal_id',
        'caja_id',
        'motivo_anulacion_id',
        'cliente_id',
        'punto_venta_id',
        'evento_significativo_id',
        'paquete_id',
        'fecha',
        'nit',
        'razon_social',
        'numero_factura',
        'numero_recibo',
        'numero_cafc',
        'facturado',
        'codigo_metodo_pago',
        'total',
        'monto_total_subjeto_iva',
        'descuento_adicional',
        'cuf',
        'productos_xml',
        'codigo_descripcion',
        'codigo_recepcion',
        'codigo_transaccion',
        'descripcion',
        'estado_pago',
        'tipo_factura',
        'uso_cafc',
        'monto_gift_card',
        'estado',
        'fecha_anulacion',
        'motivo_anulacion_descripcion',
        'deleted_at',
    ];

    protected $casts = [
        'fecha' => 'datetime',
        'fecha_anulacion' => 'datetime',
        'total' => 'decimal:2',
        'monto_total_subjeto_iva' => 'decimal:2',
        'descuento_adicional' => 'decimal:2',
        'monto_gift_card' => 'decimal:2',
    ];

    public function usuarioCreador()
    {
        return $this->belongsTo(User::class, 'usuario_creador_id');
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function caja()
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function puntoVenta()
    {
        return $this->belongsTo(PuntoVenta::class, 'punto_venta_id');
    }

    public function cufd()
    {
        return $this->belongsTo(Cufd::class, 'cufd_id');
    }

    public function motivoAnulacion()
    {
        return $this->belongsTo(MotivoAnulacion::class, 'motivo_anulacion_id');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function detalles()
    {
        return $this->hasMany(Detalle::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'factura_id');
    }

    public function vendedor()
    {
        return $this->belongsTo(User::class, 'usuario_creador_id');
    }

    public function paquete()
    {
        return $this->belongsTo(PaqueteFactura::class, 'paquete_id');
    }

    public function eventoSignificativo()
    {
        return $this->belongsTo(EventoSignificativo::class, 'evento_significativo_id');
    }

    /**
     * Determina si el comprobante corresponde a un Recibo interno (sin facturación SIAT).
     */
    public function esRecibo(): bool
    {
        return $this->facturado === 'NO'
            || (! empty($this->numero_recibo) && empty($this->numero_factura));
    }

    /**
     * Obtiene el número correlativo visible del comprobante según sea recibo o factura.
     */
    public function numeroComprobante(): string
    {
        return $this->esRecibo()
            ? (string) ($this->numero_recibo ?? $this->id)
            : (string) ($this->numero_factura ?? $this->id);
    }

    /**
     * Scope de ventas válidas para cálculo de utilidades:
     * incluye Facturas SIAT en estado VALIDADA y Recibos internos no anulados.
     */
    public function scopeUtilidadesValidas(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(function (Builder $fac) {
                $fac->where('estado', 'VALIDADA')
                    ->where(function (Builder $noRec) {
                        $noRec->whereNull('facturado')
                            ->orWhere('facturado', '!=', 'NO');
                    });
            })->orWhere(function (Builder $rec) {
                $rec->where(function (Builder $esRec) {
                    $esRec->where('facturado', 'NO')
                        ->orWhere(function (Builder $nr) {
                            $nr->whereNotNull('numero_recibo')
                                ->whereNull('numero_factura');
                        });
                })->where('estado', '!=', 'ANULADA');
            });
        });
    }

    /**
     * Filtra comprobantes por tipo ('FACTURA', 'RECIBO' o vacío para ambos).
     */
    public function scopeFiltroTipoComprobante(Builder $query, ?string $tipo): Builder
    {
        if ($tipo === 'RECIBO') {
            return $query->where(function (Builder $q) {
                $q->where('facturado', 'NO')
                    ->orWhere(function (Builder $nr) {
                        $nr->whereNotNull('numero_recibo')
                            ->whereNull('numero_factura');
                    });
            });
        }

        if ($tipo === 'FACTURA') {
            return $query->where(function (Builder $q) {
                $q->whereNull('facturado')
                    ->orWhere('facturado', '!=', 'NO');
            })->whereNotNull('numero_factura');
        }

        return $query;
    }
}
