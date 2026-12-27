<?php

use App\Livewire\Cajas\ControlCajas;
use App\Livewire\Dashboard;
use App\Livewire\Inventario\Kardex;
use App\Livewire\Inventario\Lotes;
use App\Livewire\Inventario\Productos;
use App\Livewire\Reportes\ReportesIndex;
use App\Livewire\Sincronizacion\EventosSignificativos;
use App\Livewire\Ventas\HistorialVentas;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Detalle;
use App\Models\EventoSignificativo;
use App\Models\Factura;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Permiso;
use App\Models\Producto;
use App\Models\PuntoVenta;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\TipoEventoSignificativo;
use App\Models\User;
use Database\Seeders\PermisoSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PermisoSeeder::class);

    $this->sucursal1 = Sucursal::create([
        'codigo_sucursal' => 0,
        'nombre' => 'Sucursal Central Norte',
        'direccion' => 'Av. Principal 100',
    ]);

    $this->sucursal2 = Sucursal::create([
        'codigo_sucursal' => 1,
        'nombre' => 'Sucursal Sur Calacoto',
        'direccion' => 'Calle 21 Calacoto',
    ]);

    $this->pv1 = PuntoVenta::create([
        'sucursal_id' => $this->sucursal1->id,
        'codigo' => 0,
        'nombre' => 'PV Central 0',
        'tipo' => 'VENTANILLA',
        'estado' => 'ACTIVO',
    ]);

    $this->pv2 = PuntoVenta::create([
        'sucursal_id' => $this->sucursal2->id,
        'codigo' => 1,
        'nombre' => 'PV Sur 1',
        'tipo' => 'VENTANILLA',
        'estado' => 'ACTIVO',
    ]);

    $this->rolVendedor = Rol::firstOrCreate(['nombre' => 'VENDEDOR']);

    $this->vendedor = User::factory()->create([
        'rol_id' => $this->rolVendedor->id,
        'punto_venta_id' => $this->pv1->id,
        'estado' => 'ACTIVO',
    ]);

    // Otorgar permisos de lectura/operación de módulos, SIN administracion.sucursales.filtrar
    $permisosBase = Permiso::whereIn('nombre', [
        'dashboard.general.ver',
        'inventario.productos.ver',
        'inventario.lotes.ver',
        'inventario.lotes.editar',
        'inventario.lotes.ajustar',
        'inventario.lotes.bloquear',
        'inventario.lotes.eliminar',
        'inventario.kardex.ver',
        'inventario.kardex.crear',
        'cajas.control.ver',
        'cajas.control.cerrar',
        'ventas.facturas.ver',
        'ventas.facturas.imprimir',
        'ventas.facturas.anular',
        'sincronizacion.eventos.ver',
        'sincronizacion.eventos.crear',
        'reportes.inventario.ver',
        'reportes.utilidades.ver',
        'reportes.cajas.ver',
        'reportes.clientes.ver',
    ])->pluck('id')->toArray();

    $this->vendedor->permisos()->sync($permisosBase);

    $this->admin = User::factory()->admin()->create([
        'punto_venta_id' => $this->pv1->id,
    ]);
});

test('permiso seeder registers administracion.sucursales.filtrar and admin has automatic access', function () {
    $permiso = Permiso::where('nombre', 'administracion.sucursales.filtrar')->first();

    expect($permiso)->not->toBeNull()
        ->and($this->admin->puedeFiltrarSucursales())->toBeTrue()
        ->and($this->vendedor->puedeFiltrarSucursales())->toBeFalse()
        ->and($this->vendedor->sucursalAsignadaId())->toBe($this->sucursal1->id);
});

