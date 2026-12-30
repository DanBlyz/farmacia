<?php

use App\Livewire\Inventario\Lotes;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Livewire;

test('unauthorized users cannot visit the lotes index page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('inventario.lotes'))
        ->assertStatus(403);
});

test('authenticated users with permission can visit the lotes index page', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->get(route('inventario.lotes'))
        ->assertStatus(200)
        ->assertSeeLivewire(Lotes::class);
});

test('can search and filter lotes by batch number, sucursal and semaforo', function () {
    $user = User::factory()->admin()->create();
    $sucursal1 = Sucursal::factory()->create(['nombre' => 'Sucursal Norte']);
    $sucursal2 = Sucursal::factory()->create(['nombre' => 'Sucursal Sur']);

    $producto = Producto::factory()->create(['nombre' => 'Amoxicilina 500mg']);

    $lote1 = Lote::factory()->create([
        'producto_id' => $producto->id,
        'sucursal_id' => $sucursal1->id,
        'numero_lote' => 'LOT-ALFA-100',
        'fecha_vencimiento' => Carbon::now()->addMonths(6)->toDateString(),
    ]);

    $lote2 = Lote::factory()->create([
        'producto_id' => $producto->id,
        'sucursal_id' => $sucursal2->id,
        'numero_lote' => 'LOT-BETA-200',
        'fecha_vencimiento' => Carbon::now()->subDays(10)->toDateString(),
    ]);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->set('search', 'ALFA')
        ->assertSee('LOT-ALFA-100')
        ->assertDontSee('LOT-BETA-200')
        ->set('search', '')
        ->set('filtroSucursalId', $sucursal2->id)
        ->assertSee('LOT-BETA-200')
        ->assertDontSee('LOT-ALFA-100')
        ->set('filtroSucursalId', null)
        ->set('filtroSemaforo', 'vencido')
        ->assertSee('LOT-BETA-200')
        ->assertDontSee('LOT-ALFA-100');
});

test('can create a new batch and automatically records initial movement in kardex', function () {
    $user = User::factory()->admin()->create();
    $sucursal = Sucursal::factory()->create();
    $producto = Producto::factory()->create();

    $fechaVencimiento = Carbon::now()->addYear()->format('Y-m-d');

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('create')
        ->assertSet('showModal', true)
        ->set('producto_id', $producto->id)
        ->set('sucursal_id', $sucursal->id)
        ->set('numero_lote', 'LOT-NEW-777')
        ->set('fecha_vencimiento', $fechaVencimiento)
        ->set('stock_actual', 100)
        ->set('stock_minimo_alerta', 15)
        ->set('precio_compra', 12.00)
        ->set('precio_venta', 22.50)
        ->set('ubicacion_estante', 'Estante C-4')
        ->call('save')
        ->assertSet('showModal', false)
        ->assertHasNoErrors();

    $lote = Lote::where('numero_lote', 'LOT-NEW-777')->first();
    expect($lote)->not->toBeNull()
        ->and((float) $lote->stock_actual)->toBe(100.0)
        ->and($lote->sucursal_id)->toBe($sucursal->id)
        ->and($lote->fecha_vencimiento->format('Y-m-d'))->toBe($fechaVencimiento);

    $this->assertDatabaseHas('movimientos', [
        'producto_id' => $producto->id,
        'sucursal_id' => $sucursal->id,
        'lote_id' => $lote->id,
        'tipo_movimiento' => 'INGRESO_INICIAL',
        'ingreso' => 100,
        'saldo_stock' => 100,
    ]);
});

test('fails validation when creating batch with past date or empty required fields', function () {
    $user = User::factory()->admin()->create();

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('create')
        ->set('producto_id', null)
        ->set('numero_lote', '')
        ->set('fecha_vencimiento', Carbon::yesterday()->format('Y-m-d'))
        ->set('stock_actual', 0)
        ->call('save')
        ->assertHasErrors(['producto_id', 'numero_lote', 'fecha_vencimiento', 'stock_actual']);
});

test('can adjust batch stock positively and negatively via modal and updates kardex', function () {
    $user = User::factory()->admin()->create();
    $lote = Lote::factory()->create([
        'stock_actual' => 50,
    ]);

    // 1. Ajuste Positivo
    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('abrirAjuste', $lote->id)
        ->assertSet('showAjusteModal', true)
        ->set('tipoAjuste', 'AJUSTE_POSITIVO')
        ->set('cantidadAjuste', 20)
        ->set('motivoAjuste', 'Sobrante detectado en auditoría física')
        ->call('guardarAjuste')
        ->assertSet('showAjusteModal', false)
        ->assertHasNoErrors();

    expect((float) $lote->fresh()->stock_actual)->toBe(70.0);

    $this->assertDatabaseHas('movimientos', [
        'lote_id' => $lote->id,
        'tipo_movimiento' => 'AJUSTE_POSITIVO',
        'ingreso' => 20,
        'saldo_stock' => 70,
    ]);

    // 2. Ajuste Negativo
    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('abrirAjuste', $lote->id)
        ->set('tipoAjuste', 'AJUSTE_NEGATIVO')
        ->set('cantidadAjuste', 15)
        ->set('motivoAjuste', 'Frascos rotos por caída de anaquel')
        ->call('guardarAjuste')
        ->assertSet('showAjusteModal', false)
        ->assertHasNoErrors();

    expect((float) $lote->fresh()->stock_actual)->toBe(55.0);

    $this->assertDatabaseHas('movimientos', [
        'lote_id' => $lote->id,
        'tipo_movimiento' => 'AJUSTE_NEGATIVO',
        'salida' => 15,
        'saldo_stock' => 55,
    ]);
});

