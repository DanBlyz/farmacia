<?php

use App\Livewire\Ventas\HistorialVentas;
use App\Livewire\Ventas\PosRecibo;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Permiso;
use App\Models\Producto;
use App\Models\PuntoVenta;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\SiatFacturacionService;
use Database\Seeders\PermisoSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PermisoSeeder::class);

    $this->sucursal = Sucursal::create([
        'codigo_sucursal' => 0,
        'nombre' => 'Casa Matriz Central',
        'direccion' => 'Av. Principal N° 100',
    ]);

    $this->pv = PuntoVenta::create([
        'sucursal_id' => $this->sucursal->id,
        'codigo' => 0,
        'nombre' => 'PV Central',
        'tipo' => 'VENTANILLA',
        'estado' => 'ACTIVO',
    ]);

    $this->cliente = Cliente::create([
        'nombres' => 'Sin Nombre',
        'razon_social' => 'S/N',
        'nit' => '99001',
        'estado' => 'ACTIVO',
    ]);

    $this->admin = User::factory()->admin()->create([
        'punto_venta_id' => $this->pv->id,
    ]);
});

test('unauthorized users cannot visit the pos recibos page', function () {
    $user = User::factory()->create(['punto_venta_id' => $this->pv->id]);

    $this->actingAs($user)
        ->get(route('ventas.recibos'))
        ->assertStatus(403);
});

test('users with ventas.recibos.ver permission can visit the pos recibos page', function () {
    $rol = Rol::firstOrCreate(['nombre' => 'VENDEDOR']);
    $vendedor = User::factory()->create([
        'rol_id' => $rol->id,
        'punto_venta_id' => $this->pv->id,
    ]);
    $permisoVer = Permiso::where('nombre', 'ventas.recibos.ver')->firstOrFail();
    $vendedor->permisos()->attach($permisoVer->id);

    $this->actingAs($vendedor)
        ->get(route('ventas.recibos'))
        ->assertStatus(200)
        ->assertSeeLivewire(PosRecibo::class);
});

test('pos recibo processes sale without siat, fills numero_recibo correlatively, uses product selling price and updates stock, kardex and caja', function () {
    $caja = Caja::create([
        'usuario_id' => $this->admin->id,
        'sucursal_id' => $this->sucursal->id,
        'punto_venta_id' => $this->pv->id,
        'fecha_apertura' => now(),
        'monto_apertura' => 100.00,
        'total_venta' => 0,
        'venta_contado' => 0,
        'total_qr' => 0,
        'total_transferencia' => 0,
        'otro_ingreso' => 0,
        'total_salida' => 0,
        'saldo' => 100.00,
        'estado' => 'ABIERTA',
    ]);

    $producto = Producto::create([
        'nombre' => 'Paracetamol 500mg Recibo',
        'codigo' => 'MED-REC-01',
        'precio_compra' => 6.00,
        'precio_venta' => 15.00, // Precio vigente en maestro de producto
        'estado' => 'ACTIVO',
    ]);

    // Lote antiguo con precio desactualizado (debe cobrar 15.00 del producto)
    $lote = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'numero_lote' => 'LOT-REC-01',
        'fecha_vencimiento' => now()->addMonths(8)->toDateString(),
        'stock_actual' => 10,
        'precio_compra' => 6.00,
        'precio_venta' => 9.00,
        'estado' => 'ACTIVO',
    ]);

    // No existe ningún CUFD en la BD y aun así el recibo debe emitirse sin error
    Livewire::actingAs($this->admin)
        ->test(PosRecibo::class)
        ->call('seleccionarProducto', $producto->id)
        ->set('cantidadAgregar', 3)
        ->call('agregarAlCarrito')
        ->assertSet('carrito.0.precio', 15.0)
        ->assertSet('carrito.0.total', 45.0)
        ->set('montoEfectivo', 50.00)
        ->call('procesarVenta')
        ->assertHasNoErrors();

    $recibo = Factura::latest('id')->first();
    expect($recibo)->not->toBeNull()
        ->and($recibo->esRecibo())->toBeTrue()
        ->and($recibo->numero_recibo)->toBe('1')
        ->and($recibo->numero_factura)->toBeNull()
        ->and($recibo->facturado)->toBe('NO')
        ->and($recibo->cuf)->toBeNull()
        ->and($recibo->cufd_id)->toBeNull()
        ->and((float) $recibo->total)->toBe(45.0)
        ->and((float) $recibo->monto_total_subjeto_iva)->toBe(0.0)
        ->and($recibo->estado)->toBe('EMITIDA');

    // Verificar descuento de stock en lote
    expect((float) $lote->fresh()->stock_actual)->toBe(7.0);

    // Verificar movimiento en Kardex
    $mov = Movimiento::where('lote_id', $lote->id)->where('tipo_movimiento', 'VENTA')->first();
    expect($mov)->not->toBeNull()
        ->and((float) $mov->salida)->toBe(3.0)
        ->and((float) $mov->saldo_stock)->toBe(7.0)
        ->and($mov->descripcion)->toContain('Recibo N° 1');

    // Verificar actualización de Caja (50 - 5 cambio = 45 efectivo neto)
    $caja->refresh();
    expect((float) $caja->total_venta)->toBe(45.0)
        ->and((float) $caja->venta_contado)->toBe(45.0)
        ->and((float) $caja->saldo)->toBe(145.0);

    // Segundo recibo debe tener correlativo numero_recibo = 2
    Livewire::actingAs($this->admin)
        ->test(PosRecibo::class)
        ->call('seleccionarProducto', $producto->id)
        ->set('cantidadAgregar', 2)
        ->call('agregarAlCarrito')
        ->set('montoQr', 30.00)
        ->set('montoEfectivo', 0)
        ->call('procesarVenta');

    $recibo2 = Factura::latest('id')->first();
    expect($recibo2->numero_recibo)->toBe('2');
});

