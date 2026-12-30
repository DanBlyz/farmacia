<?php

use App\Livewire\Reportes\ReportesIndex;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Detalle;
use App\Models\Factura;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Pago;
use App\Models\Permiso;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->sucursal = Sucursal::firstOrCreate(
        ['codigo_sucursal' => 0],
        ['nombre' => 'Casa Matriz Principal', 'direccion' => 'Av. Central 123']
    );

    // Permisos de reportes
    Permiso::firstOrCreate(['nombre' => 'reportes.inventario.ver'], ['descripcion' => 'Ver Reporte Inventario']);
    Permiso::firstOrCreate(['nombre' => 'reportes.utilidades.ver'], ['descripcion' => 'Ver Reporte Utilidades']);
    Permiso::firstOrCreate(['nombre' => 'reportes.balance.ver'], ['descripcion' => 'Ver Reporte Balance General']);
    Permiso::firstOrCreate(['nombre' => 'reportes.cajas.ver'], ['descripcion' => 'Ver Reporte Cajas']);
    Permiso::firstOrCreate(['nombre' => 'reportes.clientes.ver'], ['descripcion' => 'Ver Reporte Clientes']);
});

test('unauthenticated users are redirected to login from reportes', function () {
    $this->get(route('reportes.index'))
        ->assertRedirect(route('login'));
});

test('authenticated admin user can access reportes and see component', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('reportes.index'))
        ->assertStatus(200)
        ->assertSeeLivewire(ReportesIndex::class);
});

test('livewire reportes component renders tabs and allows switching', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(ReportesIndex::class)
        ->assertSet('tab', 'inventario')
        ->assertSee('Inventario y Kardex')
        ->call('cambiarTab', 'utilidades')
        ->assertSet('tab', 'utilidades')
        ->assertSee('Utilidades y Ganancias')
        ->call('cambiarTab', 'cajas')
        ->assertSet('tab', 'cajas')
        ->assertSee('Control de Cajas')
        ->call('cambiarTab', 'clientes')
        ->assertSet('tab', 'clientes')
        ->assertSee('Clientes Frecuentes');
});

test('reporte de inventario calculates stock and valuations correctly', function () {
    $admin = User::factory()->admin()->create();

    $producto = Producto::create([
        'nombre' => 'Paracetamol 500mg Test',
        'codigo' => 'PROD-REP-01',
        'precio_compra' => 5.00,
        'precio_venta' => 8.00,
        'estado' => 'ACTIVO',
    ]);

    Movimiento::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'tipo' => 'INGRESO_COMPRA',
        'ingreso' => 100,
        'salida' => 0,
        'saldo' => 100,
        'fecha' => now()->toDateString(),
        'glosa' => 'Compra inicial',
    ]);

    Movimiento::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'tipo' => 'SALIDA_VENTA',
        'ingreso' => 0,
        'salida' => 20,
        'saldo' => 80,
        'fecha' => now()->toDateString(),
        'glosa' => 'Venta mostrador',
    ]);

    Livewire::actingAs($admin)
        ->test(ReportesIndex::class, ['tab' => 'inventario'])
        ->set('filtroProductoId', $producto->id)
        ->assertSee('Paracetamol 500mg Test')
        ->assertSee('+100')
        ->assertSee('-20')
        ->assertSee('80');
});

