<?php

namespace App\Livewire\Ventas;

use App\Models\Caja;
use App\Models\Factura;
use App\Models\Lote;
use App\Models\MotivoAnulacion;
use App\Models\Movimiento;
use App\Models\Sucursal;
use App\Services\SiatFacturacionService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class HistorialVentas extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public int $perPage = 15;

    public ?int $filtroSucursalId = null;

    public string $filtroEstado = '';

    public string $filtroTipoDocumento = ''; // '', 'FACTURA', 'RECIBO'

    public ?string $fechaInicio = null;

    public ?string $fechaFin = null;

    // Modal de Detalle de Factura
    public bool $showDetalleModal = false;

    public ?int $facturaDetalleId = null;

    // Modal de Reimpresión de Ticket
    public bool $showImpresionModal = false;

    public ?int $facturaImpresionId = null;

    // Modal de Anulación
    public bool $showAnulacionModal = false;

    public ?int $facturaAnularId = null;

    public bool $facturaAnularEsRecibo = false;

    public int $motivoAnulacionId = 1; // 1 = Factura mal emitida, 2 = Datos incorrectos, 3 = Factura devuelta

    public string $motivoAnulacionTexto = '';

    public function mount(): void
    {
        $user = Auth::user();
        if ($user && ! $user->puedeFiltrarSucursales()) {
            $this->filtroSucursalId = $user->sucursalAsignadaId();
        }
    }

    private function autorizarSucursalFactura(Factura $factura): void
    {
        $user = Auth::user();
        if ($user && ! $user->puedeFiltrarSucursales()) {
            abort_if(
                (int) $factura->sucursal_id !== $user->sucursalAsignadaId(),
                403,
                'No tiene autorización para gestionar facturas de otra sucursal.'
            );
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroSucursalId(): void
    {
        $user = Auth::user();
        if ($user && ! $user->puedeFiltrarSucursales()) {
            $this->filtroSucursalId = $user->sucursalAsignadaId();
        }

        $this->resetPage();
    }

    public function updatedFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroTipoDocumento(): void
    {
        $this->resetPage();
    }

    public function updatedFechaInicio(): void
    {
        $this->resetPage();
    }

    public function updatedFechaFin(): void
    {
        $this->resetPage();
    }

    public function verDetalle(int $id): void
    {
        abort_if(! Auth::user()?->tienePermiso('ventas.facturas.ver'), 403, 'No tiene permiso para ver detalles de facturas.');
        $factura = Factura::findOrFail($id);
        $this->autorizarSucursalFactura($factura);
        $this->facturaDetalleId = $id;
        $this->showDetalleModal = true;
    }

    public function reimprimirFactura(int $id): void
    {
        $factura = Factura::findOrFail($id);
        $this->autorizarSucursalFactura($factura);

        if ($factura->esRecibo()) {
            abort_if(
                ! Auth::user()?->tienePermiso('ventas.facturas.imprimir') && ! Auth::user()?->tienePermiso('ventas.recibos.ver'),
                403,
                'No tiene permiso para imprimir recibos.'
            );
            $urlImpresion = route('ventas.recibo.imprimir', $id);
        } else {
            abort_if(! Auth::user()?->tienePermiso('ventas.facturas.imprimir'), 403, 'No tiene permiso para imprimir facturas.');
            $urlImpresion = route('ventas.factura.imprimir', $id);
        }

        $this->facturaImpresionId = $id;
        $this->showImpresionModal = true;
        $this->dispatch('abrir-ticket-flotante', url: $urlImpresion);
    }

    public function abrirModalAnulacion(int $id): void
    {
        $factura = Factura::findOrFail($id);
        $this->autorizarSucursalFactura($factura);

        if ($factura->esRecibo()) {
            abort_if(
                ! Auth::user()?->tienePermiso('ventas.recibos.anular') && ! Auth::user()?->tienePermiso('ventas.facturas.anular'),
                403,
                'No tiene permiso para anular recibos.'
            );
        } else {
            abort_if(! Auth::user()?->tienePermiso('ventas.facturas.anular'), 403, 'No tiene permiso para anular facturas.');
        }

        if ($factura->estado === 'ANULADA') {
            $tipo = $factura->esRecibo() ? 'Recibo' : 'Factura';
            $this->dispatch('swal-alert', icon: 'info', title: "{$tipo} Ya Anulado(a)", message: 'Este comprobante ya se encuentra en estado anulado.');

            return;
        }

        $this->facturaAnularId = $id;
        $this->facturaAnularEsRecibo = $factura->esRecibo();
        $this->motivoAnulacionId = 1;
        $this->motivoAnulacionTexto = $factura->esRecibo()
            ? 'Anulación de recibo solicitada por el cajero / devolución'
            : 'Anulación solicitada por el cajero / devolución';
        $this->showAnulacionModal = true;
    }

    public function confirmarAnulacion(SiatFacturacionService $siatService): void
    {
        $this->validate([
            'facturaAnularId' => 'required|exists:facturas,id',
            'motivoAnulacionTexto' => 'required|string|min:4|max:255',
        ]);

        $factura = Factura::with(['detalles', 'caja', 'pagos'])->findOrFail($this->facturaAnularId);
        $this->autorizarSucursalFactura($factura);
        $esRecibo = $factura->esRecibo();

        if ($esRecibo) {
            abort_if(
                ! Auth::user()?->tienePermiso('ventas.recibos.anular') && ! Auth::user()?->tienePermiso('ventas.facturas.anular'),
                403,
                'No tiene permiso para anular recibos.'
            );
        } else {
            abort_if(! Auth::user()?->tienePermiso('ventas.facturas.anular'), 403, 'No tiene permiso para anular facturas.');
            $this->validate([
                'motivoAnulacionId' => 'required|integer',
            ]);
        }

        if ($factura->estado === 'ANULADA') {
            $this->showAnulacionModal = false;
            $this->dispatch('swal-alert', icon: 'info', title: 'Comprobante Ya Anulado', message: 'Este comprobante ya fue anulado previamente.');

            return;
        }

        $resSiat = null;

        // 1. Invocar anulación ante el WebService del SIAT únicamente si es Factura fiscal (NO para recibos)
        if (! $esRecibo) {
            $resSiat = $siatService->anularFacturaSiat($factura, $this->motivoAnulacionId);
            if (! $resSiat['success']) {
                $this->dispatch('swal-alert', icon: 'error', title: 'Rechazo SIAT', message: $resSiat['mensaje']);

                return;
            }
        }

        // 2. Transacción de Base de Datos: Regularización de Stock, Kardex y Caja
        DB::beginTransaction();
        try {
            $fechaAnulacion = now();
            $etiquetaDoc = $esRecibo ? 'Recibo' : 'Factura';
            $numeroDoc = $factura->numeroComprobante();

            // Actualizar comprobante
            $factura->estado = 'ANULADA';
            $factura->codigo_descripcion = $esRecibo ? 'RECIBO_ANULADO' : ($resSiat['codigo_transaccion'] ?? 'ANULADA');
            $factura->fecha_anulacion = $fechaAnulacion;
            $factura->motivo_anulacion_id = $esRecibo ? null : $this->motivoAnulacionId;
            $factura->motivo_anulacion_descripcion = trim($this->motivoAnulacionTexto);
            $factura->usuario_modificador_id = Auth::id();
            $factura->save();

            // Devolución inmediata a inventario de cada lote intervenido
            foreach ($factura->detalles as $det) {
                if ($det->lote_id) {
                    $lote = Lote::where('id', $det->lote_id)->lockForUpdate()->first();
                    if ($lote) {
                        $cantDevuelta = (float) $det->cantidad;
                        $nuevoStock = (float) $lote->stock_actual + $cantDevuelta;
                        $lote->stock_actual = $nuevoStock;
                        if ($lote->estado === 'AGOTADO' && $nuevoStock > 0) {
                            $lote->estado = 'ACTIVO';
                        }
                        $lote->usuario_modificador_id = Auth::id();
                        $lote->save();

                        // Asentar movimiento de regularización en Kardex
                        Movimiento::create([
                            'producto_id' => $det->producto_id,
                            'sucursal_id' => $factura->sucursal_id,
                            'lote_id' => $lote->id,
                            'tipo_movimiento' => 'ANULACION_VENTA',
                            'ingreso' => $cantDevuelta,
                            'salida' => 0,
                            'saldo_stock' => $nuevoStock,
                            'numero_lote' => $lote->numero_lote,
                            'fecha_caducidad' => $lote->fecha_vencimiento,
                            'fecha' => $fechaAnulacion,
                            'descripcion' => "Devolución a inventario por anulación de {$etiquetaDoc} N° {$numeroDoc} [Motivo: {$this->motivoAnulacionTexto}]",
                            'precio_compra' => (float) $lote->precio_compra,
                            'precio_venta' => (float) $det->precio,
                            'estado' => 'ACTIVO',
                            'usuario_creador_id' => Auth::id(),
                        ]);
                    }
                }
            }

            // Ajustar la caja asociada si sigue abierta
            if ($factura->caja_id) {
                $caja = Caja::find($factura->caja_id);
                if ($caja && in_array($caja->estado, ['ABIERTA', 'Abierta'])) {
                    $totalFactura = (float) $factura->total;
                    $caja->total_venta = max(0, (float) $caja->total_venta - $totalFactura);

                    foreach ($factura->pagos as $p) {
                        $montoPagoNeto = (float) $p->monto - (float) ($p->cambio ?? 0);
                        if ($p->tipo_pago === 'EFECTIVO') {
                            $caja->venta_contado = max(0, (float) $caja->venta_contado - $montoPagoNeto);
                        } elseif ($p->tipo_pago === 'QR') {
                            $caja->total_qr = max(0, (float) $caja->total_qr - $montoPagoNeto);
                        } elseif ($p->tipo_pago === 'TRANSFERENCIA') {
                            $caja->total_transferencia = max(0, (float) $caja->total_transferencia - $montoPagoNeto);
                        }
                    }
                    $caja->saldo = (float) $caja->monto_apertura + (float) $caja->venta_contado + (float) $caja->otro_ingreso - (float) $caja->total_salida;
                    $caja->save();
                }
            }

            DB::commit();

            $this->showAnulacionModal = false;
            $this->facturaAnularEsRecibo = false;
            $msg = "{$etiquetaDoc} N° {$numeroDoc} anulado(a) exitosamente. Stock devuelto a los lotes físicos.";
            session()->flash('message', $msg);
            $this->dispatch('swal-alert', icon: 'success', title: "{$etiquetaDoc} Anulado(a)", message: $msg);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al anular comprobante: '.$e->getMessage());
            $this->dispatch('swal-alert', icon: 'error', title: 'Error en Anulación', message: $e->getMessage());
        }
    }

    /**
     * Solicita confirmación para revertir la anulación de una factura.
     */
    public function confirmarReversion(int $facturaId): void
    {
        abort_if(! Auth::user()?->tienePermiso('ventas.facturas.anular') && ! Auth::user()?->tienePermiso('ventas.facturas.revertir_anulacion'), 403, 'No tiene permiso para revertir anulaciones de facturas.');

        $factura = Factura::findOrFail($facturaId);
        $this->autorizarSucursalFactura($factura);

        if ($factura->esRecibo()) {
            $this->dispatch('swal-alert', icon: 'warning', title: 'Operación No Aplicable', message: 'La reversión de anulación ante el SIAT aplica únicamente a facturas fiscales, no a recibos internos.');

            return;
        }

        $this->dispatch('swal:confirm', [
            'title' => '¿Revertir Anulación?',
            'text' => "Se enviará la reversión de anulación de la Factura N° {$factura->numero_factura} ante el SIAT y se restaurará el estado de la venta. ¿Desea continuar?",
            'icon' => 'warning',
            'confirmButtonText' => 'Sí, Revertir Anulación',
            'cancelButtonText' => 'Cancelar',
            'method' => 'revertirAnulacion',
            'params' => [$facturaId],
            'componentId' => $this->getId(),
        ]);
    }

    /**
     * Procesa la reversión de la anulación ante el SIAT y restaura el stock y estado de la factura.
     */
    public function revertirAnulacion(int $facturaId, SiatFacturacionService $siatService): void
    {
        abort_if(! Auth::user()?->tienePermiso('ventas.facturas.anular') && ! Auth::user()?->tienePermiso('ventas.facturas.revertir_anulacion'), 403, 'No tiene permiso para revertir anulaciones de facturas.');

        $factura = Factura::with(['detalles.lote', 'caja', 'pagos'])->findOrFail($facturaId);
        $this->autorizarSucursalFactura($factura);

        if ($factura->esRecibo()) {
            $this->dispatch('swal-alert', icon: 'warning', title: 'Operación No Aplicable', message: 'La reversión de anulación ante el SIAT aplica únicamente a facturas fiscales, no a recibos internos.');

            return;
        }

        if ($factura->estado !== 'ANULADA') {
            $this->dispatch('swal-alert', icon: 'warning', title: 'Operación Inválida', message: 'Solo se puede revertir la anulación de facturas en estado ANULADA.');

            return;
        }

        // 1. Invocar reversión de anulación ante el WebService del SIAT
        $resSiat = $siatService->revertirAnulacionFacturaSiat($factura);
        if (! $resSiat['success']) {
            $this->dispatch('swal-alert', icon: 'error', title: 'Rechazo SIAT', message: $resSiat['mensaje']);

            return;
        }

        // 2. Transacción de Base de Datos: Descontar stock nuevamente y asentar Kardex
        DB::beginTransaction();
        try {
            $fechaReversion = now();

            // Verificar si hay stock disponible en los lotes antes de descontar
            foreach ($factura->detalles as $det) {
                if ($det->lote_id) {
                    $lote = Lote::where('id', $det->lote_id)->lockForUpdate()->first();
                    if (! $lote || (float) $lote->stock_actual < (float) $det->cantidad) {
                        DB::rollBack();
                        $this->dispatch('swal-alert', icon: 'error', title: 'Stock Insuficiente', message: "No se puede revertir la anulación: el lote {$det->numero_lote} no cuenta con stock suficiente ({$det->cantidad} requeridas).");

                        return;
                    }
                }
            }

            // Descontar stock y registrar salida en Kardex
            foreach ($factura->detalles as $det) {
                if ($det->lote_id) {
                    $lote = Lote::where('id', $det->lote_id)->lockForUpdate()->first();
                    if ($lote) {
                        $cantADescontar = (float) $det->cantidad;
                        $nuevoStock = max(0, (float) $lote->stock_actual - $cantADescontar);
                        $lote->stock_actual = $nuevoStock;
                        if ($nuevoStock == 0) {
                            $lote->estado = 'AGOTADO';
                        }
                        $lote->usuario_modificador_id = Auth::id();
                        $lote->save();

                        // Asentar movimiento de salida en Kardex
                        Movimiento::create([
                            'producto_id' => $det->producto_id,
                            'sucursal_id' => $factura->sucursal_id,
                            'lote_id' => $lote->id,
                            'tipo_movimiento' => 'VENTA',
                            'ingreso' => 0,
                            'salida' => $cantADescontar,
                            'saldo_stock' => $nuevoStock,
                            'numero_lote' => $lote->numero_lote,
                            'fecha_caducidad' => $lote->fecha_vencimiento,
                            'fecha' => $fechaReversion,
                            'descripcion' => "Salida por reversión de anulación de Factura N° {$factura->numero_factura}",
                            'precio_compra' => (float) $lote->precio_compra,
                            'precio_venta' => (float) $det->precio,
                            'estado' => 'ACTIVO',
                            'usuario_creador_id' => Auth::id(),
                        ]);
                    }
                }
            }

            // Actualizar factura
            $factura->estado = 'VALIDADA';
            $factura->codigo_descripcion = $resSiat['codigo_transaccion'] ?? 'VALIDADA';
            $factura->fecha_anulacion = null;
            $factura->motivo_anulacion_id = null;
            $factura->motivo_anulacion_descripcion = null;
            $factura->usuario_modificador_id = Auth::id();
            $factura->save();

            // Ajustar la caja asociada si sigue abierta
            if ($factura->caja_id) {
                $caja = Caja::find($factura->caja_id);
                if ($caja && in_array($caja->estado, ['ABIERTA', 'Abierta'])) {
                    $totalFactura = (float) $factura->total;
                    $caja->total_venta = (float) $caja->total_venta + $totalFactura;

                    foreach ($factura->pagos as $p) {
                        $montoPagoNeto = (float) $p->monto - (float) ($p->cambio ?? 0);
                        if ($p->tipo_pago === 'EFECTIVO') {
                            $caja->venta_contado = (float) $caja->venta_contado + $montoPagoNeto;
                        } elseif ($p->tipo_pago === 'QR') {
                            $caja->total_qr = (float) $caja->total_qr + $montoPagoNeto;
                        } elseif ($p->tipo_pago === 'TRANSFERENCIA') {
                            $caja->total_transferencia = (float) $caja->total_transferencia + $montoPagoNeto;
                        }
                    }
                    $caja->saldo = (float) $caja->monto_apertura + (float) $caja->venta_contado + (float) $caja->otro_ingreso - (float) $caja->total_salida;
                    $caja->save();
                }
            }

            DB::commit();

            $msg = "Anulación revertida exitosamente. Factura N° {$factura->numero_factura} vuelve a estar VALIDADA en el SIAT.";
            session()->flash('message', $msg);
            $this->dispatch('swal-alert', icon: 'success', title: '¡Anulación Revertida!', message: $msg);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al revertir anulación de factura: '.$e->getMessage());
            $this->dispatch('swal-alert', icon: 'error', title: 'Error en Reversión', message: $e->getMessage());
        }
    }

    /**
     * Reintenta el envío de una factura en contingencia / pendiente de envío ante el SIAT.
     */
    public function reintentarEnvioSiat(int $id, SiatFacturacionService $siatService): void
    {
        abort_if(! Auth::user()?->tienePermiso('ventas.facturas.ver'), 403, 'No tiene permiso para gestionar facturas.');

        $factura = Factura::with(['detalles', 'cufd', 'sucursal', 'puntoVenta'])->findOrFail($id);
        $this->autorizarSucursalFactura($factura);

        if ($factura->esRecibo()) {
            $this->dispatch('swal-alert', icon: 'info', title: 'Recibo Interno', message: 'Los recibos internos no se envían al Servicio de Impuestos Nacionales (SIAT).');

            return;
        }

        if ($factura->estado === 'VALIDADA') {
            $this->dispatch('swal-alert', icon: 'info', title: 'Factura Validada', message: 'Esta factura ya fue validada por el SIAT.');

            return;
        }

        // Si la diferencia con la fecha original supera 4 minutos, actualizamos fecha y CUF para permitir recepción en línea
        $diferenciaSegundos = abs(now()->diffInSeconds($factura->fecha));
        if ($diferenciaSegundos > 240) {
            $fechaActual = now();
            $factura->fecha = $fechaActual;
            $fechaCadena = $fechaActual->format('YmdHis').'000';
            $factura->cuf = $siatService->calcularCuf(
                config('siat.nit'),
                $fechaCadena,
                (int) $factura->sucursal->codigo_sucursal,
                (int) config('siat.codigo_modalidad'),
                1,
                1,
                1,
                (int) $factura->numero_factura,
                (int) $factura->puntoVenta->codigo,
                $factura->cufd->codigo_control
            );
        }

        $xml = $siatService->generarXmlFactura($factura, $factura->detalles, $factura->cufd, $factura->sucursal, $factura->puntoVenta);
        $res = $siatService->enviarFacturaSiat($factura, $xml);

        if ($res['success']) {
            $factura->productos_xml = $xml;
            $factura->estado = 'VALIDADA';
            $factura->codigo_recepcion = $res['codigo_recepcion'];
            $factura->codigo_descripcion = 'VALIDADA';
            $factura->save();

            $this->dispatch('swal-alert', icon: 'success', title: 'Envío Exitoso', message: "Factura N° {$factura->numero_factura} validada correctamente ante el SIAT.");
        } else {
            $factura->codigo_descripcion = mb_substr($res['codigo_descripcion'] ?? ($res['mensaje'] ?? 'OBSERVADA'), 0, 255);
            $factura->descripcion = $res['mensaje'] ?? null;
            $factura->save();

            $this->dispatch('swal-alert', icon: 'error', title: 'Rechazo SIAT', message: $res['mensaje'] ?? 'No se pudo validar la factura.');
        }
    }

    public function render(): View
    {
        $user = Auth::user();
        $puedeFiltrarSucursales = (bool) $user?->puedeFiltrarSucursales();
        $sucursalAsignada = $user?->sucursalAsignada();
        $sucursalEfectivaId = $user ? $user->resolverSucursalFiltro($this->filtroSucursalId) : $this->filtroSucursalId;

        if ($user && ! $puedeFiltrarSucursales) {
            $this->filtroSucursalId = $user->sucursalAsignadaId();
        }

        $query = Factura::with(['cliente', 'sucursal', 'puntoVenta', 'usuarioCreador'])
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('numero_factura', 'like', "%{$this->search}%")
                        ->orWhere('numero_recibo', 'like', "%{$this->search}%")
                        ->orWhere('nit', 'like', "%{$this->search}%")
                        ->orWhere('razon_social', 'like', "%{$this->search}%")
                        ->orWhere('cuf', 'like', "%{$this->search}%");
                });
            })
            ->when($sucursalEfectivaId !== null, fn ($q) => $q->where('sucursal_id', $sucursalEfectivaId))
            ->when($this->filtroTipoDocumento === 'FACTURA', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('facturado', '!=', 'NO')->orWhereNull('facturado');
                })->whereNotNull('numero_factura');
            })
            ->when($this->filtroTipoDocumento === 'RECIBO', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('facturado', 'NO')->orWhereNotNull('numero_recibo');
                });
            })
            ->when($this->filtroEstado, fn ($q) => $q->where('estado', $this->filtroEstado))
            ->when($this->fechaInicio, fn ($q) => $q->whereDate('fecha', '>=', $this->fechaInicio))
            ->when($this->fechaFin, fn ($q) => $q->whereDate('fecha', '<=', $this->fechaFin))
            ->orderBy('id', 'desc');

        $facturas = $query->paginate($this->perPage);

        // KPIs filtrados por la sucursal efectiva
        $baseKpi = Factura::query()->when($sucursalEfectivaId !== null, fn ($q) => $q->where('sucursal_id', $sucursalEfectivaId));
        $totalEmitidas = (clone $baseKpi)->count();
        $totalMonto = (float) (clone $baseKpi)->where('estado', '!=', 'ANULADA')->sum('total');
        $totalAnuladas = (clone $baseKpi)->where('estado', 'ANULADA')->count();
        $totalValidadas = (clone $baseKpi)->where('estado', 'VALIDADA')->count();

        $sucursales = Sucursal::orderBy('codigo_sucursal', 'asc')->get();
        $facturaSeleccionada = $this->facturaDetalleId ? Factura::with(['detalles.lote', 'pagos', 'cliente', 'sucursal', 'usuarioCreador'])->find($this->facturaDetalleId) : null;
        $facturaImpresion = $this->facturaImpresionId ? Factura::with(['detalles', 'pagos', 'cliente', 'sucursal'])->find($this->facturaImpresionId) : null;
        $motivosAnulacion = MotivoAnulacion::all();

        return view('livewire.ventas.historial-ventas', [
            'facturas' => $facturas,
            'sucursales' => $sucursales,
            'puedeFiltrarSucursales' => $puedeFiltrarSucursales,
            'sucursalAsignada' => $sucursalAsignada,
            'totalEmitidas' => $totalEmitidas,
            'totalMonto' => $totalMonto,
            'totalAnuladas' => $totalAnuladas,
            'totalValidadas' => $totalValidadas,
            'facturaSeleccionada' => $facturaSeleccionada,
            'facturaImpresion' => $facturaImpresion,
            'motivosAnulacion' => $motivosAnulacion,
        ]);
    }
}