test('cannot decrement more stock than available in batch', function () {
    $user = User::factory()->admin()->create();
    $lote = Lote::factory()->create([
        'stock_actual' => 10,
    ]);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('abrirAjuste', $lote->id)
        ->set('tipoAjuste', 'AJUSTE_NEGATIVO')
        ->set('cantidadAjuste', 50)
        ->set('motivoAjuste', 'Intento de merma excesiva')
        ->call('guardarAjuste')
        ->assertHasErrors(['cantidadAjuste']);

    expect((float) $lote->fresh()->stock_actual)->toBe(10.0);
});

test('can toggle block and unblock batch for sanitary alert or quarantine', function () {
    $user = User::factory()->admin()->create();
    $lote = Lote::factory()->create([
        'estado' => 'ACTIVO',
    ]);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('toggleBloqueo', $lote->id);

    expect($lote->fresh()->estado)->toBe('BLOQUEADO');

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('toggleBloqueo', $lote->id);

    expect($lote->fresh()->estado)->toBe('ACTIVO');
});

test('can delete a batch softly', function () {
    $user = User::factory()->admin()->create();
    $lote = Lote::factory()->create();

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('delete', $lote->id);

    $this->assertSoftDeleted('lotes', [
        'id' => $lote->id,
    ]);
});

test('unauthorized users cannot create, edit or delete lotes', function () {
    $user = User::factory()->create();
    $lote = Lote::factory()->create();

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('create')
        ->assertStatus(403);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('edit', $lote->id)
        ->assertStatus(403);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('abrirAjuste', $lote->id)
        ->assertStatus(403);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('delete', $lote->id)
        ->assertStatus(403);
});

test('can search and select product dynamically in lotes modal', function () {
    $user = User::factory()->admin()->create();
    $producto = Producto::factory()->create([
        'nombre' => 'Azitromicina 500mg Polvo',
        'codigo' => 'MED-AZI-001',
    ]);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('create')
        ->set('productoSearch', 'Azitromicina')
        ->assertSee('Azitromicina 500mg Polvo')
        ->call('seleccionarProducto', $producto->id)
        ->assertSet('producto_id', $producto->id)
        ->assertSet('productoSearch', '')
        ->assertSee('MED-AZI-001')
        ->call('limpiarProducto')
        ->assertSet('producto_id', null);
});

test('automatically generates batch number upon create, can be regenerated or modified', function () {
    $user = User::factory()->admin()->create();

    $component = Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('create');

    $generatedBatch = $component->get('numero_lote');
    expect($generatedBatch)->toStartWith('LOT-');

    // Cambiar manualmente el lote
    $component->set('numero_lote', 'LOT-CUSTOM-1234')
        ->assertSet('numero_lote', 'LOT-CUSTOM-1234')
        ->call('generarCodigoLote');

    expect($component->get('numero_lote'))->toStartWith('LOT-');
});

test('can update batch number and updates associated movements', function () {
    $user = User::factory()->admin()->create();
    $lote = Lote::factory()->create([
        'numero_lote' => 'LOT-VIEJO-001',
    ]);

    Movimiento::create([
        'producto_id' => $lote->producto_id,
        'sucursal_id' => $lote->sucursal_id,
        'lote_id' => $lote->id,
        'tipo_movimiento' => 'INGRESO_INICIAL',
        'ingreso' => 10,
        'salida' => 0,
        'saldo_stock' => 10,
        'numero_lote' => 'LOT-VIEJO-001',
        'fecha_caducidad' => $lote->fecha_vencimiento,
        'fecha' => now(),
        'descripcion' => 'Ingreso inicial',
        'precio_compra' => 10,
        'precio_venta' => 15,
        'estado' => 'ACTIVO',
        'usuario_creador_id' => $user->id,
    ]);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('edit', $lote->id)
        ->set('numero_lote', 'LOT-CORREGIDO-002')
        ->call('save')
        ->assertHasNoErrors();

    expect($lote->fresh()->numero_lote)->toBe('LOT-CORREGIDO-002');

    $this->assertDatabaseHas('movimientos', [
        'lote_id' => $lote->id,
        'numero_lote' => 'LOT-CORREGIDO-002',
    ]);
});