test('recibo pdf renders without siat qr, cuf or fiscal legends and streams valid pdf', function () {
    $recibo = Factura::create([
        'usuario_creador_id' => $this->admin->id,
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $this->cliente->id,
        'fecha' => now(),
        'nit' => '99001',
        'razon_social' => 'JUAN PEREZ',
        'numero_factura' => null,
        'numero_recibo' => '15',
        'facturado' => 'NO',
        'total' => 25.00,
        'monto_total_subjeto_iva' => 0,
        'cuf' => null,
        'tipo_factura' => 'RECIBO',
        'estado' => 'EMITIDA',
    ]);

    // Verificar HTML del ticket de recibo sin variables SIAT
    $html = view('facturas.recibo-pdf', [
        'factura' => $recibo->load(['detalles', 'sucursal', 'usuarioCreador', 'pagos']),
        'literal' => 'VEINTICINCO 00/100 BOLIVIANOS',
        'altoMm' => 110,
    ])->render();

    expect($html)->toContain('RECIBO N° 15')
        ->and($html)->toContain('JUAN PEREZ')
        ->and($html)->not->toContain('CUF')
        ->and($html)->not->toContain('QR SIAT')
        ->and($html)->not->toContain('ESTA FACTURA CONTRIBUYE AL DESARROLLO');

    // Verificar streaming PDF por ruta de recibo
    $response = $this->actingAs($this->admin)->get(route('ventas.recibo.imprimir', $recibo));
    $response->assertStatus(200);
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

test('cancelling a recibo in historial ventas skips siat, restores stock to lots, records kardex and adjusts caja', function () {
    // Mock de SiatFacturacionService garantizando que NUNCA se llama a anularFacturaSiat para recibos
    $siatMock = Mockery::mock(SiatFacturacionService::class);
    $siatMock->shouldNotReceive('anularFacturaSiat');
    $this->app->instance(SiatFacturacionService::class, $siatMock);

    $rol = Rol::firstOrCreate(['nombre' => 'VENDEDOR']);
    $vendedor = User::factory()->create([
        'rol_id' => $rol->id,
        'punto_venta_id' => $this->pv->id,
    ]);
    $permisos = Permiso::whereIn('nombre', [
        'ventas.facturas.ver',
        'ventas.recibos.ver',
        'ventas.recibos.vender',
        'ventas.recibos.anular',
    ])->pluck('id')->toArray();
    $vendedor->permisos()->sync($permisos);

    $caja = Caja::create([
        'usuario_id' => $vendedor->id,
        'sucursal_id' => $this->sucursal->id,
        'punto_venta_id' => $this->pv->id,
        'fecha_apertura' => now(),
        'monto_apertura' => 50.00,
        'total_venta' => 0,
        'venta_contado' => 0,
        'total_qr' => 0,
        'total_transferencia' => 0,
        'otro_ingreso' => 0,
        'total_salida' => 0,
        'saldo' => 50.00,
        'estado' => 'ABIERTA',
    ]);

    $producto = Producto::create([
        'nombre' => 'Ibuprofeno 600mg',
        'codigo' => 'MED-REC-ANU',
        'precio_compra' => 5.00,
        'precio_venta' => 10.00,
        'estado' => 'ACTIVO',
    ]);

    $lote = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal->id,
        'numero_lote' => 'LOT-ANU-01',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'stock_actual' => 4,
        'precio_compra' => 5.00,
        'precio_venta' => 10.00,
        'estado' => 'ACTIVO',
    ]);

    // 1. Emitir recibo agotando todo el lote (4 unidades -> stock 0, estado AGOTADO)
    Livewire::actingAs($vendedor)
        ->test(PosRecibo::class)
        ->call('seleccionarProducto', $producto->id)
        ->set('cantidadAgregar', 4)
        ->call('agregarAlCarrito')
        ->set('montoEfectivo', 40.00)
        ->call('procesarVenta');

    $recibo = Factura::latest('id')->firstOrFail();
    expect((float) $lote->fresh()->stock_actual)->toBe(0.0)
        ->and($lote->fresh()->estado)->toBe('AGOTADO')
        ->and((float) $caja->fresh()->total_venta)->toBe(40.0)
        ->and((float) $caja->fresh()->saldo)->toBe(90.0);

    // 2. Anular el recibo desde HistorialVentas (sin permiso ventas.facturas.anular, solo con ventas.recibos.anular)
    Livewire::actingAs($vendedor)
        ->test(HistorialVentas::class)
        ->assertSee('RECIBO')
        ->call('abrirModalAnulacion', $recibo->id)
        ->assertSet('showAnulacionModal', true)
        ->assertSet('facturaAnularEsRecibo', true)
        ->set('motivoAnulacionTexto', 'Cliente desistió de la compra en mostrador')
        ->call('confirmarAnulacion')
        ->assertSet('showAnulacionModal', false);

    // 3. Verificar estado ANULADA, devolución de stock al lote (reactivado a ACTIVO), Kardex y Caja restaurada
    $recibo->refresh();
    expect($recibo->estado)->toBe('ANULADA')
        ->and($recibo->motivo_anulacion_id)->toBeNull()
        ->and($recibo->motivo_anulacion_descripcion)->toBe('Cliente desistió de la compra en mostrador');

    $lote->refresh();
    expect((float) $lote->stock_actual)->toBe(4.0)
        ->and($lote->estado)->toBe('ACTIVO');

    $movDevolucion = Movimiento::where('lote_id', $lote->id)
        ->where('tipo_movimiento', 'ANULACION_VENTA')
        ->first();
    expect($movDevolucion)->not->toBeNull()
        ->and((float) $movDevolucion->ingreso)->toBe(4.0)
        ->and($movDevolucion->descripcion)->toContain('Recibo N° 1');

    $caja->refresh();
    expect((float) $caja->total_venta)->toBe(0.0)
        ->and((float) $caja->venta_contado)->toBe(0.0)
        ->and((float) $caja->saldo)->toBe(50.0);
});
