<?php

use App\Http\Controllers\FacturaImpresionController;
use App\Http\Controllers\ProductoImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportePdfController;
use App\Livewire\Administracion\Clientes;
use App\Livewire\Administracion\Proveedores;
use App\Livewire\Administracion\Roles;
use App\Livewire\Administracion\Sucursales;
use App\Livewire\Administracion\Usuarios;
use App\Livewire\Cajas\ControlCajas;
use App\Livewire\Dashboard;
use App\Livewire\Inventario\Kardex;
use App\Livewire\Inventario\Lotes;
use App\Livewire\Inventario\Productos;
use App\Livewire\Reportes\ReportesIndex;
use App\Livewire\Sincronizacion\Catalogos;
use App\Livewire\Sincronizacion\EventosSignificativos;
use App\Livewire\Ventas\HistorialVentas;
use App\Livewire\Ventas\Pos;
use App\Livewire\Ventas\PosRecibo;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Módulos del Sistema
    Route::prefix('administracion')->as('administracion.')->group(function () {
        Route::get('/sucursales', Sucursales::class)->middleware('permiso:administracion.sucursales.ver')->name('sucursales');
        Route::get('/usuarios', Usuarios::class)->middleware('permiso:administracion.usuarios.ver')->name('usuarios');
        Route::get('/roles', Roles::class)->middleware('permiso:administracion.roles.ver')->name('roles');
        Route::get('/clientes', Clientes::class)->middleware('permiso:administracion.clientes.ver')->name('clientes');
        Route::get('/proveedores', Proveedores::class)->middleware('permiso:administracion.proveedores.ver')->name('proveedores');
    });

    Route::prefix('sincronizacion')->as('sincronizacion.')->group(function () {
        Route::get('/catalogos', Catalogos::class)->middleware('permiso:sincronizacion.catalogos.ver')->name('catalogos');
        Route::get('/eventos-significativos', EventosSignificativos::class)->middleware('permiso:sincronizacion.eventos.ver')->name('eventos');
    });

    Route::prefix('inventario')->as('inventario.')->group(function () {
        Route::get('/productos', Productos::class)->middleware('permiso:inventario.productos.ver')->name('productos');
        Route::get('/productos/plantilla-carga-masiva', [ProductoImportController::class, 'descargarPlantilla'])
            ->middleware('permiso:inventario.productos.carga-masiva')
            ->name('productos.plantilla');
        Route::get('/lotes', Lotes::class)->middleware('permiso:inventario.lotes.ver')->name('lotes');
        Route::get('/kardex', Kardex::class)->middleware('permiso:inventario.kardex.ver')->name('kardex');
    });

    Route::prefix('cajas')->as('cajas.')->group(function () {
        Route::get('/control', ControlCajas::class)->middleware('permiso:cajas.control.ver')->name('control');
    });

    Route::prefix('ventas')->as('ventas.')->group(function () {
        Route::get('/pos', Pos::class)->middleware('permiso:ventas.pos.ver')->name('pos');
        Route::get('/recibos', PosRecibo::class)->middleware('permiso:ventas.recibos.ver')->name('recibos');
        Route::get('/historial', HistorialVentas::class)->middleware('permiso:ventas.facturas.ver')->name('historial');
        Route::get('/factura/{factura}/imprimir', [FacturaImpresionController::class, 'imprimirTicket'])
            ->middleware('permiso:ventas.facturas.imprimir')
            ->name('factura.imprimir');
        Route::get('/recibo/{factura}/imprimir', [FacturaImpresionController::class, 'imprimirRecibo'])
            ->middleware('permiso:ventas.recibos.ver')
            ->name('recibo.imprimir');
    });

    Route::prefix('reportes')->as('reportes.')->group(function () {
        Route::get('/', ReportesIndex::class)->name('index');
        Route::get('/inventario/pdf', [ReportePdfController::class, 'inventarioPdf'])->name('inventario.pdf');
        Route::get('/utilidades/pdf', [ReportePdfController::class, 'utilidadesPdf'])->name('utilidades.pdf');
        Route::get('/cajas/pdf', [ReportePdfController::class, 'cajasPdf'])->name('cajas.pdf');
        Route::get('/clientes/pdf', [ReportePdfController::class, 'clientesPdf'])->name('clientes.pdf');
        Route::get('/balance/pdf', [ReportePdfController::class, 'balancePdf'])->name('balance.pdf');
    });
});

require __DIR__.'/auth.php';