test('calculates sale price from purchase price and default 23 percent margin and recalculates margin inversely from sale price', function () {
    $user = User::factory()->admin()->create();
    $producto = Producto::factory()->create([
        'precio_compra' => 20.00,
        'precio_venta' => 40.00,
    ]);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('create')
        // Por defecto el porcentaje de ganancia inicia en 23% (compra / 0.77)
        ->assertSet('porcentaje_ganancia', 23)
        // Al ingresar costo de compra 77 y calcular con 23%, genera precio de venta = 77 / 0.77 = 100.00
        ->set('precio_compra', 77)
        ->call('calcularPrecioVentaDesdePorcentaje')
        ->assertSet('precio_venta', 100.0)
        // Con costo 10 y 23% => 10 / 0.77 = 12.99
        ->set('precio_compra', 10)
        ->call('calcularPrecioVentaDesdePorcentaje')
        ->assertSet('precio_venta', 12.99)
        // Al cambiar el porcentaje de ganancia a 50%, recalcula precio de venta = 10 / 0.50 = 20.00
        ->set('porcentaje_ganancia', 50)
        ->call('calcularPrecioVentaDesdePorcentaje')
        ->assertSet('precio_venta', 20.0)
        // Al cambiar precio de venta manualmente a 40 con compra 10, calcula inversamente ((40-10)/40)*100 = 75%
        ->set('precio_venta', 40)
        ->call('calcularPorcentajeDesdePrecioVenta')
        ->assertSet('porcentaje_ganancia', 75.0)
        // Protección ante porcentaje >= 100 (evita división por cero o negativos)
        ->set('porcentaje_ganancia', 100)
        ->call('calcularPrecioVentaDesdePorcentaje')
        ->assertSet('precio_venta', 40)
        // Al vaciar cualquiera de los campos numéricos (simulando borrado en el input), no lanza PropertyNotFoundException
        ->set('precio_compra', '')
        ->set('precio_compra', null)
        ->call('calcularPrecioVentaDesdePorcentaje')
        ->set('porcentaje_ganancia', '')
        ->set('porcentaje_ganancia', null)
        ->call('calcularPrecioVentaDesdePorcentaje')
        ->set('precio_venta', '')
        ->set('precio_venta', null)
        ->call('calcularPorcentajeDesdePrecioVenta')
        // Volver a escribir valores tras vaciar sigue calculando correctamente (77 / 0.77 = 100)
        ->set('porcentaje_ganancia', 23)
        ->set('precio_compra', 77)
        ->call('calcularPrecioVentaDesdePorcentaje')
        ->assertSet('precio_venta', 100.0)
        // Al seleccionar producto con precios precargados (20 y 40) en formulario limpio, recalcula ((40-20)/40)*100 = 50%
        ->call('create')
        ->call('seleccionarProducto', $producto->id)
        ->assertSet('precio_compra', 20.0)
        ->assertSet('precio_venta', 40.0)
        ->assertSet('porcentaje_ganancia', 50.0);

    // Al editar un lote existente (compra 77, venta 100), muestra el porcentaje exacto 23%
    $lote = Lote::factory()->create([
        'precio_compra' => 77.00,
        'precio_venta' => 100.00,
    ]);

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('edit', $lote->id)
        ->assertSet('porcentaje_ganancia', 23.0);
});

test('can create and edit a batch without expiration date and treats it as valid in fefo queries', function () {
    $user = User::factory()->admin()->create();
    $sucursal = Sucursal::factory()->create();
    $producto = Producto::factory()->create();

    Livewire::actingAs($user)
        ->test(Lotes::class)
        ->call('create')
        ->set('producto_id', $producto->id)
        ->set('sucursal_id', $sucursal->id)
        ->set('numero_lote', 'LOT-SIN-VENC-01')
        ->set('fecha_vencimiento', '')
        ->set('stock_actual', 20)
        ->set('stock_minimo_alerta', 5)
        ->set('precio_compra', 20)
        ->set('precio_venta', 26)
        ->call('save')
        ->assertSet('showModal', false)
        ->assertHasNoErrors();

    $lote = Lote::where('numero_lote', 'LOT-SIN-VENC-01')->firstOrFail();
    expect($lote->fecha_vencimiento)->toBeNull()
        ->and($lote->esVencido())->toBeFalse()
        ->and($lote->esProximoAVencer(60))->toBeFalse()
        ->and($lote->estado_semaforo)->toBe('verde');

    // Debe aparecer en vigentes() y ordenarse después de lotes con fecha de vencimiento en fefo()
    $loteConFecha = Lote::factory()->create([
        'producto_id' => $producto->id,
        'sucursal_id' => $sucursal->id,
        'numero_lote' => 'LOT-CON-VENC-01',
        'fecha_vencimiento' => Carbon::now()->addMonths(6)->toDateString(),
        'stock_actual' => 10,
    ]);

    $ordenados = Lote::where('producto_id', $producto->id)->vigentes()->fefo()->pluck('numero_lote')->all();
    expect($ordenados)->toBe(['LOT-CON-VENC-01', 'LOT-SIN-VENC-01']);

    $this->assertDatabaseHas('movimientos', [
        'lote_id' => $lote->id,
        'tipo_movimiento' => 'INGRESO_INICIAL',
        'fecha_caducidad' => null,
    ]);
});
