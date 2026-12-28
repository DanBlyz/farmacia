<?php

namespace App\Http\Controllers;

use App\Services\ProductosCargaMasivaService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductoImportController extends Controller
{
    public function __construct(public ProductosCargaMasivaService $cargaMasivaService) {}

    /**
     * Descarga la plantilla Excel (.xlsx) para la carga masiva de medicamentos y lotes.
     */
    public function descargarPlantilla(Request $request): StreamedResponse
    {
        abort_if(
            ! $request->user()?->tienePermiso('inventario.productos.carga-masiva'),
            403,
            'No tiene permiso para descargar la plantilla de carga masiva.'
        );

        $spreadsheet = $this->cargaMasivaService->generarPlantillaExcel($request->user());
        $fileName = 'plantilla_carga_masiva_productos_lotes_'.now()->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
