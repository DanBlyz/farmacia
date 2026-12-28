<?php

use App\Livewire\Inventario\Productos;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Permiso;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\PuntoVenta;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\ProductosCargaMasivaService;
use Database\Seeders\PermisoSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->seed(PermisoSeeder::class);

    $this->sucursal1 = Sucursal::create([
        'codigo_sucursal' => 0,
        'nombre' => 'Casa Matriz Central',
        'direccion' => 'Av. Principal 100',
    ]);

    $this->sucursal2 = Sucursal::create([
        'codigo_sucursal' => 1,
        'nombre' => 'Sucursal Sur',
        'direccion' => 'Av. Ballivian 200',
    ]);

    $this->pv1 = PuntoVenta::create([
        'sucursal_id' => $this->sucursal1->id,
        'codigo' => 0,
        'nombre' => 'PV Central',
        'tipo' => 'VENTANILLA',
        'estado' => 'ACTIVO',
    ]);

    $this->proveedor = Proveedor::create([
        'nombre' => 'Laboratorios Bagó',
        'razon_social' => 'Laboratorios Bagó de Bolivia S.A.',
        'estado' => 'ACTIVO',
    ]);

    $this->admin = User::factory()->admin()->create([
        'punto_venta_id' => $this->pv1->id,
    ]);
});

test('unauthorized user cannot download template or open bulk import modal', function () {
    $rol = Rol::firstOrCreate(['nombre' => 'VENDEDOR']);
    $vendedor = User::factory()->create([
        'rol_id' => $rol->id,
        'punto_venta_id' => $this->pv1->id,
    ]);
    $permVer = Permiso::where('nombre', 'inventario.productos.ver')->firstOrFail();
    $vendedor->permisos()->attach($permVer->id);

    $this->actingAs($vendedor)
        ->get(route('inventario.productos.plantilla'))
        ->assertStatus(403);

    Livewire::actingAs($vendedor)
        ->test(Productos::class)
        ->assertDontSee('Carga Masiva')
        ->call('abrirModalCargaMasiva')
        ->assertStatus(403);
});