test('productos catalog remains global for non-admin without branch filter permission while hiding branch selector', function () {
    $prodSuc1 = Producto::create([
        'nombre' => 'Amoxicilina Central 500mg',
        'codigo' => 'MED-SUC1',
        'precio_compra' => 5.00,
        'precio_venta' => 10.00,
        'estado' => 'ACTIVO',
    ]);

    $prodSoloSuc2 = Producto::create([
        'nombre' => 'Azitromicina Exclusiva Sur',
        'codigo' => 'MED-SUC2',
        'precio_compra' => 8.00,
        'precio_venta' => 16.00,
        'estado' => 'ACTIVO',
    ]);

    Lote::create([
        'producto_id' => $prodSuc1->id,
        'sucursal_id' => $this->sucursal1->id,
        'numero_lote' => 'LOT-PROD-S1',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'stock_actual' => 25,
        'estado' => 'ACTIVO',
    ]);

    Lote::create([
        'producto_id' => $prodSoloSuc2->id,
        'sucursal_id' => $this->sucursal2->id,
        'numero_lote' => 'LOT-PROD-S2',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'stock_actual' => 40,
        'estado' => 'ACTIVO',
    ]);

    // Vendedor SIN permiso ve TODOS los productos del catálogo global, pero sin selector "Todas las Sucursales"
    Livewire::actingAs($this->vendedor)
        ->test(Productos::class)
        ->assertSee('Amoxicilina Central 500mg')
        ->assertSee('Azitromicina Exclusiva Sur')
        ->assertDontSee('Todas las Sucursales')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSet('filtroSucursalId', null);

    // Admin SÍ ve el selector y puede filtrar productos que tienen lote en sucursal 2
    Livewire::actingAs($this->admin)
        ->test(Productos::class)
        ->assertSee('Todas las Sucursales')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSee('Azitromicina Exclusiva Sur')
        ->assertDontSee('Amoxicilina Central 500mg');
});

test('lotes restricts non-admin without permission to assigned branch and blocks cross-branch actions', function () {
    $producto = Producto::create([
        'nombre' => 'Ibuprofeno 400mg',
        'codigo' => 'MED-LOT-01',
        'precio_compra' => 4.00,
        'precio_venta' => 8.00,
        'estado' => 'ACTIVO',
    ]);

    $loteSuc1 = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal1->id,
        'numero_lote' => 'LOT-NORTE-001',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'stock_actual' => 30,
        'estado' => 'ACTIVO',
    ]);

    $loteSuc2 = Lote::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal2->id,
        'numero_lote' => 'LOT-SUR-999',
        'fecha_vencimiento' => now()->addMonths(6)->toDateString(),
        'stock_actual' => 50,
        'estado' => 'ACTIVO',
    ]);

    // Vendedor sin permiso solo ve LOT-NORTE-001 aunque intente manipular filtroSucursalId
    Livewire::actingAs($this->vendedor)
        ->test(Lotes::class)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertSee('LOT-NORTE-001')
        ->assertDontSee('LOT-SUR-999')
        ->assertDontSee('Todas las Sucursales')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertDontSee('LOT-SUR-999');

    // Acciones directas sobre lote de otra sucursal retornan 403
    Livewire::actingAs($this->vendedor)
        ->test(Lotes::class)
        ->call('edit', $loteSuc2->id)
        ->assertStatus(403);

    Livewire::actingAs($this->vendedor)
        ->test(Lotes::class)
        ->call('toggleBloqueo', $loteSuc2->id)
        ->assertStatus(403);

    Livewire::actingAs($this->vendedor)
        ->test(Lotes::class)
        ->call('delete', $loteSuc2->id)
        ->assertStatus(403);

    // Al otorgar el permiso administracion.sucursales.filtrar, puede ver y filtrar ambas sucursales
    $permisoFiltrar = Permiso::where('nombre', 'administracion.sucursales.filtrar')->first();
    $this->vendedor->permisos()->attach($permisoFiltrar->id);
    $this->vendedor->refresh();

    Livewire::actingAs($this->vendedor)
        ->test(Lotes::class)
        ->assertSee('Todas las Sucursales')
        ->assertSee('LOT-NORTE-001')
        ->assertSee('LOT-SUR-999')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSee('LOT-SUR-999')
        ->assertDontSee('LOT-NORTE-001');
});

