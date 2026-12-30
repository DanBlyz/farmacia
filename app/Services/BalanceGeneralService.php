<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Factura;
use App\Models\Movimiento;
use App\Models\Pago;
use Illuminate\Support\Collection;

class BalanceGeneralService
{
    /**
     * Tipos de movimiento en Kardex que representan compras / ingresos reales de lotes (excluyendo ANULACION_VENTA).
     *
     * @var array<int, string>
     */
    public const TIPOS_INGRESO_LOTE = [
        'INGRESO_INICIAL',
        'INGRESO_COMPRA',
        'COMPRA',
        'AJUSTE_POSITIVO',
    ];

    /**
     * Construye el Balance General consolidado (Ingresos, Gastos por Lotes, Egresos de Caja y Resultado Neto).
     *
     * @return array{
     *     gastos_lotes: array<int, array<string, mixed>>,
     *     cajas: array<int, array<string, mixed>>,
     *     ventas: array<int, array<string, mixed>>,
     *     resumen: array<string, float|int>
     * }
     */
    public function obtenerBalance(
        string $fechaInicio,
        string $fechaFin,
        ?int $sucursalEfectivaId = null,
        string $tipoDocumento = '',
        string $search = ''
    ): array {
        $inicio = $fechaInicio.' 00:00:00';
        $fin = $fechaFin.' 23:59:59';
        $termino = trim($search);

        // 1. EGRESOS A: Gastos por Ingresos / Compras de Lotes (desde Kardex movimientos, excluyendo devoluciones por anulación)
        $movimientosLotes = Movimiento::query()
            ->with([
                'producto' => fn ($q) => $q->withTrashed(),
                'lote' => fn ($q) => $q->withTrashed(),
                'sucursal',
                'usuarioCreador',
            ])
            ->where('ingreso', '>', 0)
            ->where(function ($q) {
                $q->whereIn('tipo_movimiento', self::TIPOS_INGRESO_LOTE)
                    ->orWhere(function ($sub) {
                        $sub->whereNull('tipo_movimiento')
                            ->where('salida', '<=', 0);
                    });
            })
            ->where('estado', '!=', 'ANULADO')
            ->whereBetween('fecha', [$inicio, $fin])
            ->when($sucursalEfectivaId !== null, fn ($q) => $q->where('sucursal_id', $sucursalEfectivaId))
            ->when($termino !== '', function ($q) use ($termino) {
                $q->where(function ($sub) use ($termino) {
                    $sub->where('numero_lote', 'like', "%{$termino}%")
                        ->orWhere('descripcion', 'like', "%{$termino}%")
                        ->orWhereHas('producto', function ($pq) use ($termino) {
                            $pq->withTrashed()
                                ->where('nombre', 'like', "%{$termino}%")
                                ->orWhere('codigo', 'like', "%{$termino}%");
                        });
                });
            })
            ->orderByDesc('fecha')
            ->get();

        $gastosLotes = [];
        $totalGastosLotes = 0.0;
        $totalUnidadesLotes = 0.0;

        foreach ($movimientosLotes as $mov) {
            $cantidad = (float) $mov->ingreso;
            $costoUnitario = $this->resolverCostoMovimiento($mov);
            $montoGasto = round($cantidad * $costoUnitario, 2);

            $totalGastosLotes += $montoGasto;
            $totalUnidadesLotes += $cantidad;

            $gastosLotes[] = [
                'movimiento' => $mov,
                'fecha' => $mov->fecha,
                'producto' => $mov->producto?->nombre ?? 'Medicamento',
                'codigo_producto' => $mov->producto?->codigo ?? '--',
                'numero_lote' => $mov->numero_lote ?: ($mov->lote?->numero_lote ?? 'S/L'),
                'sucursal' => $mov->sucursal?->nombre ?? '--',
                'usuario' => $mov->usuarioCreador?->name ?? 'Sistema',
                'tipo_movimiento' => $mov->tipo_movimiento ?? 'INGRESO_INICIAL',
                'descripcion' => $mov->descripcion ?? 'Ingreso de lote',
                'cantidad' => $cantidad,
                'costo_unitario' => $costoUnitario,
                'total_gasto' => $montoGasto,
            ];
        }

        // 2. INGRESOS A: Ventas Válidas (Facturas SIAT Validadas + Recibos Activos) con Ganancia Real por Lote
        $facturas = Factura::query()
            ->with([
                'usuarioCreador',
                'caja',
                'sucursal',
                'pagos',
                'detalles.lote' => fn ($q) => $q->withTrashed(),
                'detalles.producto' => fn ($q) => $q->withTrashed(),
            ])
            ->utilidadesValidas()
            ->filtroTipoComprobante($tipoDocumento)
            ->whereBetween('fecha', [$inicio, $fin])
            ->when($sucursalEfectivaId !== null, fn ($q) => $q->where('sucursal_id', $sucursalEfectivaId))
            ->when($termino !== '', function ($q) use ($termino) {
                $q->where(function ($sub) use ($termino) {
                    $sub->where('numero_factura', 'like', "%{$termino}%")
                        ->orWhere('numero_recibo', 'like', "%{$termino}%")
                        ->orWhere('razon_social', 'like', "%{$termino}%")
                        ->orWhere('nit', 'like', "%{$termino}%");
                });
            })
            ->orderByDesc('fecha')
            ->get();

        $ventas = [];
        $totalIngresosVentas = 0.0;
        $totalCostoLotesVendidos = 0.0;
        $totalEfectivo = 0.0;
        $totalQr = 0.0;
        $totalTransferencia = 0.0;
        $cantidadFacturasSiat = 0;
        $cantidadRecibos = 0;

        foreach ($facturas as $factura) {
            if ($factura->esRecibo()) {
                $cantidadRecibos++;
            } else {
                $cantidadFacturasSiat++;
            }

            $montoVenta = round((float) $factura->total, 2);
            $costoVenta = 0.0;
            foreach ($factura->detalles as $det) {
                $costoVenta += $det->costoTotalLote();
            }
            $costoVenta = round($costoVenta, 2);
            $gananciaVenta = round($montoVenta - $costoVenta, 2);

            $pagosActivos = $factura->pagos->filter(fn ($p) => $p->estado !== 'ANULADO');
            $efectivo = (float) $pagosActivos->where('tipo_pago', 'EFECTIVO')->sum(fn ($p) => max(0, (float) $p->monto - (float) ($p->cambio ?? 0)));
            $qr = (float) $pagosActivos->where('tipo_pago', 'QR')->sum('monto');
            $transf = (float) $pagosActivos->where('tipo_pago', 'TRANSFERENCIA')->sum('monto');

            $totalIngresosVentas += $montoVenta;
            $totalCostoLotesVendidos += $costoVenta;
            $totalEfectivo += $efectivo;
            $totalQr += $qr;
            $totalTransferencia += $transf;

            $ventas[] = [
                'factura' => $factura,
                'monto_venta' => $montoVenta,
                'costo_lote' => $costoVenta,
                'ganancia' => $gananciaVenta,
                'margen' => $montoVenta > 0 ? round(($gananciaVenta / $montoVenta) * 100, 2) : 0.0,
                'efectivo' => round($efectivo, 2),
                'qr' => round($qr, 2),
                'transferencia' => round($transf, 2),
            ];
        }

        // 3. CAJAS DEL PERIODO: Otros Ingresos (otro_ingreso) y Egresos / Salidas (total_salida)
        $cajasModels = Caja::query()
            ->with(['usuario', 'sucursal', 'puntoVenta', 'pagos.factura'])
            ->when($sucursalEfectivaId !== null, fn ($q) => $q->where('sucursal_id', $sucursalEfectivaId))
            ->where(function ($q) use ($inicio, $fin) {
                $q->whereBetween('fecha_apertura', [$inicio, $fin])
                    ->orWhere(function ($sub) use ($inicio, $fin) {
                        $sub->whereNotNull('fecha_cierre')
                            ->whereBetween('fecha_cierre', [$inicio, $fin]);
                    });
            })
            ->when($termino !== '', function ($q) use ($termino) {
                $q->where(function ($sub) use ($termino) {
                    $sub->where('descripcion', 'like', "%{$termino}%")
                        ->orWhere('descripcion_cierre', 'like', "%{$termino}%")
                        ->orWhereHas('usuario', fn ($u) => $u->where('name', 'like', "%{$termino}%"));
                });
            })
            ->orderByDesc('fecha_apertura')
            ->get();

        $cajas = [];
        $totalOtrosIngresosCaja = 0.0;
        $totalEgresosCaja = 0.0;
        $totalAperturasCaja = 0.0;
        $cajasConEgresos = 0;

        foreach ($cajasModels as $caja) {
            $otroIngreso = round((float) ($caja->otro_ingreso ?? 0), 2);
            $egresoCaja = round((float) ($caja->total_salida ?? 0), 2);
            $montoApertura = round((float) ($caja->monto_apertura ?? 0), 2);

            /** @var Collection<int, Pago> $pagosValidos */
            $pagosValidos = $caja->pagos->filter(fn ($p) => ($p->estado !== 'ANULADO') && (! $p->factura || $p->factura->estado !== 'ANULADA'));
            $efCaja = (float) $pagosValidos->where('tipo_pago', 'EFECTIVO')->sum(fn ($p) => max(0, (float) $p->monto - (float) ($p->cambio ?? 0)));
            $qrCaja = (float) $pagosValidos->where('tipo_pago', 'QR')->sum('monto');
            $trCaja = (float) $pagosValidos->where('tipo_pago', 'TRANSFERENCIA')->sum('monto');

            $totalOtrosIngresosCaja += $otroIngreso;
            $totalEgresosCaja += $egresoCaja;
            $totalAperturasCaja += $montoApertura;
            if ($egresoCaja > 0) {
                $cajasConEgresos++;
            }

            $cajas[] = [
                'caja' => $caja,
                'monto_apertura' => $montoApertura,
                'efectivo' => round($efCaja, 2),
                'qr' => round($qrCaja, 2),
                'transferencia' => round($trCaja, 2),
                'total_ventas' => round($efCaja + $qrCaja + $trCaja, 2),
                'otro_ingreso' => $otroIngreso,
                'total_salida' => $egresoCaja,
            ];
        }

        // 4. CONSOLIDACIÓN FINAL
        $totalIngresosVentas = round($totalIngresosVentas, 2);
        $totalCostoLotesVendidos = round($totalCostoLotesVendidos, 2);
        $gananciaBrutaVentas = round($totalIngresosVentas - $totalCostoLotesVendidos, 2);
        $totalOtrosIngresosCaja = round($totalOtrosIngresosCaja, 2);
        $totalIngresos = round($totalIngresosVentas + $totalOtrosIngresosCaja, 2);

        $totalGastosLotes = round($totalGastosLotes, 2);
        $totalEgresosCaja = round($totalEgresosCaja, 2);
        $totalEgresos = round($totalGastosLotes + $totalEgresosCaja, 2);

        // Resultado de Flujo (Ingresos Totales - Egresos Totales del periodo)
        $utilidadNetaFlujo = round($totalIngresos - $totalEgresos, 2);

        // Resultado Operativo Real (Ganancia real sobre ventas + otros ingresos caja - egresos de caja)
        $utilidadOperativaReal = round($gananciaBrutaVentas + $totalOtrosIngresosCaja - $totalEgresosCaja, 2);

        return [
            'gastos_lotes' => $gastosLotes,
            'cajas' => $cajas,
            'ventas' => $ventas,
            'resumen' => [
                'total_ingresos_ventas' => $totalIngresosVentas,
                'total_costo_lotes_vendidos' => $totalCostoLotesVendidos,
                'ganancia_bruta_ventas' => $gananciaBrutaVentas,
                'margen_bruto_ventas' => $totalIngresosVentas > 0 ? round(($gananciaBrutaVentas / $totalIngresosVentas) * 100, 2) : 0.0,
                'total_otros_ingresos_caja' => $totalOtrosIngresosCaja,
                'total_ingresos' => $totalIngresos,
                'total_gastos_lotes' => $totalGastosLotes,
                'total_unidades_lotes' => round($totalUnidadesLotes, 2),
                'total_egresos_caja' => $totalEgresosCaja,
                'total_egresos' => $totalEgresos,
                'utilidad_neta_flujo' => $utilidadNetaFlujo,
                'utilidad_operativa_real' => $utilidadOperativaReal,
                'total_efectivo' => round($totalEfectivo, 2),
                'total_qr' => round($totalQr, 2),
                'total_transferencia' => round($totalTransferencia, 2),
                'total_aperturas_caja' => round($totalAperturasCaja, 2),
                'cantidad_lotes_ingresados' => count($gastosLotes),
                'cantidad_ventas' => count($ventas),
                'cantidad_facturas_siat' => $cantidadFacturasSiat,
                'cantidad_recibos' => $cantidadRecibos,
                'cantidad_cajas' => count($cajas),
                'cajas_con_egresos' => $cajasConEgresos,
            ],
        ];
    }

    private function resolverCostoMovimiento(Movimiento $mov): float
    {
        if ($mov->precio_compra !== null && (float) $mov->precio_compra > 0) {
            return (float) $mov->precio_compra;
        }

        if ($mov->lote && $mov->lote->precio_compra !== null) {
            return (float) $mov->lote->precio_compra;
        }

        if ($mov->precio_compra !== null) {
            return (float) $mov->precio_compra;
        }

        return (float) ($mov->producto?->precio_compra ?? 0);
    }
}