test('pdf exports stream valid pdf responses for all four reports', function () {
    $admin = User::factory()->admin()->create();

    $cliente = Cliente::create([
        'razon_social' => 'Farmacia Salud SRL',
        'nit' => '1020304050',
        'complemento' => null,
    ]);

    $producto = Producto::create([
        'nombre' => 'Amoxicilina 500mg PDF',
        'codigo' => 'PROD-PDF-01',
        'precio_compra' => 10.00,
        'precio_venta' => 15.00,
        'estado' => 'ACTIVO',
    ]);

    $lote = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'numero_lote' => 'LOT-REP-01',
        'fecha_vencimiento' => now()->addYear()->toDateString(),
        'stock_actual' => 50,
        'precio_compra' => 10.00,
    ]);

    $caja = Caja::create([
        'usuario_id' => $admin->id,
        'sucursal_id' => $this->sucursal->id,
        'monto_apertura' => 200.00,
        'fecha_apertura' => now(),
        'estado' => 'ABIERTA',
    ]);

    $factura = Factura::create([
        'numero_factura' => 9991,
        'cuf' => 'CUF-TEST-9991',
        'cufd' => 'CUFD-TEST',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal->id,
        'usuario_creador_id' => $admin->id,
        'caja_id' => $caja->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => $cliente->razon_social,
        'total' => 30.00,
        'subtotal' => 30.00,
        'monto_total_sujeto_iva' => 30.00,
        'estado' => 'VALIDADA',
    ]);

    Detalle::create([
        'factura_id' => $factura->id,
        'producto_id' => $producto->id,
        'lote_id' => $lote->id,
        'cantidad' => 2,
        'precio' => 15.00,
        'total' => 30.00,
    ]);

    Pago::create([
        'factura_id' => $factura->id,
        'caja_id' => $caja->id,
        'tipo_pago' => 'EFECTIVO',
        'monto' => 50.00,
        'cambio' => 20.00,
    ]);

    // 1. PDF Inventario
    $resInv = $this->actingAs($admin)->get(route('reportes.inventario.pdf'));
    $resInv->assertStatus(200);
    expect($resInv->headers->get('content-type'))->toContain('application/pdf');

    // 2. PDF Utilidades
    $resUtil = $this->actingAs($admin)->get(route('reportes.utilidades.pdf'));
    $resUtil->assertStatus(200);
    expect($resUtil->headers->get('content-type'))->toContain('application/pdf');

    // 3. PDF Cajas
    $resCajas = $this->actingAs($admin)->get(route('reportes.cajas.pdf'));
    $resCajas->assertStatus(200);
    expect($resCajas->headers->get('content-type'))->toContain('application/pdf');

    // 4. PDF Clientes
    $resCli = $this->actingAs($admin)->get(route('reportes.clientes.pdf'));
    $resCli->assertStatus(200);
    expect($resCli->headers->get('content-type'))->toContain('application/pdf');
});