test('kardex restricts non-admin without permission to assigned branch', function () {
    $producto = Producto::create([
        'nombre' => 'Paracetamol 500mg',
        'codigo' => 'MED-KAR-01',
        'precio_compra' => 2.00,
        'precio_venta' => 5.00,
        'estado' => 'ACTIVO',
    ]);

    Movimiento::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal1->id,
        'tipo_movimiento' => 'INGRESO_INICIAL',
        'ingreso' => 20,
        'salida' => 0,
        'saldo_stock' => 20,
        'numero_lote' => 'LOT-K-S1',
        'fecha' => now(),
        'descripcion' => 'Movimiento exclusivo sucursal norte',
        'estado' => 'ACTIVO',
    ]);

    Movimiento::create([
        'producto_id' => $producto->id,
        'sucursal_id' => $this->sucursal2->id,
        'tipo_movimiento' => 'INGRESO_INICIAL',
        'ingreso' => 45,
        'salida' => 0,
        'saldo_stock' => 45,
        'numero_lote' => 'LOT-K-S2',
        'fecha' => now(),
        'descripcion' => 'Movimiento exclusivo sucursal sur',
        'estado' => 'ACTIVO',
    ]);

    Livewire::actingAs($this->vendedor)
        ->test(Kardex::class)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertSee('Movimiento exclusivo sucursal norte')
        ->assertDontSee('Movimiento exclusivo sucursal sur')
        ->assertDontSee('Todas las Sucursales')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertDontSee('Movimiento exclusivo sucursal sur');
});

test('control cajas restricts non-admin without permission to assigned branch and prevents closing other branch caja', function () {
    Caja::create([
        'usuario_id' => $this->vendedor->id,
        'sucursal_id' => $this->sucursal1->id,
        'punto_venta_id' => $this->pv1->id,
        'fecha_apertura' => now(),
        'monto_apertura' => 100.00,
        'descripcion' => 'Caja Turno Sucursal Norte',
        'estado' => 'ABIERTA',
    ]);

    $cajaSuc2 = Caja::create([
        'usuario_id' => $this->admin->id,
        'sucursal_id' => $this->sucursal2->id,
        'punto_venta_id' => $this->pv2->id,
        'fecha_apertura' => now(),
        'monto_apertura' => 250.00,
        'descripcion' => 'Caja Turno Sucursal Sur',
        'estado' => 'ABIERTA',
    ]);

    Livewire::actingAs($this->vendedor)
        ->test(ControlCajas::class)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertSee('Caja Turno Sucursal Norte')
        ->assertDontSee('Caja Turno Sucursal Sur')
        ->assertDontSee('Todas las Sucursales')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertDontSee('Caja Turno Sucursal Sur');

    Livewire::actingAs($this->vendedor)
        ->test(ControlCajas::class)
        ->call('abrirModalCierre', $cajaSuc2->id)
        ->assertStatus(403);
});

