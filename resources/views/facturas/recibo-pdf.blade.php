<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo N° {{ $factura->numero_recibo ?? $factura->id }}</title>
    <style>
        @page {
            size: 80mm {{ $altoMm ?? 120 }}mm;
            margin: 2mm 3mm 2mm 3mm;
        }
        html, body {
            width: 80mm;
            max-width: 80mm;
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 7.5pt;
            line-height: 1.15;
            color: #111111;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .text-left {
            text-align: left;
        }
        .font-bold {
            font-weight: bold;
        }
        .font-mono {
            font-family: 'Courier New', Courier, monospace;
        }
        .uppercase {
            text-transform: uppercase;
        }
        .border-top-dashed {
            border-top: 1px dashed #444444;
        }
        .border-bottom-dashed {
            border-bottom: 1px dashed #444444;
        }
        .border-dashed-y {
            border-top: 1px dashed #444444;
            border-bottom: 1px dashed #444444;
        }
        .header-box {
            margin-bottom: 4pt;
        }
        .empresa-nombre {
            font-size: 9.5pt;
            font-weight: bold;
            letter-spacing: 0.5pt;
        }
        .sub-header {
            font-size: 6.8pt;
            color: #222222;
        }
        .recibo-box {
            padding: 3pt 0;
            text-align: center;
        }
        .nro-recibo {
            font-size: 9pt;
            font-weight: bold;
        }
        .anulado-tag {
            font-size: 7.5pt;
            font-weight: bold;
            color: #b91c1c;
            margin-top: 2pt;
        }
        .datos-cliente {
            font-size: 7pt;
            margin: 3pt 0;
            line-height: 1.2;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
            margin-top: 2pt;
        }
        table.items-table th {
            padding: 2pt 0;
            font-size: 6.8pt;
        }
        table.items-table td {
            padding: 2.5pt 0;
            vertical-align: top;
        }
        .item-nombre {
            font-weight: bold;
            font-size: 7.2pt;
        }
        .item-meta {
            font-size: 6pt;
            color: #444444;
        }
        .totales-box {
            font-size: 7.2pt;
            padding-top: 3pt;
            margin-top: 2pt;
        }
        .totales-row {
            display: table;
            width: 100%;
            margin-bottom: 1.5pt;
        }
        .totales-cell-left {
            display: table-cell;
            text-align: left;
        }
        .totales-cell-right {
            display: table-cell;
            text-align: right;
        }
        .total-pagar {
            font-size: 8.5pt;
            font-weight: bold;
        }
        .literal-box {
            font-size: 6.5pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #333333;
            margin-top: 3pt;
            padding-top: 2pt;
            border-top: 0.5px dotted #777777;
        }
        .footer-box {
            font-size: 6pt;
            text-align: center;
            color: #444444;
            line-height: 1.2;
            padding-top: 4pt;
            margin-top: 4pt;
        }
    </style>