test('reporte de utilidades includes receipts alongside validated invoices and calculates exact profit from dispatched lots including soft deleted lots', function () {
    $admin = User::factory()->admin()->create();

    $cliente = Cliente::create([
        'razon_social' => 'Cliente Utilidad Exacta',
        'nit' => '55443322',
        'complemento' => null,
    ]);

    // Producto cuyo precio_compra maestro cambió después a 20.00, pero los lotes salieron a 10.00 y 12.00
    $producto = Producto::create([
        'nombre' => 'Ibuprofeno 400mg Utilidad',
        'codigo' => 'PROD-UTIL-01',
        'precio_compra' => 20.00,
        'precio_venta' => 15.00,
        'estado' => 'ACTIVO',
    ]);

    $loteA = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'numero_lote' => 'LOT-UT-A',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'stock_actual' => 10,
        'precio_compra' => 10.00,
        'precio_venta' => 15.00,
    ]);

    $loteB = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'numero_lote' => 'LOT-UT-B',
        'fecha_vencimiento' => now()->addMonths(12)->toDateString(),
        'stock_actual' => 10,
        'precio_compra' => 12.00,
        'precio_venta' => 15.00,
    ]);

    $caja = Caja::create([
        'usuario_id' => $admin->id,
        'sucursal_id' => $this->sucursal->id,
        'monto_apertura' => 100.00,
        'fecha_apertura' => now(),
        'estado' => 'ABIERTA',
    ]);

    // 1. Factura SIAT VALIDADA despachando de 2 lotes distintos (3 und de Lote A @10 = 30 + 2 und de Lote B @12 = 24 -> Costo 54, Venta 70 tras desc 5 -> Utilidad 16)
    $factura = Factura::create([
        'numero_factura' => '7001',
        'facturado' => 'SI',
        'cuf' => 'CUF-UTIL-7001',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal->id,
        'usuario_creador_id' => $admin->id,
        'caja_id' => $caja->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => $cliente->razon_social,
        'descuento_adicional' => 5.00,
        'total' => 70.00,
        'monto_total_subjeto_iva' => 70.00,
        'estado' => 'VALIDADA',
    ]);

    Detalle::create([
        'factura_id' => $factura->id,
        'producto_id' => $producto->id,
        'lote_id' => $loteA->id,
        'numero_lote' => $loteA->numero_lote,
        'cantidad' => 3,
        'precio' => 15.00,
        'descuento' => 0,
        'total' => 45.00,
    ]);

    Detalle::create([
        'factura_id' => $factura->id,
        'producto_id' => $producto->id,
        'lote_id' => $loteB->id,
        'numero_lote' => $loteB->numero_lote,
        'cantidad' => 2,
        'precio' => 15.00,
        'descuento' => 0,
        'total' => 30.00,
    ]);

    Pago::create([
        'factura_id' => $factura->id,
        'caja_id' => $caja->id,
        'tipo_pago' => 'EFECTIVO',
        'monto' => 100.00,
        'cambio' => 30.00,
        'estado' => 'ACTIVO',
    ]);

    // 2. Recibo EMITIDA (sin SIAT): 4 und de Lote A @10 = 40 costo, venta 60 -> Utilidad 20
    $recibo = Factura::create([
        'numero_factura' => null,
        'numero_recibo' => '501',
        'facturado' => 'NO',
        'tipo_factura' => 'RECIBO',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal->id,
        'usuario_creador_id' => $admin->id,
        'caja_id' => $caja->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => 'Cliente Recibo Directo',
        'total' => 60.00,
        'monto_total_subjeto_iva' => 0,
        'estado' => 'EMITIDA',
    ]);

    Detalle::create([
        'factura_id' => $recibo->id,
        'producto_id' => $producto->id,
        'lote_id' => $loteA->id,
        'numero_lote' => $loteA->numero_lote,
        'cantidad' => 4,
        'precio' => 15.00,
        'descuento' => 0,
        'total' => 60.00,
    ]);

    Pago::create([
        'factura_id' => $recibo->id,
        'caja_id' => $caja->id,
        'tipo_pago' => 'QR',
        'monto' => 60.00,
        'cambio' => 0,
        'estado' => 'ACTIVO',
    ]);

    // 3. Recibo ANULADA (NO debe sumarse)
    $reciboAnulado = Factura::create([
        'numero_factura' => null,
        'numero_recibo' => '502',
        'facturado' => 'NO',
        'tipo_factura' => 'RECIBO',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal->id,
        'usuario_creador_id' => $admin->id,
        'caja_id' => $caja->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => 'Cliente Recibo Anulado',
        'total' => 999.00,
        'estado' => 'ANULADA',
    ]);

    // 4. Factura SIAT PENDIENTE_ENVIO (NO debe sumarse)
    Factura::create([
        'numero_factura' => '7002',
        'facturado' => 'SI',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal->id,
        'usuario_creador_id' => $admin->id,
        'caja_id' => $caja->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => 'Factura Pendiente',
        'total' => 500.00,
        'estado' => 'PENDIENTE_ENVIO',
    ]);

    // Soft-delete Lote A después de la venta: su costo histórico (10.00) DEBE seguir usándose y NO el 20.00 del producto
    $loteA->delete();

    // Totales esperados combinados: Ventas = 70 + 60 = 130.00 | Costo = 54 + 40 = 94.00 | Utilidad = 36.00
    // Efectivo = 70.00 | QR = 60.00
    $component = Livewire::actingAs($admin)
        ->test(ReportesIndex::class, ['tab' => 'utilidades'])
        ->assertSee('#7001')
        ->assertSee('#501')
        ->assertDontSee('#502')
        ->assertDontSee('#7002')
        ->assertViewHas('kpis', function (array $kpis) {
            return $kpis['totalVentas'] === 130.0
                && $kpis['totalCosto'] === 94.0
                && $kpis['totalUtilidad'] === 36.0
                && $kpis['totalEfectivo'] === 70.0
                && $kpis['totalQr'] === 60.0
                && $kpis['cantidadFacturasSiat'] === 1
                && $kpis['cantidadRecibos'] === 1;
        });

    // Filtrar solo recibos
    $component->set('filtroTipoDocumentoUtilidad', 'RECIBO')
        ->assertSee('#501')
        ->assertDontSee('#7001')
        ->assertViewHas('kpis', function (array $kpis) {
            return $kpis['totalVentas'] === 60.0
                && $kpis['totalCosto'] === 40.0
                && $kpis['totalUtilidad'] === 20.0;
        });

    // Abrir modal de auditoría de lotes sobre la factura con 2 lotes distintos
    $component->set('filtroTipoDocumentoUtilidad', '')
        ->call('verDetalleUtilidad', $factura->id)
        ->assertSet('showDetalleUtilidadModal', true)
        ->assertSet('detalleUtilidadData.costo_total', 54.0)
        ->assertSet('detalleUtilidadData.venta_total', 70.0)
        ->assertSet('detalleUtilidadData.utilidad_neta', 16.0)
        ->assertSee('LOT-UT-A')
        ->assertSee('LOT-UT-B');

    // PDF de Utilidades también debe renderizar sin error con recibos y lotes soft-deleted
    $resPdf = $this->actingAs($admin)->get(route('reportes.utilidades.pdf'));
    $resPdf->assertStatus(200);
    expect($resPdf->headers->get('content-type'))->toContain('application/pdf');
});