test('admin and authorized user can download valid xlsx template without siat, barcode or branch columns', function () {
    $service = app(ProductosCargaMasivaService::class);
    $spreadsheet = $service->generarPlantillaExcel($this->admin);

    expect($spreadsheet->getSheetCount())->toBe(2)
        ->and($spreadsheet->getSheet(0)->getTitle())->toBe('Carga_Productos_Lotes')
        ->and($spreadsheet->getSheet(1)->getTitle())->toBe('Instrucciones_y_Catalogos');

    $headers = $spreadsheet->getSheet(0)->rangeToArray('A2:T2')[0];
    $headersText = implode(' | ', $headers);
    $headersLower = mb_strtolower($headersText);

    expect($headers)->toHaveCount(20)
        ->and($headersText)->toContain('Nombre Comercial *')
        ->and($headersText)->toContain('Precio Compra (Bs.) *')
        ->and($headersText)->toContain('Precio Venta (Bs.) *')
        ->and($headersText)->toContain('N° de Lote Físico')
        ->and($headersText)->toContain('Fecha Vencimiento (AAAA-MM-DD)')
        ->and($headersText)->toContain('Stock Inicial (Cantidad)')
        ->and($headersLower)->not->toContain('sin')
        ->and($headersLower)->not->toContain('siat')
        ->and($headersLower)->not->toContain('barras')
        ->and($headersLower)->not->toContain('sucursal');

    $response = $this->actingAs($this->admin)
        ->get(route('inventario.productos.plantilla'));

    $response->assertStatus(200);
    expect($response->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('can bulk import products and initial lots from excel file via livewire using modal branch selection and record kardex movements', function () {
    $service = app(ProductosCargaMasivaService::class);
    $spreadsheet = $service->generarPlantillaExcel($this->admin);
    $sheet = $spreadsheet->getSheet(0);

    $fechaFutura1 = now()->addMonths(10)->format('Y-m-d');
    $fechaFutura2 = now()->addMonths(18)->format('Y-m-d');

    // Fila 3: Producto nuevo + lote explícito con stock 50 (20 columnas: sin código de barras ni sucursal)
    $sheet->fromArray([
        'Ibuprofeno Forte 600mg',
        'MED-EXCEL-01',
        'Ibuprofeno',
        'Laboratorios Bagó',
        'Ibuprofeno 600mg por comprimido',
        'Analgésico antiinflamatorio',
        'Caja x 30',
        '600 mg',
        'COMPRIMIDO',
        30,
        12.50,
        22.00,
        15,
        'Estante A-1',
        'SI',
        'LOT-EXC-001',
        $fechaFutura1,
        50,
        10,
        'ACTIVO',
    ], null, 'A3');

    // Fila 4: Mismo código MED-EXCEL-01 con segundo lote (lote autogenerado, stock 30)
    $sheet->fromArray([
        'Ibuprofeno Forte 600mg',
        'MED-EXCEL-01',
        'Ibuprofeno',
        'Laboratorios Bagó',
        '',
        '',
        '',
        '',
        '',
        '',
        13.00,
        24.00,
        '',
        'Estante A-1',
        'SI',
        '',
        $fechaFutura2,
        30,
        5,
        'ACTIVO',
    ], null, 'A4');

    // Fila 5: Producto nuevo sin código (autogenerado) y sin stock inicial (solo ficha en catálogo)
    $sheet->fromArray([
        'Vitamina D3 1000UI',
        '',
        'Colecalciferol',
        '',
        'Vitamina D3 1000UI',
        'Suplemento vitamínico',
        'Frasco x 60',
        '1000 UI',
        'CAPSULA',
        60,
        25.00,
        40.00,
        8,
        'Vitrina 2',
        'NO',
        '',
        '',
        0,
        '',
        '',
    ], null, 'A5');

    $tmpPath = tempnam(sys_get_temp_dir(), 'carga_masiva_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath);
    $xlsxContents = (string) file_get_contents($tmpPath);
    @unlink($tmpPath);

    $uploadedFile = UploadedFile::fake()->createWithContent('productos_carga.xlsx', $xlsxContents);

    // Admin elige Sucursal Sur en el modal y todos los lotes importados van a esa sucursal
    Livewire::actingAs($this->admin)
        ->test(Productos::class)
        ->call('abrirModalCargaMasiva')
        ->assertSet('showCargaMasivaModal', true)
        ->set('sucursalCargaMasivaId', $this->sucursal2->id)
        ->set('archivoCargaMasiva', $uploadedFile)
        ->call('procesarCargaMasiva')
        ->assertSet('erroresCargaMasiva', [])
        ->assertSet('resumenCargaMasiva.productos_creados', 2)
        ->assertSet('resumenCargaMasiva.productos_actualizados', 1)
        ->assertSet('resumenCargaMasiva.lotes_creados', 2)
        ->assertSet('resumenCargaMasiva.total_unidades', 80.0);

    // Verificar Producto 1 reutilizado y actualizado con últimos precios
    $prod1 = Producto::where('codigo', 'MED-EXCEL-01')->first();
    expect($prod1)->not->toBeNull()
        ->and($prod1->proveedor_id)->toBe($this->proveedor->id)
        ->and((bool) $prod1->requiere_receta)->toBeTrue()
        ->and((float) $prod1->precio_compra)->toBe(13.0)
        ->and((float) $prod1->precio_venta)->toBe(24.0);

    // Verificar 2 lotes creados en Sucursal Sur (elegida en el modal) + 2 movimientos en Kardex
    $lotesProd1 = Lote::where('producto_id', $prod1->id)->orderBy('id')->get();
    expect($lotesProd1)->toHaveCount(2)
        ->and($lotesProd1[0]->numero_lote)->toBe('LOT-EXC-001')
        ->and($lotesProd1[0]->sucursal_id)->toBe($this->sucursal2->id)
        ->and((float) $lotesProd1[0]->stock_actual)->toBe(50.0)
        ->and($lotesProd1[1]->numero_lote)->toStartWith('LOT-')
        ->and($lotesProd1[1]->sucursal_id)->toBe($this->sucursal2->id)
        ->and((float) $lotesProd1[1]->stock_actual)->toBe(30.0);

    expect(Movimiento::where('producto_id', $prod1->id)->where('tipo_movimiento', 'INGRESO_INICIAL')->count())->toBe(2);

    // Verificar Producto 2 sin lote inicial y código autogenerado
    $prod2 = Producto::where('nombre', 'Vitamina D3 1000UI')->first();
    expect($prod2)->not->toBeNull()
        ->and($prod2->codigo)->toStartWith('MED-')
        ->and(Lote::where('producto_id', $prod2->id)->count())->toBe(0);
});

test('bulk import rejects invalid or expired rows atomically without inserting partial records', function () {
    $service = app(ProductosCargaMasivaService::class);
    $spreadsheet = $service->generarPlantillaExcel($this->admin);
    $sheet = $spreadsheet->getSheet(0);

    // Fila 3 válida
    $sheet->fromArray([
        'Producto Valido Temporal',
        'MED-OK-01',
        '', '', '', '', '', '', '', '',
        10, 15, 5, '', 'NO',
        'LOT-OK-01', now()->addYear()->format('Y-m-d'), 20, 5, 'ACTIVO',
    ], null, 'A3');

    // Fila 4 inválida: fecha vencida (ayer)
    $sheet->fromArray([
        'Producto Vencido',
        'MED-BAD-01',
        '', '', '', '', '', '', '', '',
        10, 15, 5, '', 'NO',
        'LOT-BAD-01', now()->subDay()->format('Y-m-d'), 10, 5, 'ACTIVO',
    ], null, 'A4');

    $tmpPath = tempnam(sys_get_temp_dir(), 'carga_err_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath);

    $resultado = $service->procesarArchivoExcel($tmpPath, $this->admin, $this->sucursal1->id);
    @unlink($tmpPath);

    expect($resultado['success'])->toBeFalse()
        ->and($resultado['errores'])->not->toBeEmpty()
        ->and($resultado['errores'][0])->toContain('Fila 4')
        ->and(Producto::where('codigo', 'MED-OK-01')->exists())->toBeFalse()
        ->and(Lote::where('numero_lote', 'LOT-OK-01')->exists())->toBeFalse();
});

test('non-admin user with carga-masiva but without branch filter imports lots strictly into assigned branch', function () {
    $rol = Rol::firstOrCreate(['nombre' => 'FARMACEUTICO']);
    $usuario = User::factory()->create([
        'rol_id' => $rol->id,
        'punto_venta_id' => $this->pv1->id,
    ]);
    $permisos = Permiso::whereIn('nombre', [
        'inventario.productos.ver',
        'inventario.productos.carga-masiva',
    ])->pluck('id')->toArray();
    $usuario->permisos()->sync($permisos);

    $service = app(ProductosCargaMasivaService::class);
    $spreadsheet = $service->generarPlantillaExcel($usuario);
    $sheet = $spreadsheet->getSheet(0);

    $sheet->fromArray([
        'Omeprazol 20mg Restringido',
        'MED-REST-01',
        '', '', '', '', '', '', '', '',
        5, 10, 5, '', 'NO',
        'LOT-REST-01', now()->addMonths(8)->format('Y-m-d'), 25, 5, 'ACTIVO',
    ], null, 'A3');

    $tmpPath = tempnam(sys_get_temp_dir(), 'carga_suc_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath);
    $xlsxContents = (string) file_get_contents($tmpPath);
    @unlink($tmpPath);

    $uploadedFile = UploadedFile::fake()->createWithContent('productos_restringido.xlsx', $xlsxContents);

    // Aunque intente cambiar sucursalCargaMasivaId a sucursal2, se fuerza su sucursal asignada (sucursal1)
    Livewire::actingAs($usuario)
        ->test(Productos::class)
        ->call('abrirModalCargaMasiva')
        ->assertSet('sucursalCargaMasivaId', $this->sucursal1->id)
        ->set('sucursalCargaMasivaId', $this->sucursal2->id)
        ->assertSet('sucursalCargaMasivaId', $this->sucursal1->id)
        ->set('archivoCargaMasiva', $uploadedFile)
        ->call('procesarCargaMasiva')
        ->assertSet('erroresCargaMasiva', []);

    $lote = Lote::where('numero_lote', 'LOT-REST-01')->firstOrFail();
    expect($lote->sucursal_id)->toBe($this->sucursal1->id);
});

test('non-admin user with carga-masiva and branch filter permission can select target branch in modal', function () {
    $rol = Rol::firstOrCreate(['nombre' => 'SUPERVISOR']);
    $supervisor = User::factory()->create([
        'rol_id' => $rol->id,
        'punto_venta_id' => $this->pv1->id,
    ]);
    $permisos = Permiso::whereIn('nombre', [
        'inventario.productos.ver',
        'inventario.productos.carga-masiva',
        'administracion.sucursales.filtrar',
    ])->pluck('id')->toArray();
    $supervisor->permisos()->sync($permisos);

    $service = app(ProductosCargaMasivaService::class);
    $spreadsheet = $service->generarPlantillaExcel($supervisor);
    $sheet = $spreadsheet->getSheet(0);

    $sheet->fromArray([
        'Losartán 50mg Supervisor',
        'MED-SUP-01',
        '', '', '', '', '', '', '', '',
        8, 16, 5, '', 'NO',
        'LOT-SUP-01', now()->addMonths(10)->format('Y-m-d'), 40, 5, 'ACTIVO',
    ], null, 'A3');

    $tmpPath = tempnam(sys_get_temp_dir(), 'carga_sup_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath);
    $xlsxContents = (string) file_get_contents($tmpPath);
    @unlink($tmpPath);

    $uploadedFile = UploadedFile::fake()->createWithContent('productos_supervisor.xlsx', $xlsxContents);

    Livewire::actingAs($supervisor)
        ->test(Productos::class)
        ->call('abrirModalCargaMasiva')
        ->set('sucursalCargaMasivaId', $this->sucursal2->id)
        ->assertSet('sucursalCargaMasivaId', $this->sucursal2->id)
        ->set('archivoCargaMasiva', $uploadedFile)
        ->call('procesarCargaMasiva')
        ->assertSet('erroresCargaMasiva', []);

    $lote = Lote::where('numero_lote', 'LOT-SUP-01')->firstOrFail();
    expect($lote->sucursal_id)->toBe($this->sucursal2->id);
});