</head>
<body>
    <!-- 1. Encabezado de la Farmacia -->
    <div class="header-box text-center">
        <div class="empresa-nombre uppercase">{{ config('siat.razon_social') }}</div>
        <div class="sub-header font-bold">{{ $factura->sucursal?->nombre ?? 'Casa Matriz' }}</div>
        <div class="sub-header">{{ $factura->sucursal?->direccion ?? 'Av. Principal N° 100' }}</div>
        <div class="sub-header">Tel: {{ config('siat.celular') }} - {{ config('siat.municipio') }}</div>
    </div>

    <!-- 2. Cabecera del Recibo -->
    <div class="recibo-box border-dashed-y">
        <div class="nro-recibo">RECIBO N° {{ $factura->numero_recibo ?? $factura->id }}</div>
        @if($factura->estado === 'ANULADA')
            <div class="anulado-tag uppercase">*** RECIBO ANULADO ***</div>
        @endif
    </div>

    <!-- 3. Datos del Cliente y Emisión -->
    <div class="datos-cliente">
        <div><span class="font-bold">Fecha:</span> {{ $factura->fecha ? $factura->fecha->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</div>
        <div><span class="font-bold">Señor(es):</span> {{ $factura->razon_social ?: 'S/N' }}</div>
        @if(! empty($factura->nit) && $factura->nit !== '99001')
            <div><span class="font-bold">C.I./NIT:</span> {{ $factura->nit }}</div>
        @endif
        <div><span class="font-bold">Atendido por:</span> {{ $factura->usuarioCreador?->name ?? 'Operador' }}</div>
    </div>

    <!-- 4. Detalle de Medicamentos / Ítems -->
    <table class="items-table border-top-dashed">
        <thead>
            <tr class="border-bottom-dashed">
                <th class="text-left">DETALLE</th>
                <th class="text-right" style="width: 25pt;">CANT</th>
                <th class="text-right" style="width: 42pt;">SUBT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($factura->detalles as $det)
                <tr>
                    <td class="text-left">
                        <div class="item-nombre">{{ $det->nombre_producto }}</div>
                        <div class="item-meta">Lote: {{ $det->numero_lote }} - Venc: {{ $det->fecha_vencimiento ? \Carbon\Carbon::parse($det->fecha_vencimiento)->format('d/m/Y') : 'S/F' }}</div>
                        <div class="item-meta">P. Unit: Bs. {{ number_format((float) $det->precio, 2) }} @if((float) $det->descuento > 0) (Desc: Bs. {{ number_format((float) $det->descuento, 2) }}) @endif</div>
                    </td>
                    <td class="text-right font-bold">{{ number_format((float) $det->cantidad, 0) }}</td>
                    <td class="text-right font-bold">Bs. {{ number_format((float) $det->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- 5. Totales y Descuentos -->
    <div class="totales-box border-top-dashed">
        @php
            $subtotalGeneral = (float) $factura->detalles->sum('total');
        @endphp

        @if((float) $factura->descuento_adicional > 0)
            <div class="totales-row">
                <span class="totales-cell-left">Subtotal:</span>
                <span class="totales-cell-right">Bs. {{ number_format($subtotalGeneral, 2) }}</span>
            </div>
            <div class="totales-row">
                <span class="totales-cell-left">Descuento Adicional:</span>
                <span class="totales-cell-right">- Bs. {{ number_format((float) $factura->descuento_adicional, 2) }}</span>
            </div>
        @endif

        <div class="totales-row total-pagar">
            <span class="totales-cell-left">TOTAL A PAGAR:</span>
            <span class="totales-cell-right">Bs. {{ number_format((float) $factura->total, 2) }}</span>
        </div>

        <div class="literal-box">
            SON: {{ $literal }}
        </div>
    </div>

    <!-- 6. Formas de Pago Registradas -->
    @if($factura->pagos->count() > 0)
        <div style="font-size: 6.5pt; margin-top: 3pt; padding-top: 2pt; border-top: 0.5px dotted #888888;">
            @foreach($factura->pagos as $pago)
                <div class="totales-row">
                    <span class="totales-cell-left font-bold">{{ $pago->tipo_pago }}:</span>
                    <span class="totales-cell-right">Bs. {{ number_format((float) $pago->monto, 2) }}</span>
                </div>
                @if((float) $pago->cambio > 0)
                    <div class="totales-row" style="color: #444444;">
                        <span class="totales-cell-left">Cambio / Vuelto:</span>
                        <span class="totales-cell-right">Bs. {{ number_format((float) $pago->cambio, 2) }}</span>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <!-- 7. Pie de Recibo -->
    <div class="footer-box border-top-dashed">
        <div class="font-bold">¡Gracias por su preferencia!</div>
        <div style="margin-top: 2pt; font-size: 5.5pt; color: #666666;">
            Comprobante interno de venta - Documento sin valor fiscal
        </div>
    </div>

    <!-- Disparador de impresión para visores PDF compatibles -->
    <script type="text/javascript">
        try {
            this.print(true);
        } catch(e) {}
    </script>
</body>
</html>