test('reporte de balance general calculates lot expenses, cash outflows, sales income with real profit, and net income minus expenses', function () {
    $admin = User::factory()->admin()->create();

    $cliente = Cliente::create([
        'razon_social' => 'Cliente Balance Mensual',
        'nit' => '77889900',
        'complemento' => null,
    ]);

    $producto = Producto::create([
        'nombre' => 'Amoxicilina Balance 500mg',
        'codigo' => 'PROD-BAL-01',
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
        'estado' => 'ACTIVO',
    ]);

    $lote = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'numero_lote' => 'LOT-BAL-01',
        'fecha_vencimiento' => now()->addYear()->toDateString(),
        'stock_actual' => 15,
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
    ]);

    // 1. Gasto por ingreso de lote: 20 unidades @ Bs. 10 = Bs. 200.00
    Movimiento::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'lote_id' => $lote->id,
        'numero_lote' => $lote->numero_lote,
        'tipo_movimiento' => 'INGRESO_INICIAL',
        'ingreso' => 20,
        'salida' => 0,
        'saldo_stock' => 20,
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
        'fecha' => now(),
        'descripcion' => 'Compra de lote inicial',
        'estado' => 'ACTIVO',
    ]);

    // Movimiento por ANULACION_VENTA (ingreso > 0) NO debe contarse como gasto de compra de lote
    Movimiento::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'lote_id' => $lote->id,
        'numero_lote' => $lote->numero_lote,
        'tipo_movimiento' => 'ANULACION_VENTA',
        'ingreso' => 5,
        'salida' => 0,
        'saldo_stock' => 25,
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
        'fecha' => now(),
        'descripcion' => 'Devolución por anulación',
        'estado' => 'ACTIVO',
    ]);

    // 2. Caja con otro_ingreso = 50 y total_salida (egresos) = 80
    $caja = Caja::create([
        'usuario_id' => $admin->id,
        'sucursal_id' => $this->sucursal->id,
        'monto_apertura' => 100.00,
        'otro_ingreso' => 50.00,
        'total_salida' => 80.00,
        'fecha_apertura' => now(),
        'estado' => 'ABIERTA',
    ]);

    // 3. Factura SIAT VALIDADA: 10 und @ 20 = Bs. 200 (costo lote = 100 -> ganancia = 100)
    $factura = Factura::create([
        'numero_factura' => '8100',
        'facturado' => 'SI',
        'cuf' => 'CUF-BAL-8100',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal->id,
        'usuario_creador_id' => $admin->id,
        'caja_id' => $caja->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => $cliente->razon_social,
        'total' => 200.00,
        'monto_total_subjeto_iva' => 200.00,
        'estado' => 'VALIDADA',
    ]);

    Detalle::create([
        'factura_id' => $factura->id,
        'producto_id' => $producto->id,
        'lote_id' => $lote->id,
        'numero_lote' => $lote->numero_lote,
        'cantidad' => 10,
        'precio' => 20.00,
        'total' => 200.00,
    ]);

    Pago::create([
        'factura_id' => $factura->id,
        'caja_id' => $caja->id,
        'tipo_pago' => 'EFECTIVO',
        'monto' => 200.00,
        'cambio' => 0,
        'estado' => 'ACTIVO',
    ]);

    // 4. Recibo EMITIDA: 8 und @ 20 = Bs. 160 (costo lote = 80 -> ganancia = 80)
    $recibo = Factura::create([
        'numero_factura' => null,
        'numero_recibo' => '901',
        'facturado' => 'NO',
        'tipo_factura' => 'RECIBO',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal->id,
        'usuario_creador_id' => $admin->id,
        'caja_id' => $caja->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => 'Cliente Recibo Balance',
        'total' => 160.00,
        'estado' => 'EMITIDA',
    ]);

    Detalle::create([
        'factura_id' => $recibo->id,
        'producto_id' => $producto->id,
        'lote_id' => $lote->id,
        'numero_lote' => $lote->numero_lote,
        'cantidad' => 8,
        'precio' => 20.00,
        'total' => 160.00,
    ]);

    Pago::create([
        'factura_id' => $recibo->id,
        'caja_id' => $caja->id,
        'tipo_pago' => 'QR',
        'monto' => 160.00,
        'cambio' => 0,
        'estado' => 'ACTIVO',
    ]);

    // Verificación matemática esperada:
    // - Ingresos por Ventas: 200 + 160 = 360.00 (Costo lotes vendidos = 180.00, Ganancia bruta ventas = 180.00)
    // - Otros Ingresos Caja: 50.00
    // - Total Ingresos: 360 + 50 = 410.00
    // - Gastos por Lotes: 20 * 10 = 200.00 (NO incluye los 5 de ANULACION_VENTA)
    // - Egresos Caja: 80.00
    // - Total Egresos: 200 + 80 = 280.00
    // - Utilidad Neta (Ingresos - Egresos): 410 - 280 = 130.00
    // - Utilidad Operativa Real (Ganancia Ventas 180 + Otros Ingresos 50 - Egresos Caja 80) = 150.00
    Livewire::actingAs($admin)
        ->test(ReportesIndex::class)
        ->call('cambiarTab', 'balance')
        ->assertSet('tab', 'balance')
        ->assertSee('Balance General')
        ->assertSee('LOT-BAL-01')
        ->assertSee('#8100')
        ->assertSee('#901')
        ->assertViewHas('kpis', function (array $kpis) {
            return $kpis['total_ingresos_ventas'] === 360.0
                && $kpis['ganancia_bruta_ventas'] === 180.0
                && $kpis['total_otros_ingresos_caja'] === 50.0
                && $kpis['total_ingresos'] === 410.0
                && $kpis['total_gastos_lotes'] === 200.0
                && $kpis['total_egresos_caja'] === 80.0
                && $kpis['total_egresos'] === 280.0
                && $kpis['utilidad_neta_flujo'] === 130.0
                && $kpis['utilidad_operativa_real'] === 150.0;
        });

    // Verificar PDF del Balance General
    $resPdf = $this->actingAs($admin)->get(route('reportes.balance.pdf'));
    $resPdf->assertStatus(200);
    expect($resPdf->headers->get('content-type'))->toContain('application/pdf');

    // Usuario sin permiso reportes.balance.ver recibe 403 en PDF
    $sinPermiso = User::factory()->create();
    $this->actingAs($sinPermiso)
        ->get(route('reportes.balance.pdf'))
        ->assertStatus(403);
});