test('historial ventas, dashboard, reportes and pdf exports enforce branch isolation without permission', function () {
    $cliente = Cliente::create([
        'razon_social' => 'Cliente Corporativo Norte',
        'nit' => '111222333',
    ]);

    $clienteSur = Cliente::create([
        'razon_social' => 'Cliente Corporativo Sur',
        'nit' => '444555666',
    ]);

    $producto = Producto::create([
        'nombre' => 'Vitamina C 1g',
        'codigo' => 'MED-V-01',
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
        'estado' => 'ACTIVO',
    ]);

    $facturaSuc1 = Factura::create([
        'numero_factura' => 5001,
        'cuf' => 'CUF-NORTE-5001',
        'cufd' => 'CUFD-N',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal1->id,
        'punto_venta_id' => $this->pv1->id,
        'usuario_creador_id' => $this->vendedor->id,
        'cliente_id' => $cliente->id,
        'nit' => $cliente->nit,
        'razon_social' => $cliente->razon_social,
        'total' => 120.00,
        'subtotal' => 120.00,
        'monto_total_sujeto_iva' => 120.00,
        'estado' => 'VALIDADA',
    ]);

    $facturaSuc2 = Factura::create([
        'numero_factura' => 6002,
        'cuf' => 'CUF-SUR-6002',
        'cufd' => 'CUFD-S',
        'fecha' => now(),
        'sucursal_id' => $this->sucursal2->id,
        'punto_venta_id' => $this->pv2->id,
        'usuario_creador_id' => $this->admin->id,
        'cliente_id' => $clienteSur->id,
        'nit' => $clienteSur->nit,
        'razon_social' => $clienteSur->razon_social,
        'total' => 350.00,
        'subtotal' => 350.00,
        'monto_total_sujeto_iva' => 350.00,
        'estado' => 'VALIDADA',
    ]);

    Detalle::create([
        'factura_id' => $facturaSuc1->id,
        'producto_id' => $producto->id,
        'nombre_producto' => $producto->nombre,
        'cantidad' => 6,
        'precio' => 20.00,
        'total' => 120.00,
    ]);

    Detalle::create([
        'factura_id' => $facturaSuc2->id,
        'producto_id' => $producto->id,
        'nombre_producto' => $producto->nombre,
        'cantidad' => 17,
        'precio' => 20.00,
        'total' => 340.00,
    ]);

    // 1. Dashboard: solo suma ventas de Sucursal 1 (120.00) y oculta "Todas las Sucursales"
    Livewire::actingAs($this->vendedor)
        ->test(Dashboard::class)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertSee('Bs. 120.00')
        ->assertDontSee('Bs. 470.00')
        ->assertDontSee('Todas las Sucursales')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertSee('Bs. 120.00');

    // 2. HistorialVentas: solo ve factura 5001, bloquea 6002 (403)
    Livewire::actingAs($this->vendedor)
        ->test(HistorialVentas::class)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertSee('Cliente Corporativo Norte')
        ->assertDontSee('Cliente Corporativo Sur')
        ->assertDontSee('Todas las Sucursales')
        ->call('verDetalle', $facturaSuc2->id)
        ->assertStatus(403);

    // Ticket PDF de otra sucursal bloqueado con 403
    $this->actingAs($this->vendedor)
        ->get(route('ventas.factura.imprimir', $facturaSuc2))
        ->assertStatus(403);

    // 3. ReportesIndex: tab Utilidades solo ve factura de Sucursal 1 aunque intente cambiar filtroSucursalId
    Livewire::actingAs($this->vendedor)
        ->test(ReportesIndex::class, ['tab' => 'utilidades'])
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertSee('Cliente Corporativo Norte')
        ->assertDontSee('Cliente Corporativo Sur')
        ->assertDontSee('Todas las Sucursales')
        ->set('filtroSucursalId', $this->sucursal2->id)
        ->assertSet('filtroSucursalId', $this->sucursal1->id)
        ->assertDontSee('Cliente Corporativo Sur');

    // 4. ReportePdfController: genera PDF correctamente forzando sucursal asignada incluso con ?sucursal_id=2
    $resPdf = $this->actingAs($this->vendedor)
        ->get(route('reportes.utilidades.pdf', ['sucursal_id' => $this->sucursal2->id]));
    $resPdf->assertStatus(200);
    expect($resPdf->headers->get('content-type'))->toContain('application/pdf');
});

test('eventos significativos restricts non-admin without permission to events of assigned branch', function () {
    $tipo = TipoEventoSignificativo::create([
        'codigo_clasificador' => 1,
        'descripcion' => 'Corte del servicio de Internet',
    ]);

    EventoSignificativo::create([
        'punto_venta_id' => $this->pv1->id,
        'tipo_evento_significativo_id' => $tipo->id,
        'codigo_recepcion' => 'EVT-NORTE-001',
        'descripcion' => 'Falla internet Sucursal Norte',
        'fecha_ini' => now()->subHour(),
        'fecha_fin' => now(),
        'estado' => 'REGISTRADO',
    ]);

    $eventoSuc2 = EventoSignificativo::create([
        'punto_venta_id' => $this->pv2->id,
        'tipo_evento_significativo_id' => $tipo->id,
        'codigo_recepcion' => 'EVT-SUR-999',
        'descripcion' => 'Falla internet Sucursal Sur',
        'fecha_ini' => now()->subHour(),
        'fecha_fin' => now(),
        'estado' => 'REGISTRADO',
    ]);

    Livewire::actingAs($this->vendedor)
        ->test(EventosSignificativos::class)
        ->assertSee('EVT-NORTE-001')
        ->assertDontSee('EVT-SUR-999')
        ->call('verDetalle', $eventoSuc2->id)
        ->assertStatus(403);
});
