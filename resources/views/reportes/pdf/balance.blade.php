<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Balance General: Ingresos, Gastos por Lotes y Egresos</title>
    <style>
        @page {
            size: letter landscape;
            margin: 12mm 10mm 15mm 10mm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 8pt;
            color: #1e293b;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header table { width: 100%; }
        .title {
            font-size: 14pt;
            font-weight: bold;
            color: #0f766e;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .subtitle {
            font-size: 8.2pt;
            color: #475569;
        }
        .filters-summary {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 10px;
            font-size: 8pt;
        }
        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            margin: 12px 0 6px 0;
            padding: 4px 8px;
            background-color: #f1f5f9;
            border-left: 4px solid #0f766e;
            text-transform: uppercase;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th {
            background-color: #0f766e;
            color: #ffffff;
            font-weight: bold;
            font-size: 7.2pt;
            text-transform: uppercase;
            padding: 5px 4px;
            border: 1px solid #0d9488;
        }
        table.data-table td {
            padding: 4px 5px;
            border: 1px solid #e2e8f0;
            font-size: 7.3pt;
        }
        table.data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .kpi-box {
            border-radius: 6px;
            padding: 7px 9px;
            border: 1px solid #cbd5e1;
            text-align: right;
        }
        .kpi-label {
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .kpi-val {
            font-size: 11pt;
            font-weight: bold;
            margin-top: 2px;
        }
        .kpi-sub {
            font-size: 6.8pt;
            color: #475569;
            margin-top: 2px;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: 'Courier New', Courier, monospace; }
        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            font-size: 7pt;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 62%; vertical-align: middle;">
                    <div class="title">Balance General — Ingresos, Gastos de Lotes y Egresos</div>
                    <div class="subtitle">Consolidado Financiero Mensual / Por Periodo (Ventas con Ganancia Real, Compras de Lotes y Cajas)</div>
                </td>
                <td style="width: 38%; text-align: right; vertical-align: middle;">
                    <div style="font-weight: bold; font-size: 10pt; color: #0f766e;">FARMA ERP - FARMACIA KERIGMA</div>
                    <div style="font-size: 7.5pt; color: #64748b;">Generado: {{ $fechaImpresion }} | Por: {{ $usuarioImpresion }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="filters-summary">
        <table style="width: 100%;">
            <tr>
                <td style="width: 34%;"><strong>Periodo:</strong> {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}</td>
                <td style="width: 33%;"><strong>Sucursal:</strong> {{ $sucursal ? $sucursal->nombre : 'Todas las sucursales' }}</td>
                <td style="width: 33%; text-align: right;"><strong>Comprobantes:</strong> {{ $tipoDocumento === 'FACTURA' ? 'Solo Facturas SIAT' : ($tipoDocumento === 'RECIBO' ? 'Solo Recibos' : 'Facturas Validadas y Recibos') }}</td>
            </tr>
        </table>
    </div>

    <!-- Tarjetas de Resumen Consolidado -->
    <table class="summary-grid">
        <tr>
            <td style="width: 25%; padding-right: 4px;">
                <div class="kpi-box" style="background-color: #f0fdfa; border-color: #5eead4;">
                    <div class="kpi-label" style="color: #0f766e;">Total Ingresos</div>
                    <div class="kpi-val" style="color: #115e59;">Bs. {{ number_format($resumen['total_ingresos'], 2) }}</div>
                    <div class="kpi-sub">Ventas: Bs. {{ number_format($resumen['total_ingresos_ventas'], 2) }} | Otros Caja: Bs. {{ number_format($resumen['total_otros_ingresos_caja'], 2) }}</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 4px;">
                <div class="kpi-box" style="background-color: #fff1f2; border-color: #fda4af;">
                    <div class="kpi-label" style="color: #be123c;">Total Egresos</div>
                    <div class="kpi-val" style="color: #9f1239;">Bs. {{ number_format($resumen['total_egresos'], 2) }}</div>
                    <div class="kpi-sub">Lotes: Bs. {{ number_format($resumen['total_gastos_lotes'], 2) }} | Cajas: Bs. {{ number_format($resumen['total_egresos_caja'], 2) }}</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 4px;">
                @php $flujoPositivo = $resumen['utilidad_neta_flujo'] >= 0; @endphp
                <div class="kpi-box" style="background-color: {{ $flujoPositivo ? '#f0fdf4' : '#fef2f2' }}; border-color: {{ $flujoPositivo ? '#86efac' : '#fca5a5' }};">
                    <div class="kpi-label" style="color: {{ $flujoPositivo ? '#166534' : '#991b1b' }};">Utilidad Neta (Ingresos - Egresos)</div>
                    <div class="kpi-val" style="color: {{ $flujoPositivo ? '#14532d' : '#7f1d1d' }};">Bs. {{ number_format($resumen['utilidad_neta_flujo'], 2) }}</div>
                    <div class="kpi-sub">Flujo neto del periodo seleccionado</div>
                </div>
            </td>
            <td style="width: 25%; padding-left: 4px;">
                <div class="kpi-box" style="background-color: #eff6ff; border-color: #93c5fd;">
                    <div class="kpi-label" style="color: #1e40af;">Ganancia Operativa Real</div>
                    <div class="kpi-val" style="color: #1e3a8a;">Bs. {{ number_format($resumen['utilidad_operativa_real'], 2) }}</div>
                    <div class="kpi-sub">Ganancia Ventas: Bs. {{ number_format($resumen['ganancia_bruta_ventas'], 2) }} ({{ number_format($resumen['margen_bruto_ventas'], 1) }}%)</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Estado de Resultados Resumido -->
    <div class="section-title">1. Estado Consolidado del Periodo</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 55%;">Concepto Financiero</th>
                <th class="text-left" style="width: 25%;">Detalle / Desglose</th>
                <th class="text-right" style="width: 20%;">Monto (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="font-bold">(+) Ingresos por Ventas ({{ $resumen['cantidad_facturas_siat'] }} Facturas / {{ $resumen['cantidad_recibos'] }} Recibos)</td>
                <td>Ef: Bs. {{ number_format($resumen['total_efectivo'], 2) }} | QR: Bs. {{ number_format($resumen['total_qr'], 2) }} | Tr: Bs. {{ number_format($resumen['total_transferencia'], 2) }}</td>
                <td class="text-right font-mono font-bold" style="color: #0f766e;">Bs. {{ number_format($resumen['total_ingresos_ventas'], 2) }}</td>
            </tr>
            <tr>
                <td style="padding-left: 16px; color: #475569;"> > Ganancia Bruta Real de Ventas (Ventas - Costo Lotes Vendidos Bs. {{ number_format($resumen['total_costo_lotes_vendidos'], 2) }})</td>
                <td>Margen s/ venta: {{ number_format($resumen['margen_bruto_ventas'], 1) }}%</td>
                <td class="text-right font-mono font-bold" style="color: #166534;">Bs. {{ number_format($resumen['ganancia_bruta_ventas'], 2) }}</td>
            </tr>
            <tr>
                <td class="font-bold">(+) Otros Ingresos de Caja</td>
                <td>{{ $resumen['cantidad_cajas'] }} turno(s) de caja analizados</td>
                <td class="text-right font-mono font-bold" style="color: #0f766e;">Bs. {{ number_format($resumen['total_otros_ingresos_caja'], 2) }}</td>
            </tr>
            <tr style="background-color: #f0fdfa;">
                <td class="font-bold">TOTAL INGRESOS DEL PERIODO</td>
                <td>Ventas + Otros Ingresos de Caja</td>
                <td class="text-right font-mono font-bold" style="color: #115e59;">Bs. {{ number_format($resumen['total_ingresos'], 2) }}</td>
            </tr>
            <tr>
                <td class="font-bold">(-) Gastos por Ingresos / Compras de Lotes</td>
                <td>{{ $resumen['cantidad_lotes_ingresados'] }} ingreso(s) | {{ number_format($resumen['total_unidades_lotes'], 0) }} und.</td>
                <td class="text-right font-mono font-bold" style="color: #be123c;">-Bs. {{ number_format($resumen['total_gastos_lotes'], 2) }}</td>
            </tr>
            <tr>
                <td class="font-bold">(-) Egresos / Salidas de Caja</td>
                <td>{{ $resumen['cajas_con_egresos'] }} caja(s) con salidas registradas</td>
                <td class="text-right font-mono font-bold" style="color: #be123c;">-Bs. {{ number_format($resumen['total_egresos_caja'], 2) }}</td>
            </tr>
            <tr style="background-color: #fff1f2;">
                <td class="font-bold">TOTAL EGRESOS DEL PERIODO</td>
                <td>Gastos por Lotes + Egresos de Caja</td>
                <td class="text-right font-mono font-bold" style="color: #9f1239;">-Bs. {{ number_format($resumen['total_egresos'], 2) }}</td>
            </tr>
            <tr style="background-color: {{ $flujoPositivo ? '#dcfce7' : '#fee2e2' }};">
                <td class="font-bold" style="font-size: 8.5pt;">UTILIDAD NETA DEL PERIODO (TOTAL INGRESOS - TOTAL EGRESOS)</td>
                <td class="font-bold">{{ $flujoPositivo ? 'Superávit del periodo' : 'Déficit / Inversión en stock' }}</td>
                <td class="text-right font-mono font-bold" style="font-size: 9pt; color: {{ $flujoPositivo ? '#14532d' : '#991b1b' }};">Bs. {{ number_format($resumen['utilidad_neta_flujo'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Sección 2: Gastos por Lotes -->
    <div class="section-title">2. Detalle de Gastos por Ingresos de Lotes ({{ $resumen['cantidad_lotes_ingresados'] }})</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 11%;">Fecha</th>
                <th style="width: 24%;" class="text-left">Medicamento</th>
                <th style="width: 13%;">N° Lote</th>
                <th style="width: 14%;" class="text-left">Sucursal</th>
                <th style="width: 12%;">Tipo</th>
                <th style="width: 8%;" class="text-right">Cant.</th>
                <th style="width: 9%;" class="text-right">P. Compra</th>
                <th style="width: 9%;" class="text-right">Total Gasto</th>
            </tr>
        </thead>
        <tbody>
            @forelse($gastosLotes as $gl)
                <tr>
                    <td class="text-center font-mono">{{ \Carbon\Carbon::parse($gl['fecha'])->format('d/m/Y H:i') }}</td>
                    <td class="text-left"><strong>{{ $gl['producto'] }}</strong></td>
                    <td class="text-center font-mono">{{ $gl['numero_lote'] }}</td>
                    <td class="text-left">{{ $gl['sucursal'] }}</td>
                    <td class="text-center">{{ str_replace('_', ' ', $gl['tipo_movimiento']) }}</td>
                    <td class="text-right font-mono">{{ number_format($gl['cantidad'], 0) }}</td>
                    <td class="text-right font-mono">Bs. {{ number_format($gl['costo_unitario'], 2) }}</td>
                    <td class="text-right font-mono font-bold" style="color: #be123c;">Bs. {{ number_format($gl['total_gasto'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="color: #64748b; padding: 8px;">No se registraron ingresos de lotes en este periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Sección 3: Cajas (Otros Ingresos y Egresos) -->
    <div class="section-title">3. Detalle de Turnos de Caja (Ventas, Otros Ingresos y Egresos)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 7%;">Caja #</th>
                <th style="width: 19%;" class="text-left">Cajero / Usuario</th>
                <th style="width: 13%;">Apertura</th>
                <th style="width: 9%;">Estado</th>
                <th style="width: 10%;" class="text-right">Efectivo</th>
                <th style="width: 10%;" class="text-right">QR / Transf.</th>
                <th style="width: 11%;" class="text-right">Otros Ingresos</th>
                <th style="width: 11%;" class="text-right">Egresos Caja</th>
                <th style="width: 10%;" class="text-right">Total Ventas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cajas as $cRow)
                @php $c = $cRow['caja']; @endphp
                <tr>
                    <td class="text-center font-mono font-bold">#{{ $c->id }}</td>
                    <td class="text-left">{{ $c->usuario->name ?? 'Usuario' }}</td>
                    <td class="text-center font-mono">{{ \Carbon\Carbon::parse($c->fecha_apertura)->format('d/m/Y H:i') }}</td>
                    <td class="text-center">{{ $c->estado }}</td>
                    <td class="text-right font-mono">Bs. {{ number_format($cRow['efectivo'], 2) }}</td>
                    <td class="text-right font-mono">Bs. {{ number_format($cRow['qr'] + $cRow['transferencia'], 2) }}</td>
                    <td class="text-right font-mono font-bold" style="color: #0f766e;">Bs. {{ number_format($cRow['otro_ingreso'], 2) }}</td>
                    <td class="text-right font-mono font-bold" style="color: #be123c;">Bs. {{ number_format($cRow['total_salida'], 2) }}</td>
                    <td class="text-right font-mono font-bold">Bs. {{ number_format($cRow['total_ventas'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="color: #64748b; padding: 8px;">No se registraron turnos de caja en este periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Sección 4: Ventas e Ingresos con Ganancia Real -->
    <div class="section-title">4. Detalle de Ingresos por Ventas ({{ $resumen['cantidad_ventas'] }} Comprobantes)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 9%;">Comprobante</th>
                <th style="width: 12%;">Fecha / Hora</th>
                <th style="width: 14%;" class="text-left">Cajero</th>
                <th style="width: 6%;">Caja</th>
                <th style="width: 19%;" class="text-left">Cliente</th>
                <th style="width: 10%;" class="text-right">Venta Total</th>
                <th style="width: 10%;" class="text-right">Costo Lote</th>
                <th style="width: 10%;" class="text-right">Ganancia Real</th>
                <th style="width: 10%;" class="text-right">Ef / QR+Tr</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ventas as $vRow)
                @php $f = $vRow['factura']; @endphp
                <tr>
                    <td class="text-center font-mono font-bold">
                        <span style="font-size: 6.5pt; color: {{ $f->esRecibo() ? '#b45309' : '#0f766e' }};">{{ $f->esRecibo() ? 'REC' : 'FAC' }}</span>
                        #{{ $f->numeroComprobante() }}
                    </td>
                    <td class="text-center font-mono">{{ \Carbon\Carbon::parse($f->fecha)->format('d/m/Y H:i') }}</td>
                    <td class="text-left">{{ $f->usuarioCreador->name ?? 'Sistema' }}</td>
                    <td class="text-center font-mono">{{ $f->caja_id ? 'C#'.$f->caja_id : 'S/C' }}</td>
                    <td class="text-left">{{ Str::limit($f->razon_social, 24) }}</td>
                    <td class="text-right font-mono font-bold">Bs. {{ number_format($vRow['monto_venta'], 2) }}</td>
                    <td class="text-right font-mono">Bs. {{ number_format($vRow['costo_lote'], 2) }}</td>
                    <td class="text-right font-mono font-bold" style="color: {{ $vRow['ganancia'] >= 0 ? '#166534' : '#b91c1c' }};">Bs. {{ number_format($vRow['ganancia'], 2) }}</td>
                    <td class="text-right font-mono">{{ number_format($vRow['efectivo'], 2) }} / {{ number_format($vRow['qr'] + $vRow['transferencia'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="color: #64748b; padding: 8px;">No se registraron ventas válidas en este periodo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <table style="width: 100%;">
            <tr>
                <td style="width: 50%;">Farma ERP &copy; Sistema Farmacéutico y Facturación SIAT Bolivia</td>
                <td style="width: 50%; text-align: right;">Balance General Consolidado — Ingresos vs Egresos</td>
            </tr>
        </table>
    </div>
</body>
</html>
