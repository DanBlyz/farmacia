<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductosCargaMasivaService
{
    /**
     * Definición oficial de columnas de la plantilla Excel (Ficha Producto sin SIAT + Lote Inicial).
     *
     * @return array<int, array{key: string, label: string, group: string, width: int, required: bool}>
     */
    public function obtenerColumnasPlantilla(): array
    {
        return [
            // Bloque A: Nuevo Medicamento (excluyendo Homologación SIAT y Código de Barras)
            ['key' => 'nombre', 'label' => 'Nombre Comercial *', 'group' => 'producto', 'width' => 30, 'required' => true],
            ['key' => 'codigo', 'label' => 'Código Interno', 'group' => 'producto', 'width' => 16, 'required' => false],
            ['key' => 'principio_activo', 'label' => 'Principio Activo (DCI)', 'group' => 'producto', 'width' => 24, 'required' => false],
            ['key' => 'proveedor', 'label' => 'Proveedor / Laboratorio', 'group' => 'producto', 'width' => 24, 'required' => false],
            ['key' => 'composicion', 'label' => 'Composición Farmacológica', 'group' => 'producto', 'width' => 30, 'required' => false],
            ['key' => 'accion_terapeutica', 'label' => 'Acción Terapéutica', 'group' => 'producto', 'width' => 24, 'required' => false],
            ['key' => 'presentacion', 'label' => 'Presentación Comercial', 'group' => 'producto', 'width' => 20, 'required' => false],
            ['key' => 'gramaje', 'label' => 'Concentración / Gramaje', 'group' => 'producto', 'width' => 18, 'required' => false],
            ['key' => 'unidad', 'label' => 'Unidad Dispensación', 'group' => 'producto', 'width' => 18, 'required' => false],
            ['key' => 'unidades_por_caja', 'label' => 'Unidades por Empaque', 'group' => 'producto', 'width' => 18, 'required' => false],
            ['key' => 'precio_compra', 'label' => 'Precio Compra (Bs.) *', 'group' => 'producto', 'width' => 18, 'required' => true],
            ['key' => 'precio_venta', 'label' => 'Precio Venta (Bs.) *', 'group' => 'producto', 'width' => 18, 'required' => true],
            ['key' => 'minimo_stock', 'label' => 'Stock Mínimo Alerta', 'group' => 'producto', 'width' => 18, 'required' => false],
            ['key' => 'ubicacion_estante', 'label' => 'Ubicación / Estante', 'group' => 'producto', 'width' => 20, 'required' => false],
            ['key' => 'requiere_receta', 'label' => 'Requiere Receta (SI/NO)', 'group' => 'producto', 'width' => 18, 'required' => false],

            // Bloque B: Nuevo Lote Físico y Existencia Inicial (la sucursal se elige en el modal)
            ['key' => 'numero_lote', 'label' => 'N° de Lote Físico', 'group' => 'lote', 'width' => 20, 'required' => false],
            ['key' => 'fecha_vencimiento', 'label' => 'Fecha Vencimiento (AAAA-MM-DD)', 'group' => 'lote', 'width' => 26, 'required' => false],
            ['key' => 'stock_actual', 'label' => 'Stock Inicial (Cantidad)', 'group' => 'lote', 'width' => 20, 'required' => false],
            ['key' => 'stock_minimo_alerta_lote', 'label' => 'Stock Mínimo Lote', 'group' => 'lote', 'width' => 18, 'required' => false],
            ['key' => 'estado_lote', 'label' => 'Estado Lote (ACTIVO/BLOQUEADO)', 'group' => 'lote', 'width' => 24, 'required' => false],
        ];
    }

    /**
     * Genera la plantilla Excel (.xlsx) lista para descargar y completar con productos y lotes.
     */
    public function generarPlantillaExcel(User $user): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Carga_Productos_Lotes');

        $columnas = $this->obtenerColumnasPlantilla();
        $totalCols = count($columnas);

        // 1. Fila 1: Banner de Agrupación (Medicamento vs Lote)
        $sheet->mergeCells('A1:O1');
        $sheet->setCellValue('A1', 'DATOS DEL MEDICAMENTO (CATÁLOGO - SIN HOMOLOGACIÓN SIAT)');
        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells('P1:T1');
        $sheet->setCellValue('P1', 'DATOS DEL LOTE FÍSICO Y STOCK INICIAL');
        $sheet->getStyle('P1:T1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '047857']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        // 2. Fila 2: Encabezados de Columnas
        foreach ($columnas as $idx => $col) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($colLetter.'2', $col['label']);
            $sheet->getColumnDimension($colLetter)->setWidth($col['width']);

            $bgColor = $col['group'] === 'producto' ? '0D9488' : '059669';
            $sheet->getStyle($colLetter.'2')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgColor]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']],
                ],
            ]);
        }
        $sheet->getRowDimension(2)->setRowHeight(30);

        // Congelar las 2 primeras filas para comodidad al escribir muchos ítems
        $sheet->freezePane('A3');

        // Formatos de celda y validaciones desplegables en filas 3 a 500
        $sheet->getStyle('J3:J500')->getNumberFormat()->setFormatCode('0');
        $sheet->getStyle('K3:L500')->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle('M3:M500')->getNumberFormat()->setFormatCode('0');
        $sheet->getStyle('Q3:Q500')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('R3:S500')->getNumberFormat()->setFormatCode('0');

        // Bordes suaves para filas guía iniciales (filas 3 a 30)
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);
        $sheet->getStyle("A3:{$lastColLetter}30")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
            ],
        ]);

        // Validación desplegable: Requiere Receta (SI / NO) en columna O
        $this->aplicarListaDesplegable($sheet, 'O3:O500', '"SI,NO"');

        // Validación desplegable: Estado Lote (ACTIVO / BLOQUEADO) en columna T
        $this->aplicarListaDesplegable($sheet, 'T3:T500', '"ACTIVO,BLOQUEADO"');

        // 3. Hoja 2: Instrucciones, Ejemplo y Catálogo de Proveedores
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Instrucciones_y_Catalogos');

        $refSheet->setCellValue('A1', 'GUÍA DE USO PARA CARGA MASIVA DE MEDICAMENTOS Y LOTES');
        $refSheet->mergeCells('A1:G1');
        $refSheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 12],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $refSheet->getRowDimension(1)->setRowHeight(26);

        $instrucciones = [
            '1. Complete sus productos en la hoja "Carga_Productos_Lotes" a partir de la fila 3 (no modifique las filas 1 y 2).',
            '2. Campos obligatorios del medicamento: Nombre Comercial, Precio Compra (Bs.) y Precio Venta (Bs.).',
            '3. Si deja el "Código Interno" vacío, el sistema generará un código correlativo automáticamente (MED-0000X).',
            '4. Si ingresa un "Código Interno" que ya existe en el catálogo, el producto se reutilizará y se le agregará el lote indicado.',
            '5. Para cargar existencias de lote: ingrese "Stock Inicial (Cantidad)" mayor a 0 y "Fecha Vencimiento" futura (AAAA-MM-DD). Si deja el "N° de Lote Físico" vacío, se autogenerará.',
            '6. Si deja "Stock Inicial (Cantidad)" vacío o en 0, el sistema registrará únicamente la ficha del medicamento sin crear lote.',
            '7. En "Proveedor / Laboratorio" puede escribir el Nombre exacto o el ID listado en la tabla inferior.',
            '8. La sucursal destino de los lotes se selecciona en el modal al subir este archivo (si no tiene permiso para filtrar sucursales, se asignará automáticamente a su sucursal).',
            '9. La homologación SIAT (Código Producto SIN y Unidad de Medida SIN) no se incluye en este Excel y puede asignarse posteriormente.',
        ];

        $fila = 3;
        foreach ($instrucciones as $texto) {
            $refSheet->setCellValue('A'.$fila, $texto);
            $refSheet->mergeCells("A{$fila}:G{$fila}");
            $refSheet->getStyle("A{$fila}")->getFont()->setSize(10);
            $fila++;
        }

        // Fila de Ejemplo Ilustrativo en la hoja de instrucciones
        $fila += 1;
        $refSheet->setCellValue('A'.$fila, 'EJEMPLO DE LLENADO (REFERENCIA):');
        $refSheet->getStyle('A'.$fila)->getFont()->setBold(true)->setColor(new Color('0F766E'));
        $fila++;

        $ejemploHeaders = ['Nombre Comercial *', 'Código Interno', 'Principio Activo', 'Precio Compra *', 'Precio Venta *', 'Fecha Vencimiento', 'Stock Inicial'];
        $ejemploValores = ['Paracetamol 500mg', 'MED-00100', 'Paracetamol', 4.50, 8.00, now()->addYear()->format('Y-m-d'), 100];
        foreach ($ejemploHeaders as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $refSheet->setCellValue($col.$fila, $h);
            $refSheet->getStyle($col.$fila)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D9488']],
            ]);
            $refSheet->setCellValue($col.($fila + 1), $ejemploValores[$i]);
            $refSheet->getStyle($col.($fila + 1))->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0FDFA']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '99F6E4']]],
            ]);
        }

        // Tabla de Proveedores Disponibles
        $fila += 4;
        $refSheet->setCellValue('A'.$fila, 'PROVEEDORES / LABORATORIOS REGISTRADOS');
        $refSheet->mergeCells("A{$fila}:C{$fila}");
        $refSheet->getStyle("A{$fila}:C{$fila}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
        ]);
        $fila++;
        $refSheet->setCellValue('A'.$fila, 'ID');
        $refSheet->setCellValue('B'.$fila, 'Nombre');
        $refSheet->setCellValue('C'.$fila, 'Razón Social');
        $refSheet->getStyle("A{$fila}:C{$fila}")->getFont()->setBold(true);
        $fila++;

        $proveedores = Proveedor::orderBy('nombre', 'asc')->get();
        $filaProvInicio = $fila;
        foreach ($proveedores as $prov) {
            $refSheet->setCellValue('A'.$fila, $prov->id);
            $refSheet->setCellValue('B'.$fila, $prov->nombre);
            $refSheet->setCellValue('C'.$fila, $prov->razon_social ?? $prov->nombre);
            $fila++;
        }
        $filaProvFin = max($filaProvInicio, $fila - 1);

        if ($proveedores->isNotEmpty()) {
            $this->aplicarListaDesplegable($sheet, 'D3:D500', "=Instrucciones_y_Catalogos!\$B\${$filaProvInicio}:\$B\${$filaProvFin}");
        }

        foreach (['A' => 14, 'B' => 28, 'C' => 34, 'D' => 18, 'E' => 18, 'F' => 22, 'G' => 18] as $col => $w) {
            $refSheet->getColumnDimension($col)->setWidth($w);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Valida y procesa el archivo Excel/CSV de carga masiva de productos y lotes.
     *
     * @return array{
     *     success: bool,
     *     errores: array<int, string>,
     *     productos_creados: int,
     *     productos_actualizados: int,
     *     lotes_creados: int,
     *     total_unidades: float,
     *     total_filas: int
     * }
     */
    public function procesarArchivoExcel(string $rutaArchivo, User $user, ?int $sucursalPorDefectoId = null): array
    {
        $spreadsheet = IOFactory::load($rutaArchivo);
        $sheet = $spreadsheet->getSheet(0);
        $rows = $sheet->toArray(null, true, false, false);

        if (empty($rows)) {
            return $this->respuestaError(['El archivo Excel se encuentra vacío.']);
        }

        // Detectar fila de encabezados (fila 2 en la plantilla oficial, o fila 1 si es una hoja simple)
        [$headerRowIndex, $columnMap] = $this->detectarMapaColumnas($rows);

        if ($columnMap === null) {
            return $this->respuestaError([
                'No se reconocieron las columnas esperadas. Descargue y utilice la plantilla oficial de Carga Masiva.',
            ]);
        }

        // Pre-cargar catálogos en memoria para resolución rápida
        $proveedores = Proveedor::all();
        $sucursales = Sucursal::orderBy('codigo_sucursal', 'asc')->get();
        $puedeFiltrarSucursales = $user->puedeFiltrarSucursales();
        $sucursalAsignadaId = $user->sucursalAsignadaId();

        // La sucursal destino se determina siempre desde el modal (o la asignada si no tiene permiso de filtro)
        $sucursalDestinoFinalId = $puedeFiltrarSucursales
            ? ($sucursalPorDefectoId !== null
                ? $sucursales->firstWhere('id', $sucursalPorDefectoId)?->id
                : ($sucursalAsignadaId ?? $sucursales->first()?->id))
            : $sucursalAsignadaId;

        $filasValidadas = [];
        $errores = [];
        $hoy = Carbon::today();

        for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $numeroFilaExcel = $i + 1;

            // Omitir filas completamente vacías
            if ($this->esFilaVacia($row)) {
                continue;
            }

            $nombre = $this->leerTexto($row, $columnMap, 'nombre');
            $codigo = $this->leerTexto($row, $columnMap, 'codigo');
            $principioActivo = $this->leerTexto($row, $columnMap, 'principio_activo');
            $proveedorRaw = $this->leerTexto($row, $columnMap, 'proveedor');
            $composicion = $this->leerTexto($row, $columnMap, 'composicion');
            $accionTerapeutica = $this->leerTexto($row, $columnMap, 'accion_terapeutica');
            $presentacion = $this->leerTexto($row, $columnMap, 'presentacion');
            $gramaje = $this->leerTexto($row, $columnMap, 'gramaje');
            $unidad = $this->leerTexto($row, $columnMap, 'unidad') ?: 'UNIDAD';
            $unidadesPorCajaRaw = $this->leerValorCrudo($row, $columnMap, 'unidades_por_caja');
            $precioCompraRaw = $this->leerValorCrudo($row, $columnMap, 'precio_compra');
            $precioVentaRaw = $this->leerValorCrudo($row, $columnMap, 'precio_venta');
            $minimoStockRaw = $this->leerValorCrudo($row, $columnMap, 'minimo_stock');
            $ubicacionEstante = $this->leerTexto($row, $columnMap, 'ubicacion_estante');
            $requiereRecetaRaw = $this->leerTexto($row, $columnMap, 'requiere_receta');

            // Datos de lote
            $numeroLote = $this->leerTexto($row, $columnMap, 'numero_lote');
            $fechaVencRaw = $this->leerValorCrudo($row, $columnMap, 'fecha_vencimiento');
            $stockActualRaw = $this->leerValorCrudo($row, $columnMap, 'stock_actual');
            $stockMinLoteRaw = $this->leerValorCrudo($row, $columnMap, 'stock_minimo_alerta_lote');
            $estadoLoteRaw = strtoupper($this->leerTexto($row, $columnMap, 'estado_lote') ?: 'ACTIVO');

            $erroresFila = [];

            if ($nombre === '') {
                $erroresFila[] = 'El campo "Nombre Comercial" es obligatorio.';
            }

            $precioCompra = $this->parsearNumero($precioCompraRaw);
            if ($precioCompra === null || $precioCompra < 0) {
                $erroresFila[] = 'El "Precio Compra" es obligatorio y debe ser un número mayor o igual a 0.';
            }

            $precioVenta = $this->parsearNumero($precioVentaRaw);
            if ($precioVenta === null || $precioVenta < 0) {
                $erroresFila[] = 'El "Precio Venta" es obligatorio y debe ser un número mayor o igual a 0.';
            }

            $unidadesPorCaja = ($unidadesPorCajaRaw === null || trim((string) $unidadesPorCajaRaw) === '')
                ? 1
                : (int) $this->parsearNumero($unidadesPorCajaRaw);
            if ($unidadesPorCaja < 1) {
                $erroresFila[] = '"Unidades por Empaque" debe ser un entero mayor o igual a 1.';
            }

            $minimoStock = ($minimoStockRaw === null || trim((string) $minimoStockRaw) === '')
                ? 10.0
                : $this->parsearNumero($minimoStockRaw);
            if ($minimoStock === null || $minimoStock < 0) {
                $erroresFila[] = '"Stock Mínimo Alerta" debe ser un número mayor o igual a 0.';
            }

            // Resolver proveedor si fue indicado
            $proveedorId = null;
            if ($proveedorRaw !== '') {
                $proveedorId = $this->resolverProveedorId($proveedorRaw, $proveedores);
                if ($proveedorId === null) {
                    $erroresFila[] = "No se encontró el proveedor/laboratorio \"{$proveedorRaw}\". Revise la hoja de catálogos.";
                }
            }

            // Evaluar si se crea lote inicial en esta fila
            $stockActual = ($stockActualRaw === null || trim((string) $stockActualRaw) === '')
                ? 0.0
                : $this->parsearNumero($stockActualRaw);

            if ($stockActual === null || $stockActual < 0) {
                $erroresFila[] = '"Stock Inicial (Cantidad)" debe ser un número mayor o igual a 0.';
                $stockActual = 0.0;
            }

            $crearLote = $stockActual > 0;
            $fechaVencimiento = null;
            $sucursalId = null;
            $stockMinimoLote = $minimoStock ?? 10.0;

            if ($crearLote) {
                $fechaVencimiento = $this->parsearFecha($fechaVencRaw);
                if ($fechaVencimiento === null) {
                    $erroresFila[] = 'La "Fecha Vencimiento" es obligatoria cuando hay stock inicial (formato AAAA-MM-DD).';
                } elseif ($fechaVencimiento->lte($hoy)) {
                    $erroresFila[] = "La fecha de vencimiento ({$fechaVencimiento->format('Y-m-d')}) debe ser posterior al día de hoy (no se permiten productos vencidos).";
                }

                if (! in_array($estadoLoteRaw, ['ACTIVO', 'BLOQUEADO'], true)) {
                    $erroresFila[] = "El estado de lote \"{$estadoLoteRaw}\" no es válido (use ACTIVO o BLOQUEADO).";
                }

                if ($stockMinLoteRaw !== null && trim((string) $stockMinLoteRaw) !== '') {
                    $parsedMinLote = $this->parsearNumero($stockMinLoteRaw);
                    if ($parsedMinLote === null || $parsedMinLote < 0) {
                        $erroresFila[] = '"Stock Mínimo Lote" debe ser un número mayor o igual a 0.';
                    } else {
                        $stockMinimoLote = $parsedMinLote;
                    }
                }

                $sucursalId = $sucursalDestinoFinalId;
                if (! $sucursalId) {
                    $erroresFila[] = $puedeFiltrarSucursales
                        ? 'Debe seleccionar una sucursal destino válida antes de importar los lotes.'
                        : 'Su usuario no tiene una sucursal asignada para registrar lotes.';
                }
            }

            if (! empty($erroresFila)) {
                $errores[] = "Fila {$numeroFilaExcel}: ".implode(' ', $erroresFila);

                continue;
            }

            $requiereReceta = in_array(strtoupper(trim($requiereRecetaRaw)), ['SI', 'SÍ', '1', 'TRUE', 'YES', 'X'], true);

            $filasValidadas[] = [
                'nombre' => $nombre,
                'codigo' => $codigo,
                'principio_activo' => $principioActivo !== '' ? $principioActivo : null,
                'proveedor_id' => $proveedorId,
                'composicion' => $composicion !== '' ? $composicion : null,
                'accion_terapeutica' => $accionTerapeutica !== '' ? $accionTerapeutica : null,
                'presentacion' => $presentacion !== '' ? $presentacion : null,
                'gramaje' => $gramaje !== '' ? $gramaje : null,
                'unidad' => $unidad,
                'unidades_por_caja' => $unidadesPorCaja,
                'precio_compra' => (float) $precioCompra,
                'precio_venta' => (float) $precioVenta,
                'minimo_stock' => (float) $minimoStock,
                'ubicacion_estante' => $ubicacionEstante !== '' ? $ubicacionEstante : null,
                'requiere_receta' => $requiereReceta,
                'crear_lote' => $crearLote,
                'sucursal_id' => $sucursalId,
                'numero_lote' => $numeroLote,
                'fecha_vencimiento' => $fechaVencimiento?->format('Y-m-d'),
                'stock_actual' => (float) $stockActual,
                'stock_minimo_alerta_lote' => (float) $stockMinimoLote,
                'estado_lote' => $estadoLoteRaw,
            ];
        }

        if (! empty($errores)) {
            return $this->respuestaError($errores);
        }

        if (empty($filasValidadas)) {
            return $this->respuestaError(['No se encontraron filas con datos para importar en el archivo.']);
        }

        $productosCreados = 0;
        $productosActualizados = 0;
        $lotesCreados = 0;
        $totalUnidades = 0.0;

        DB::transaction(function () use (
            $filasValidadas,
            $user,
            &$productosCreados,
            &$productosActualizados,
            &$lotesCreados,
            &$totalUnidades
        ) {
            $ultimoProdId = (int) Producto::withTrashed()->max('id');
            $ultimoLoteId = (int) Lote::withTrashed()->max('id');
            $productosCachePorCodigo = [];

            foreach ($filasValidadas as $fila) {
                $producto = null;

                if ($fila['codigo'] !== '') {
                    $codigoKey = strtoupper($fila['codigo']);
                    if (isset($productosCachePorCodigo[$codigoKey])) {
                        $producto = $productosCachePorCodigo[$codigoKey];
                    } else {
                        $producto = Producto::where('codigo', $fila['codigo'])->first();
                    }
                }

                if ($producto) {
                    $producto->update([
                        'precio_compra' => $fila['precio_compra'],
                        'precio_venta' => $fila['precio_venta'],
                        'usuario_modificador_id' => $user->id,
                    ]);
                    $productosActualizados++;
                } else {
                    $codigoFinal = $fila['codigo'];
                    if ($codigoFinal === '') {
                        do {
                            $ultimoProdId++;
                            $codigoFinal = 'MED-'.str_pad((string) $ultimoProdId, 5, '0', STR_PAD_LEFT);
                        } while (Producto::withTrashed()->where('codigo', $codigoFinal)->exists());
                    }

                    $producto = Producto::create([
                        'usuario_creador_id' => $user->id,
                        'usuario_modificador_id' => $user->id,
                        'proveedor_id' => $fila['proveedor_id'],
                        'nombre' => $fila['nombre'],
                        'codigo' => $codigoFinal,
                        'principio_activo' => $fila['principio_activo'],
                        'gramaje' => $fila['gramaje'],
                        'unidad' => $fila['unidad'],
                        'presentacion' => $fila['presentacion'],
                        'composicion' => $fila['composicion'],
                        'accion_terapeutica' => $fila['accion_terapeutica'],
                        'minimo_stock' => $fila['minimo_stock'],
                        'unidades_por_caja' => $fila['unidades_por_caja'],
                        'ubicacion_estante' => $fila['ubicacion_estante'],
                        'precio_compra' => $fila['precio_compra'],
                        'precio_venta' => $fila['precio_venta'],
                        'requiere_receta' => $fila['requiere_receta'],
                        'estado' => 'ACTIVO',
                    ]);
                    $productosCreados++;
                }

                $productosCachePorCodigo[strtoupper($producto->codigo)] = $producto;

                if ($fila['crear_lote'] && $fila['stock_actual'] > 0) {
                    $numeroLoteFinal = $fila['numero_lote'];
                    if ($numeroLoteFinal === '') {
                        $ultimoLoteId++;
                        $numeroLoteFinal = 'LOT-'.date('Ym').'-'.str_pad((string) $ultimoLoteId, 5, '0', STR_PAD_LEFT);
                    }

                    $lote = Lote::create([
                        'producto_id' => $producto->id,
                        'sucursal_id' => $fila['sucursal_id'],
                        'numero_lote' => $numeroLoteFinal,
                        'fecha_vencimiento' => $fila['fecha_vencimiento'],
                        'stock_actual' => $fila['stock_actual'],
                        'stock_minimo_alerta' => $fila['stock_minimo_alerta_lote'],
                        'precio_compra' => $fila['precio_compra'],
                        'precio_venta' => $fila['precio_venta'],
                        'ubicacion_estante' => $fila['ubicacion_estante'],
                        'estado' => $fila['estado_lote'],
                        'usuario_creador_id' => $user->id,
                        'usuario_modificador_id' => $user->id,
                    ]);

                    Movimiento::create([
                        'producto_id' => $producto->id,
                        'sucursal_id' => $fila['sucursal_id'],
                        'lote_id' => $lote->id,
                        'tipo_movimiento' => 'INGRESO_INICIAL',
                        'ingreso' => $fila['stock_actual'],
                        'salida' => 0,
                        'saldo_stock' => $fila['stock_actual'],
                        'numero_lote' => $lote->numero_lote,
                        'fecha_caducidad' => $lote->fecha_vencimiento,
                        'fecha' => now(),
                        'descripcion' => "Carga masiva Excel: lote {$lote->numero_lote}",
                        'precio_compra' => $fila['precio_compra'],
                        'precio_venta' => $fila['precio_venta'],
                        'estado' => 'ACTIVO',
                        'usuario_creador_id' => $user->id,
                    ]);

                    $lotesCreados++;
                    $totalUnidades += $fila['stock_actual'];
                }
            }
        });

        return [
            'success' => true,
            'errores' => [],
            'productos_creados' => $productosCreados,
            'productos_actualizados' => $productosActualizados,
            'lotes_creados' => $lotesCreados,
            'total_unidades' => $totalUnidades,
            'total_filas' => count($filasValidadas),
        ];
    }

    private function aplicarListaDesplegable(Worksheet $sheet, string $rango, string $formula): void
    {
        $validation = new DataValidation;
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(false);
        $validation->setShowDropDown(true);
        $validation->setFormula1($formula);
        $sheet->setDataValidation($rango, $validation);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{0: int, 1: array<string, int>|null}
     */
    private function detectarMapaColumnas(array $rows): array
    {
        $aliases = [
            'nombre' => ['nombre comercial', 'nombre', 'medicamento', 'producto'],
            'codigo' => ['codigo interno', 'codigo'],
            'principio_activo' => ['principio activo (dci)', 'principio activo', 'dci'],
            'proveedor' => ['proveedor / laboratorio', 'proveedor', 'laboratorio', 'proveedor_id'],
            'composicion' => ['composicion farmacologica', 'composicion'],
            'accion_terapeutica' => ['accion terapeutica', 'accion terapeutica / indicacion'],
            'presentacion' => ['presentacion comercial', 'presentacion'],
            'gramaje' => ['concentracion / gramaje', 'gramaje', 'concentracion'],
            'unidad' => ['unidad dispensacion', 'unidad de dispensacion', 'unidad'],
            'unidades_por_caja' => ['unidades por empaque', 'unidades por caja', 'unidades_por_caja'],
            'precio_compra' => ['precio compra (bs.)', 'precio compra', 'costo compra', 'precio_compra'],
            'precio_venta' => ['precio venta (bs.)', 'precio venta', 'precio_venta'],
            'minimo_stock' => ['stock minimo alerta', 'stock minimo', 'minimo_stock'],
            'ubicacion_estante' => ['ubicacion / estante', 'ubicacion fisica', 'ubicacion_estante', 'estante'],
            'requiere_receta' => ['requiere receta (si/no)', 'requiere receta', 'requiere_receta', 'receta'],
            'numero_lote' => ['n° de lote fisico', 'n de lote fisico', 'nro lote', 'numero lote', 'numero_lote', 'lote'],
            'fecha_vencimiento' => ['fecha vencimiento (aaaa-mm-dd)', 'fecha de vencimiento', 'fecha vencimiento', 'fecha_vencimiento', 'vencimiento'],
            'stock_actual' => ['stock inicial (cantidad)', 'stock fisico inicial', 'stock inicial', 'stock_actual', 'cantidad'],
            'stock_minimo_alerta_lote' => ['stock minimo lote', 'stock minimo de alerta', 'stock_minimo_alerta'],
            'estado_lote' => ['estado lote (activo/bloqueado)', 'estado lote', 'estado operativo del lote', 'estado_lote'],
        ];

        $maxScan = min(5, count($rows));
        for ($r = 0; $r < $maxScan; $r++) {
            $map = [];
            foreach ($rows[$r] as $colIndex => $cellValue) {
                $norm = $this->normalizarHeader((string) $cellValue);
                if ($norm === '') {
                    continue;
                }
                foreach ($aliases as $key => $posibles) {
                    if (! isset($map[$key]) && in_array($norm, $posibles, true)) {
                        $map[$key] = $colIndex;
                        break;
                    }
                }
            }

            if (isset($map['nombre'], $map['precio_compra'], $map['precio_venta'])) {
                return [$r, $map];
            }
        }

        return [0, null];
    }

    private function normalizarHeader(string $texto): string
    {
        $limpio = Str::ascii(mb_strtolower(trim($texto)));
        $limpio = str_replace('*', '', $limpio);
        $limpio = preg_replace('/\s+/', ' ', $limpio);

        return trim((string) $limpio);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function esFilaVacia(array $row): bool
    {
        foreach ($row as $valor) {
            if ($valor !== null && trim((string) $valor) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function leerTexto(array $row, array $map, string $key): string
    {
        $val = $this->leerValorCrudo($row, $map, $key);

        return $val === null ? '' : trim((string) $val);
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function leerValorCrudo(array $row, array $map, string $key): mixed
    {
        if (! isset($map[$key])) {
            return null;
        }

        return $row[$map[$key]] ?? null;
    }

    private function parsearNumero(mixed $valor): ?float
    {
        if ($valor === null) {
            return null;
        }
        if (is_int($valor) || is_float($valor)) {
            return (float) $valor;
        }

        $str = trim((string) $valor);
        if ($str === '') {
            return null;
        }

        $str = str_replace(['Bs.', 'Bs', ' '], '', $str);
        if (str_contains($str, ',') && ! str_contains($str, '.')) {
            $str = str_replace(',', '.', $str);
        } elseif (str_contains($str, ',') && str_contains($str, '.')) {
            $str = str_replace(',', '', $str);
        }

        return is_numeric($str) ? (float) $str : null;
    }

    private function parsearFecha(mixed $valor): ?Carbon
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        if (is_numeric($valor)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $valor))->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }

        $str = trim((string) $valor);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $formato) {
            try {
                $dt = Carbon::createFromFormat($formato, $str);
                if ($dt !== false) {
                    return $dt->startOfDay();
                }
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($str)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  Collection<int, Proveedor>  $proveedores
     */
    private function resolverProveedorId(string $valor, Collection $proveedores): ?int
    {
        if (ctype_digit($valor)) {
            $found = $proveedores->firstWhere('id', (int) $valor);

            return $found?->id;
        }

        $norm = Str::ascii(mb_strtolower(trim($valor)));
        $found = $proveedores->first(function (Proveedor $p) use ($norm) {
            return Str::ascii(mb_strtolower(trim((string) $p->nombre))) === $norm
                || Str::ascii(mb_strtolower(trim((string) ($p->razon_social ?? '')))) === $norm;
        });

        return $found?->id;
    }

    /**
     * @param  array<int, string>  $errores
     * @return array{
     *     success: bool,
     *     errores: array<int, string>,
     *     productos_creados: int,
     *     productos_actualizados: int,
     *     lotes_creados: int,
     *     total_unidades: float,
     *     total_filas: int
     * }
     */
    private function respuestaError(array $errores): array
    {
        return [
            'success' => false,
            'errores' => $errores,
            'productos_creados' => 0,
            'productos_actualizados' => 0,
            'lotes_creados' => 0,
            'total_unidades' => 0.0,
            'total_filas' => 0,
        ];
    }
}
