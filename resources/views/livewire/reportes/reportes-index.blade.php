<div class="space-y-6">
    <x-slot name="header">
        Reportes Generales y Analítica
    </x-slot>

    <!-- 1. Navegación por Pestañas (Tabs) con Colores Médicos Sólidos -->
    <div class="flex flex-wrap items-center gap-2 p-1.5 bg-slate-100 dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800">
        @permiso('reportes.inventario.ver')
            <button type="button" wire:click="cambiarTab('inventario')"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ $tab === 'inventario' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-slate-800/60' }}">
                <i class="fas fa-boxes-stacked text-base"></i>
                <span>Inventario y Kardex</span>
            </button>
        @endpermiso

        @permiso('reportes.utilidades.ver')
            <button type="button" wire:click="cambiarTab('utilidades')"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ $tab === 'utilidades' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-slate-800/60' }}">
                <i class="fas fa-hand-holding-dollar text-base"></i>
                <span>Utilidades y Ganancias</span>
            </button>
        @endpermiso

        @permiso('reportes.balance.ver')
            <button type="button" wire:click="cambiarTab('balance')"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ $tab === 'balance' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-slate-800/60' }}">
                <i class="fas fa-scale-balanced text-base"></i>
                <span>Balance General</span>
            </button>
        @endpermiso

        @permiso('reportes.cajas.ver')
            <button type="button" wire:click="cambiarTab('cajas')"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ $tab === 'cajas' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-slate-800/60' }}">
                <i class="fas fa-cash-register text-base"></i>
                <span>Control de Cajas</span>
            </button>
        @endpermiso

        @permiso('reportes.clientes.ver')
            <button type="button" wire:click="cambiarTab('clientes')"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ $tab === 'clientes' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-slate-800/60' }}">
                <i class="fas fa-users-viewfinder text-base"></i>
                <span>Clientes Frecuentes</span>
            </button>
        @endpermiso
    </div>

    <!-- 2. Tarjetas KPI según Pestaña Activa -->
    @if ($tab === 'inventario')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Unidades Ingresadas</span>
                    <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <i class="fas fa-arrow-down-long text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                        +{{ number_format($kpis['totalIngresos'] ?? 0, 0) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Compras y traspasos de entrada</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Unidades Salientes</span>
                    <span class="p-2 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400">
                        <i class="fas fa-arrow-up-long text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-rose-600 dark:text-rose-400">
                        -{{ number_format($kpis['totalSalidas'] ?? 0, 0) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Ventas y mermas del periodo</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Valuación Compra (Pág)</span>
                    <span class="p-2 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400">
                        <i class="fas fa-tag text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-blue-600 dark:text-blue-400">
                        Bs. {{ number_format($kpis['valCompraPagina'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Costo valorado en stock final</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Valuación Venta (Pág)</span>
                    <span class="p-2 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400">
                        <i class="fas fa-coins text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-teal-600 dark:text-teal-400">
                        Bs. {{ number_format($kpis['valVentaPagina'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Ingreso proyectado en mostrador</p>
                </div>
            </div>
        </div>
    @elseif ($tab === 'utilidades')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Ventas</span>
                    <span class="p-2 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400">
                        <i class="fas fa-receipt text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-slate-800 dark:text-white">
                        Bs. {{ number_format($kpis['totalVentas'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ number_format($kpis['cantidadFacturas'] ?? 0, 0) }} comprobantes ({{ $kpis['cantidadFacturasSiat'] ?? 0 }} fact. / {{ $kpis['cantidadRecibos'] ?? 0 }} rec.)
                    </p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Costo de Lote</span>
                    <span class="p-2 rounded-xl bg-slate-500/10 text-slate-600 dark:text-slate-400">
                        <i class="fas fa-boxes-packing text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-slate-700 dark:text-slate-300">
                        Bs. {{ number_format($kpis['totalCosto'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Adquisición exacta por lote</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Utilidad Bruta</span>
                    <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <i class="fas fa-chart-line text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                        Bs. {{ number_format($kpis['totalUtilidad'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold mt-1">
                        Margen global: {{ number_format($kpis['margenGlobal'] ?? 0, 1) }}%
                    </p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Desglose Cobros</span>
                    <span class="p-2 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400">
                        <i class="fas fa-wallet text-base"></i>
                    </span>
                </div>
                <div class="mt-2 space-y-1 text-xs">
                    <div class="flex justify-between font-mono">
                        <span class="text-slate-500">Efectivo:</span>
                        <span class="font-bold text-slate-800 dark:text-white">Bs. {{ number_format($kpis['totalEfectivo'] ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-mono">
                        <span class="text-slate-500">QR:</span>
                        <span class="font-bold text-teal-600 dark:text-teal-400">Bs. {{ number_format($kpis['totalQr'] ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-mono">
                        <span class="text-slate-500">Transf.:</span>
                        <span class="font-bold text-blue-600 dark:text-blue-400">Bs. {{ number_format($kpis['totalTransferencia'] ?? 0, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    @elseif ($tab === 'balance')
        @php $flujoPositivo = ($kpis['utilidad_neta_flujo'] ?? 0) >= 0; @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- KPI 1: Total Ingresos -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Ingresos</span>
                    <span class="p-2 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400">
                        <i class="fas fa-arrow-trend-up text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-teal-700 dark:text-teal-400 font-mono">
                        Bs. {{ number_format($kpis['total_ingresos'] ?? 0, 2) }}
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Ventas: Bs. {{ number_format($kpis['total_ingresos_ventas'] ?? 0, 2) }} | Otros Caja: Bs. {{ number_format($kpis['total_otros_ingresos_caja'] ?? 0, 2) }}
                    </p>
                </div>
            </div>

            <!-- KPI 2: Gastos por Lotes -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Gastos por Lotes</span>
                    <span class="p-2 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400">
                        <i class="fas fa-boxes-packing text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-rose-600 dark:text-rose-400 font-mono">
                        Bs. {{ number_format($kpis['total_gastos_lotes'] ?? 0, 2) }}
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        {{ number_format($kpis['cantidad_lotes_ingresados'] ?? 0, 0) }} ingresos ({{ number_format($kpis['total_unidades_lotes'] ?? 0, 0) }} und.)
                    </p>
                </div>
            </div>

            <!-- KPI 3: Egresos de Caja -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Egresos de Caja</span>
                    <span class="p-2 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400">
                        <i class="fas fa-money-bill-transfer text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 font-mono">
                        Bs. {{ number_format($kpis['total_egresos_caja'] ?? 0, 2) }}
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Total egresos: Bs. {{ number_format($kpis['total_egresos'] ?? 0, 2) }}
                    </p>
                </div>
            </div>

            <!-- KPI 4: Resultado Neto (Ingresos - Egresos) -->
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border {{ $flujoPositivo ? 'border-emerald-300 dark:border-emerald-800' : 'border-rose-300 dark:border-rose-800' }} shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Ingresos - Egresos</span>
                    <span class="p-2 rounded-xl {{ $flujoPositivo ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400' }}">
                        <i class="fas fa-scale-balanced text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold font-mono {{ $flujoPositivo ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        Bs. {{ number_format($kpis['utilidad_neta_flujo'] ?? 0, 2) }}
                    </div>
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-1">
                        Ganancia real ventas: <span class="text-emerald-600 dark:text-emerald-400">Bs. {{ number_format($kpis['utilidad_operativa_real'] ?? 0, 2) }}</span>
                    </p>
                </div>
            </div>
        </div>
    @elseif ($tab === 'cajas')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Aperturas</span>
                    <span class="p-2 rounded-xl bg-slate-500/10 text-slate-600 dark:text-slate-400">
                        <i class="fas fa-door-open text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-slate-800 dark:text-white">
                        Bs. {{ number_format($kpis['totalAperturas'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">{{ number_format($kpis['cantidadCajas'] ?? 0, 0) }} turnos de caja</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Efectivo Cobrado</span>
                    <span class="p-2 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400">
                        <i class="fas fa-money-bill-wave text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-teal-600 dark:text-teal-400">
                        Bs. {{ number_format($kpis['totalEfectivo'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Cobranza líquida en gaveta</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">QR / Digital</span>
                    <span class="p-2 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400">
                        <i class="fas fa-qrcode text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-blue-600 dark:text-blue-400">
                        Bs. {{ number_format($kpis['totalQr'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Cobros verificados por QR</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Ventas Turno</span>
                    <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <i class="fas fa-vault text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                        Bs. {{ number_format($kpis['totalVentas'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Efectivo + QR + Transf.</p>
                </div>
            </div>
        </div>
    @elseif ($tab === 'clientes')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Clientes Activos</span>
                    <span class="p-2 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400">
                        <i class="fas fa-users text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-slate-800 dark:text-white">
                        {{ number_format($kpis['totalClientes'] ?? 0, 0) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Con compras registradas</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Facturas</span>
                    <span class="p-2 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400">
                        <i class="fas fa-file-invoice text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-blue-600 dark:text-blue-400">
                        {{ number_format($kpis['totalFacturas'] ?? 0, 0) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Facturas emitidas con cliente</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Monto Facturado</span>
                    <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <i class="fas fa-money-bills text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                        Bs. {{ number_format($kpis['totalComprado'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Volumen total de facturación</p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Ticket Promedio</span>
                    <span class="p-2 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400">
                        <i class="fas fa-basket-shopping text-base"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-extrabold text-purple-600 dark:text-purple-400">
                        Bs. {{ number_format($kpis['ticketPromedio'] ?? 0, 2) }}
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Gasto medio por compra</p>
                </div>
            </div>
        </div>
    @endif

    <!-- 3. Barra de Filtros Unificada y Controles Clásicos -->
    <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-6 gap-3">
            <!-- Fecha Inicio -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                    Fecha Inicio
                </label>
                <input type="date" wire:model.live="fechaInicio"
                    class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
            </div>

            <!-- Fecha Fin -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                    Fecha Fin
                </label>
                <input type="date" wire:model.live="fechaFin"
                    class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
            </div>

            <!-- Sucursal -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                    Sucursal
                </label>
                @if ($puedeFiltrarSucursales)
                    <select wire:model.live="filtroSucursalId"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Todas las Sucursales</option>
                        @foreach ($sucursales as $suc)
                            <option value="{{ $suc->id }}">{{ $suc->nombre }}</option>
                        @endforeach
                    </select>
                @else
                    <div class="w-full text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 py-2 px-3 font-semibold flex items-center gap-1.5" title="Sucursal asignada">
                        <i class="fas fa-store text-teal-600 dark:text-teal-400 shrink-0"></i>
                        <span class="truncate">{{ $sucursalAsignada?->nombre ?? 'Sin Sucursal Asignada' }}</span>
                    </div>
                @endif
            </div>

            <!-- Filtros Condicionales por Tab -->
            @if ($tab === 'inventario')
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                        Producto Específico
                    </label>
                    <select wire:model.live="filtroProductoId"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Todos los productos activos</option>
                        @foreach ($productosLista as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre }} ({{ $p->codigo_barras ?? $p->codigo ?? 'S/C' }})</option>
                        @endforeach
                    </select>
                </div>
            @elseif ($tab === 'utilidades')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                        Tipo Comprobante
                    </label>
                    <select wire:model.live="filtroTipoDocumentoUtilidad"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Facturas y Recibos</option>
                        <option value="FACTURA">Solo Facturas SIAT</option>
                        <option value="RECIBO">Solo Recibos</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                        Cajero / Usuario
                    </label>
                    <select wire:model.live="filtroUsuarioUtilidadId"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Todos los usuarios</option>
                        @foreach ($usuarios as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                        N° de Caja
                    </label>
                    <input type="number" wire:model.live.debounce.300ms="filtroCajaUtilidadId" placeholder="Ej: 1"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                </div>
            @elseif ($tab === 'balance')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                        Tipo Comprobante
                    </label>
                    <select wire:model.live="filtroTipoDocumentoUtilidad"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Facturas y Recibos</option>
                        <option value="FACTURA">Solo Facturas SIAT</option>
                        <option value="RECIBO">Solo Recibos</option>
                    </select>
                </div>
            @elseif ($tab === 'cajas')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                        Usuario / Cajero
                    </label>
                    <select wire:model.live="filtroUsuarioCajaId"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Todos los cajeros</option>
                        @foreach ($usuarios as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase mb-1">
                        Estado de Caja
                    </label>
                    <select wire:model.live="filtroEstadoCaja"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Todos</option>
                        <option value="ABIERTA">Abierta</option>
                        <option value="CERRADA">Cerrada</option>
                    </select>
                </div>
            @endif

            <!-- Acciones: Botón Limpiar y Botón Exportar PDF -->
            <div class="flex items-end gap-2 {{ $tab === 'clientes' ? 'lg:col-span-3' : ($tab === 'inventario' ? '' : '') }}">
                <button type="button" wire:click="limpiarFiltros"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
                    title="Limpiar filtros">
                    <i class="fas fa-rotate-left mr-1"></i> Limpiar
                </button>

                <a href="{{ $this->obtenerUrlPdf() }}" target="_blank"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                    <i class="fas fa-file-pdf text-sm"></i>
                    <span>Exportar PDF</span>
                </a>
            </div>
        </div>

        <!-- Controles Inferiores: Selector de registros por página y buscador por texto -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
            @if ($tab !== 'balance')
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span>Mostrar</span>
                    <select wire:model.live="perPage"
                        class="text-xs rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white py-1 px-2 focus:ring-teal-500 focus:border-teal-500">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span>registros por página</span>
                </div>
            @else
                <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <i class="fas fa-calendar-alt text-teal-600 mr-1"></i>
                    Balance consolidado del {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}
                </div>
            @endif

            @if ($tab !== 'cajas')
                <div class="w-full sm:w-72 relative">
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="{{ $tab === 'inventario' ? 'Buscar medicamento / código...' : ($tab === 'utilidades' ? 'Buscar factura, recibo, cliente o NIT...' : ($tab === 'balance' ? 'Buscar lote, medicamento, recibo, cajero...' : 'Buscar cliente / NIT...')) }}"
                        class="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white pl-9 pr-8 focus:border-teal-500 focus:ring-teal-500">
                    <span class="absolute left-3 top-2.5 text-slate-400">
                        <i class="fas fa-search text-xs"></i>
                    </span>
                    @if ($search)
                        <button type="button" wire:click="$set('search', '')" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- 4. Tablas Clásicas Enmarcadas con Bordes y Semáforos Sólidos -->
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            @if ($tab === 'inventario')
                <!-- TABLA 1: INVENTARIO & KARDEX -->
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-800/50 text-slate-500 uppercase text-[11px] tracking-wider font-semibold">
                            <th class="py-3 px-4 text-center">Código</th>
                            <th class="py-3 px-4">Producto / Presentación</th>
                            <th class="py-3 px-3 text-right">Stock Inicial</th>
                            <th class="py-3 px-3 text-right">Ingresos</th>
                            <th class="py-3 px-3 text-right">Salidas</th>
                            <th class="py-3 px-3 text-right font-bold">Stock Final</th>
                            <th class="py-3 px-3 text-right">P. Compra</th>
                            <th class="py-3 px-3 text-right">P. Venta</th>
                            <th class="py-3 px-3 text-right font-bold">Val. Compra</th>
                            <th class="py-3 px-4 text-right font-bold text-teal-600 dark:text-teal-400">Val. Venta</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                        @forelse ($items as $row)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 text-center font-mono text-slate-500">
                                    {{ $row['producto']->codigo_barras ?? $row['producto']->codigo ?? 'S/C' }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $row['producto']->nombre }}</div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $row['producto']->presentacion ?? $row['producto']->unidad ?? 'Unidad' }}
                                        @if($row['producto']->principio_activo)
                                            &bull; {{ $row['producto']->principio_activo }}
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono">{{ number_format($row['stock_inicial'], 0) }}</td>
                                <td class="py-3 px-3 text-right font-mono font-semibold text-emerald-600 dark:text-emerald-400">
                                    +{{ number_format($row['ingresos'], 0) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-semibold text-rose-600 dark:text-rose-400">
                                    -{{ number_format($row['salidas'], 0) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-extrabold text-slate-900 dark:text-white bg-slate-50/50 dark:bg-slate-800/30">
                                    {{ number_format($row['stock_final'], 0) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono">Bs. {{ number_format($row['precio_compra'], 2) }}</td>
                                <td class="py-3 px-3 text-right font-mono">Bs. {{ number_format($row['precio_venta'], 2) }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-slate-800 dark:text-slate-200">
                                    Bs. {{ number_format($row['valor_compra'], 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-extrabold text-teal-600 dark:text-teal-400">
                                    Bs. {{ number_format($row['valor_venta'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-400">
                                    <i class="fas fa-boxes text-3xl mb-2 text-slate-300"></i>
                                    <div>No se encontraron registros de inventario para el periodo y filtros indicados.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif ($tab === 'utilidades')
                <!-- TABLA 2: UTILIDADES & FACTURACIÓN / RECIBOS -->
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-800/50 text-slate-500 uppercase text-[11px] tracking-wider font-semibold">
                            <th class="py-3 px-4 text-center">Comprobante</th>
                            <th class="py-3 px-4">Fecha / Hora</th>
                            <th class="py-3 px-4">Cajero / Usuario</th>
                            <th class="py-3 px-3 text-center">Caja</th>
                            <th class="py-3 px-4">Cliente (NIT)</th>
                            <th class="py-3 px-3 text-right font-bold">Venta Total</th>
                            <th class="py-3 px-3 text-right">Costo Lote</th>
                            <th class="py-3 px-3 text-right font-bold text-emerald-600 dark:text-emerald-400">Utilidad</th>
                            <th class="py-3 px-3 text-center">Margen</th>
                            <th class="py-3 px-3 text-right">Efectivo</th>
                            <th class="py-3 px-3 text-right">QR / Transf.</th>
                            <th class="py-3 px-3 text-center">Lotes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                        @forelse ($items as $row)
                            @php $f = $row['factura']; @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 text-center">
                                    @if ($f->esRecibo())
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            RECIBO
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300">
                                            FACTURA
                                        </span>
                                    @endif
                                    <div class="font-mono font-bold text-slate-900 dark:text-white mt-0.5">
                                        #{{ $f->numeroComprobante() }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-500">
                                    {{ \Carbon\Carbon::parse($f->fecha)->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-800 dark:text-slate-200">
                                    {{ $f->usuarioCreador->name ?? 'Usuario Sistema' }}
                                </td>
                                <td class="py-3 px-3 text-center font-mono">
                                    @if($f->caja_id)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                                            C#{{ $f->caja_id }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">--</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900 dark:text-white truncate max-w-[180px]">{{ $f->razon_social }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">NIT/CI: {{ $f->nit }}</div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-extrabold text-slate-900 dark:text-white">
                                    Bs. {{ number_format($f->total, 2) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-500">
                                    Bs. {{ number_format($row['costo'], 2) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-extrabold {{ $row['utilidad'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600' }}">
                                    Bs. {{ number_format($row['utilidad'], 2) }}
                                </td>
                                <td class="py-3 px-3 text-center font-mono font-bold {{ $row['margen'] >= 20 ? 'text-emerald-600' : ($row['margen'] >= 0 ? 'text-amber-500' : 'text-rose-600') }}">
                                    {{ number_format($row['margen'], 1) }}%
                                </td>
                                <td class="py-3 px-3 text-right font-mono">
                                    Bs. {{ number_format($row['efectivo'], 2) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono">
                                    Bs. {{ number_format($row['qr'] + $row['transferencia'], 2) }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <button type="button"
                                            wire:click="verDetalleUtilidad({{ $f->id }})"
                                            title="Auditar desglose de utilidad por lote despachado"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-teal-50 dark:bg-teal-900/30 text-teal-700 dark:text-teal-300 hover:bg-teal-100 dark:hover:bg-teal-900/50 text-[11px] font-semibold transition cursor-pointer">
                                        <i class="fas fa-boxes text-[10px]"></i>
                                        <span>{{ $row['cantidad_lotes'] }}</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="py-12 text-center text-slate-400">
                                    <i class="fas fa-file-invoice-dollar text-3xl mb-2 text-slate-300"></i>
                                    <div>No se registraron facturas validadas ni recibos activos en el rango de fechas seleccionado.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif ($tab === 'balance' && $balanceData)
                <!-- BALANCE GENERAL: ESTADO CONSOLIDADO + GASTOS LOTES + CAJAS + VENTAS -->
                @php
                    $res = $balanceData['resumen'];
                    $flujoPos = $res['utilidad_neta_flujo'] >= 0;
                    $operPos = $res['utilidad_operativa_real'] >= 0;
                @endphp
                <div class="p-5 space-y-6">
                    <!-- 1. Estado de Resultados Consolidado del Periodo -->
                    <div class="space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-teal-600 text-white inline-flex items-center justify-center text-[11px]">1</span>
                            Resumen Consolidado de Ingresos vs Egresos del Periodo
                        </h3>
                        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 text-slate-500 uppercase text-[11px] font-bold">
                                        <th class="py-2.5 px-4">Concepto</th>
                                        <th class="py-2.5 px-4">Detalle / Desglose</th>
                                        <th class="py-2.5 px-4 text-right w-44">Monto (Bs.)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                    <tr>
                                        <td class="py-2.5 px-4 font-bold text-slate-800 dark:text-white">(+) Ingresos por Ventas (Facturas + Recibos)</td>
                                        <td class="py-2.5 px-4 text-slate-500 font-mono text-[11px]">
                                            {{ $res['cantidad_facturas_siat'] }} Fact. / {{ $res['cantidad_recibos'] }} Rec. &bull;
                                            Ef: Bs. {{ number_format($res['total_efectivo'], 2) }} | QR: Bs. {{ number_format($res['total_qr'], 2) }} | Tr: Bs. {{ number_format($res['total_transferencia'], 2) }}
                                        </td>
                                        <td class="py-2.5 px-4 text-right font-mono font-bold text-teal-700 dark:text-teal-400">
                                            Bs. {{ number_format($res['total_ingresos_ventas'], 2) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-slate-50/60 dark:bg-slate-800/30">
                                        <td class="py-2 px-4 pl-8 text-slate-600 dark:text-slate-400">
                                            <i class="fas fa-level-up-alt fa-rotate-90 mr-1.5 text-emerald-600"></i>
                                            Ganancia Bruta Real de Ventas (Costo lotes vendidos: Bs. {{ number_format($res['total_costo_lotes_vendidos'], 2) }})
                                        </td>
                                        <td class="py-2 px-4 text-slate-500 font-mono text-[11px]">Margen bruto s/ venta: {{ number_format($res['margen_bruto_ventas'], 1) }}%</td>
                                        <td class="py-2 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                            Bs. {{ number_format($res['ganancia_bruta_ventas'], 2) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2.5 px-4 font-bold text-slate-800 dark:text-white">(+) Otros Ingresos de Caja</td>
                                        <td class="py-2.5 px-4 text-slate-500 text-[11px]">Ingresos menores registrados en {{ $res['cantidad_cajas'] }} turno(s) de caja</td>
                                        <td class="py-2.5 px-4 text-right font-mono font-bold text-teal-700 dark:text-teal-400">
                                            Bs. {{ number_format($res['total_otros_ingresos_caja'], 2) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-teal-50/60 dark:bg-teal-950/30 font-bold">
                                        <td class="py-2.5 px-4 text-teal-900 dark:text-teal-200 uppercase">Total Ingresos del Periodo</td>
                                        <td class="py-2.5 px-4 text-teal-800/80 dark:text-teal-300/80 text-[11px]">Ventas + Otros Ingresos de Caja</td>
                                        <td class="py-2.5 px-4 text-right font-mono text-sm font-extrabold text-teal-800 dark:text-teal-300">
                                            Bs. {{ number_format($res['total_ingresos'], 2) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2.5 px-4 font-bold text-slate-800 dark:text-white">(-) Gastos por Ingresos / Compras de Lotes</td>
                                        <td class="py-2.5 px-4 text-slate-500 text-[11px]">
                                            {{ $res['cantidad_lotes_ingresados'] }} ingreso(s) de lote &bull; {{ number_format($res['total_unidades_lotes'], 0) }} unidades adquiridas
                                        </td>
                                        <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-600 dark:text-rose-400">
                                            -Bs. {{ number_format($res['total_gastos_lotes'], 2) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2.5 px-4 font-bold text-slate-800 dark:text-white">(-) Egresos / Salidas de Caja</td>
                                        <td class="py-2.5 px-4 text-slate-500 text-[11px]">Gastos y salidas registradas en {{ $res['cajas_con_egresos'] }} caja(s)</td>
                                        <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-600 dark:text-rose-400">
                                            -Bs. {{ number_format($res['total_egresos_caja'], 2) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-rose-50/60 dark:bg-rose-950/30 font-bold">
                                        <td class="py-2.5 px-4 text-rose-900 dark:text-rose-200 uppercase">Total Egresos del Periodo</td>
                                        <td class="py-2.5 px-4 text-rose-800/80 dark:text-rose-300/80 text-[11px]">Gastos por Lotes + Egresos de Caja</td>
                                        <td class="py-2.5 px-4 text-right font-mono text-sm font-extrabold text-rose-700 dark:text-rose-300">
                                            -Bs. {{ number_format($res['total_egresos'], 2) }}
                                        </td>
                                    </tr>
                                    <tr class="{{ $flujoPos ? 'bg-emerald-100/70 dark:bg-emerald-950/50' : 'bg-rose-100/70 dark:bg-rose-950/50' }}">
                                        <td class="py-3 px-4 font-extrabold uppercase {{ $flujoPos ? 'text-emerald-900 dark:text-emerald-200' : 'text-rose-900 dark:text-rose-200' }}">
                                            Utilidad Neta del Periodo (Ingresos − Egresos)
                                        </td>
                                        <td class="py-3 px-4 text-[11px] font-semibold {{ $flujoPos ? 'text-emerald-800 dark:text-emerald-300' : 'text-rose-800 dark:text-rose-300' }}">
                                            {{ $flujoPos ? 'Flujo positivo en el rango de fechas' : 'Inversión en lotes y gastos superior a los ingresos del periodo' }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono text-base font-extrabold {{ $flujoPos ? 'text-emerald-800 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                                            Bs. {{ number_format($res['utilidad_neta_flujo'], 2) }}
                                        </td>
                                    </tr>
                                    <tr class="bg-slate-50 dark:bg-slate-800/50">
                                        <td class="py-2.5 px-4 font-bold text-slate-700 dark:text-slate-200">
                                            Referencia: Utilidad Operativa Real (Ganancia Ventas + Otros Ingresos − Egresos Caja)
                                        </td>
                                        <td class="py-2.5 px-4 text-[11px] text-slate-500">Descuenta solo el costo de los lotes vendidos (sin contar stock aún en inventario)</td>
                                        <td class="py-2.5 px-4 text-right font-mono font-extrabold {{ $operPos ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            Bs. {{ number_format($res['utilidad_operativa_real'], 2) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 2. Detalle de Gastos por Ingresos de Lotes -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-rose-600 text-white inline-flex items-center justify-center text-[11px]">2</span>
                                Gastos por Ingresos / Compras de Lotes ({{ $res['cantidad_lotes_ingresados'] }})
                            </h3>
                            <span class="text-xs font-mono font-bold text-rose-600 dark:text-rose-400">
                                Subtotal: Bs. {{ number_format($res['total_gastos_lotes'], 2) }}
                            </span>
                        </div>
                        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl max-h-80 overflow-y-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="sticky top-0 bg-slate-50 dark:bg-slate-800 z-10">
                                    <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 uppercase text-[11px] font-semibold">
                                        <th class="py-2.5 px-3">Fecha / Hora</th>
                                        <th class="py-2.5 px-3">Medicamento</th>
                                        <th class="py-2.5 px-3 text-center">N° Lote</th>
                                        <th class="py-2.5 px-3">Sucursal</th>
                                        <th class="py-2.5 px-3 text-center">Tipo</th>
                                        <th class="py-2.5 px-3 text-right">Cant.</th>
                                        <th class="py-2.5 px-3 text-right">P. Compra</th>
                                        <th class="py-2.5 px-3 text-right text-rose-600 dark:text-rose-400">Total Gasto</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                    @forelse ($balanceData['gastos_lotes'] as $gl)
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                            <td class="py-2 px-3 font-mono text-slate-500">{{ \Carbon\Carbon::parse($gl['fecha'])->format('d/m/Y H:i') }}</td>
                                            <td class="py-2 px-3">
                                                <div class="font-semibold text-slate-900 dark:text-white">{{ $gl['producto'] }}</div>
                                                <div class="text-[10px] text-slate-400 truncate max-w-xs">{{ $gl['descripcion'] }}</div>
                                            </td>
                                            <td class="py-2 px-3 text-center font-mono font-bold text-teal-700 dark:text-teal-400">{{ $gl['numero_lote'] }}</td>
                                            <td class="py-2 px-3 text-slate-600 dark:text-slate-400">{{ $gl['sucursal'] }}</td>
                                            <td class="py-2 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                                    {{ str_replace('_', ' ', $gl['tipo_movimiento']) }}
                                                </span>
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($gl['cantidad'], 0) }}</td>
                                            <td class="py-2 px-3 text-right font-mono">Bs. {{ number_format($gl['costo_unitario'], 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-bold text-rose-600 dark:text-rose-400">Bs. {{ number_format($gl['total_gasto'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="py-6 text-center text-slate-400">No se registraron compras ni ingresos de lotes en este rango de fechas.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 3. Detalle de Turnos de Caja (Otros Ingresos y Egresos) -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-amber-600 text-white inline-flex items-center justify-center text-[11px]">3</span>
                                Turnos de Caja: Cobros, Otros Ingresos y Egresos ({{ $res['cantidad_cajas'] }})
                            </h3>
                            <span class="text-xs font-mono font-bold text-slate-600 dark:text-slate-300">
                                Otros Ing.: <span class="text-teal-600 dark:text-teal-400">Bs. {{ number_format($res['total_otros_ingresos_caja'], 2) }}</span> |
                                Egresos: <span class="text-rose-600 dark:text-rose-400">Bs. {{ number_format($res['total_egresos_caja'], 2) }}</span>
                            </span>
                        </div>
                        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl max-h-72 overflow-y-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="sticky top-0 bg-slate-50 dark:bg-slate-800 z-10">
                                    <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 uppercase text-[11px] font-semibold">
                                        <th class="py-2.5 px-3 text-center">Caja #</th>
                                        <th class="py-2.5 px-3">Cajero / Usuario</th>
                                        <th class="py-2.5 px-3 text-center">Apertura</th>
                                        <th class="py-2.5 px-3 text-center">Estado</th>
                                        <th class="py-2.5 px-3 text-right">Efectivo</th>
                                        <th class="py-2.5 px-3 text-right">QR / Transf.</th>
                                        <th class="py-2.5 px-3 text-right text-teal-600 dark:text-teal-400">Otros Ingresos</th>
                                        <th class="py-2.5 px-3 text-right text-rose-600 dark:text-rose-400">Egresos Caja</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                    @forelse ($balanceData['cajas'] as $cRow)
                                        @php $c = $cRow['caja']; @endphp
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                            <td class="py-2 px-3 text-center font-mono font-bold text-slate-900 dark:text-white">#{{ $c->id }}</td>
                                            <td class="py-2 px-3 font-medium text-slate-800 dark:text-slate-200">{{ $c->usuario->name ?? 'Usuario' }}</td>
                                            <td class="py-2 px-3 text-center font-mono text-slate-500">{{ \Carbon\Carbon::parse($c->fecha_apertura)->format('d/m/Y H:i') }}</td>
                                            <td class="py-2 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $c->estado === 'ABIERTA' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                                    {{ $c->estado }}
                                                </span>
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono">Bs. {{ number_format($cRow['efectivo'], 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono">Bs. {{ number_format($cRow['qr'] + $cRow['transferencia'], 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-bold text-teal-600 dark:text-teal-400">Bs. {{ number_format($cRow['otro_ingreso'], 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-bold text-rose-600 dark:text-rose-400">Bs. {{ number_format($cRow['total_salida'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="py-6 text-center text-slate-400">No se encontraron turnos de caja en este rango de fechas.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 4. Detalle de Ingresos por Ventas con Ganancia Real -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white inline-flex items-center justify-center text-[11px]">4</span>
                                Ingresos por Ventas y Ganancia Real ({{ $res['cantidad_ventas'] }} Comprobantes)
                            </h3>
                            <span class="text-xs font-mono font-bold text-slate-600 dark:text-slate-300">
                                Ventas: <span class="text-teal-600 dark:text-teal-400">Bs. {{ number_format($res['total_ingresos_ventas'], 2) }}</span> |
                                Ganancia: <span class="text-emerald-600 dark:text-emerald-400">Bs. {{ number_format($res['ganancia_bruta_ventas'], 2) }}</span>
                            </span>
                        </div>
                        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl max-h-80 overflow-y-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="sticky top-0 bg-slate-50 dark:bg-slate-800 z-10">
                                    <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500 uppercase text-[11px] font-semibold">
                                        <th class="py-2.5 px-3 text-center">Comprobante</th>
                                        <th class="py-2.5 px-3">Fecha / Hora</th>
                                        <th class="py-2.5 px-3">Cajero / Caja</th>
                                        <th class="py-2.5 px-3">Cliente</th>
                                        <th class="py-2.5 px-3 text-right">Venta Total</th>
                                        <th class="py-2.5 px-3 text-right">Costo Lote</th>
                                        <th class="py-2.5 px-3 text-right text-emerald-600 dark:text-emerald-400">Ganancia Real</th>
                                        <th class="py-2.5 px-3 text-right">Ef / QR+Tr</th>
                                        <th class="py-2.5 px-3 text-center">Auditar</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                    @forelse ($balanceData['ventas'] as $vRow)
                                        @php $f = $vRow['factura']; @endphp
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                            <td class="py-2 px-3 text-center">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $f->esRecibo() ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300' }}">
                                                    {{ $f->esRecibo() ? 'REC' : 'FAC' }}
                                                </span>
                                                <span class="font-mono font-bold text-slate-900 dark:text-white ml-1">#{{ $f->numeroComprobante() }}</span>
                                            </td>
                                            <td class="py-2 px-3 font-mono text-slate-500">{{ \Carbon\Carbon::parse($f->fecha)->format('d/m/Y H:i') }}</td>
                                            <td class="py-2 px-3">
                                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $f->usuarioCreador->name ?? 'Sistema' }}</span>
                                                <span class="text-[10px] font-mono text-slate-400 ml-1">{{ $f->caja_id ? '(C#'.$f->caja_id.')' : '' }}</span>
                                            </td>
                                            <td class="py-2 px-3 truncate max-w-[160px]">{{ $f->razon_social }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900 dark:text-white">Bs. {{ number_format($vRow['monto_venta'], 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono text-slate-500">Bs. {{ number_format($vRow['costo_lote'], 2) }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-extrabold {{ $vRow['ganancia'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600' }}">
                                                Bs. {{ number_format($vRow['ganancia'], 2) }}
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono text-[11px]">
                                                {{ number_format($vRow['efectivo'], 2) }} / {{ number_format($vRow['qr'] + $vRow['transferencia'], 2) }}
                                            </td>
                                            <td class="py-2 px-3 text-center">
                                                <button type="button"
                                                        wire:click="verDetalleUtilidad({{ $f->id }})"
                                                        title="Ver desglose por lote"
                                                        class="w-7 h-7 rounded-lg bg-teal-50 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400 hover:bg-teal-100 inline-flex items-center justify-center cursor-pointer">
                                                    <i class="fas fa-eye text-[11px]"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="py-6 text-center text-slate-400">No se registraron ventas válidas en este rango de fechas.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @elseif ($tab === 'cajas')
                <!-- TABLA 3: CONTROL DE CAJAS & ARQUEOS -->
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-800/50 text-slate-500 uppercase text-[11px] tracking-wider font-semibold">
                            <th class="py-3 px-4 text-center">Caja #</th>
                            <th class="py-3 px-4">Cajero / Usuario</th>
                            <th class="py-3 px-3 text-center">Apertura</th>
                            <th class="py-3 px-3 text-center">Cierre</th>
                            <th class="py-3 px-3 text-center">Estado</th>
                            <th class="py-3 px-3 text-right">Monto Apertura</th>
                            <th class="py-3 px-3 text-right font-bold text-teal-600 dark:text-teal-400">Efectivo Cobrado</th>
                            <th class="py-3 px-3 text-right">QR</th>
                            <th class="py-3 px-3 text-right">Transferencia</th>
                            <th class="py-3 px-3 text-right font-bold">Monto Cierre</th>
                            <th class="py-3 px-4 text-right font-bold">Cuadre / Dif.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                        @forelse ($items as $row)
                            @php $c = $row['caja']; @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 text-center font-mono font-bold text-slate-900 dark:text-white">
                                    #{{ $c->id }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $c->usuario->name ?? 'Usuario Desconocido' }}</div>
                                    @if($c->puntoVenta)
                                        <div class="text-[11px] text-slate-400">POS: {{ $c->puntoVenta->nombre }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-mono text-slate-500">
                                    {{ \Carbon\Carbon::parse($c->fecha_apertura)->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 px-3 text-center font-mono text-slate-500">
                                    {{ $c->fecha_cierre ? \Carbon\Carbon::parse($c->fecha_cierre)->format('d/m/Y H:i') : '--' }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if($c->estado === 'ABIERTA')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                            ABIERTA
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-300 dark:border-slate-700">
                                            CERRADA
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-mono">Bs. {{ number_format($row['monto_apertura'], 2) }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-teal-600 dark:text-teal-400">
                                    Bs. {{ number_format($row['efectivo'], 2) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono">Bs. {{ number_format($row['qr'], 2) }}</td>
                                <td class="py-3 px-3 text-right font-mono">Bs. {{ number_format($row['transferencia'], 2) }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-slate-900 dark:text-white">
                                    {{ $row['monto_cierre'] !== null ? 'Bs. ' . number_format($row['monto_cierre'], 2) : 'Sin Cerrar' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-extrabold">
                                    @if($row['diferencia'] !== null)
                                        @if(abs($row['diferencia']) < 0.01)
                                            <span class="text-emerald-600 dark:text-emerald-400">Bs. 0.00 (OK)</span>
                                        @elseif($row['diferencia'] > 0)
                                            <span class="text-blue-600 dark:text-blue-400">+Bs. {{ number_format($row['diferencia'], 2) }} (Sob.)</span>
                                        @else
                                            <span class="text-rose-600 dark:text-rose-400">-Bs. {{ number_format(abs($row['diferencia']), 2) }} (Falt.)</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">--</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="py-12 text-center text-slate-400">
                                    <i class="fas fa-cash-register text-3xl mb-2 text-slate-300"></i>
                                    <div>No se encontraron turnos de caja para los filtros seleccionados.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif ($tab === 'clientes')
                <!-- TABLA 4: CLIENTES FRECUENTES -->
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/75 dark:bg-slate-800/50 text-slate-500 uppercase text-[11px] tracking-wider font-semibold">
                            <th class="py-3 px-4 text-center">Rank</th>
                            <th class="py-3 px-4">Razón Social / Nombre del Cliente</th>
                            <th class="py-3 px-4">NIT / Cédula</th>
                            <th class="py-3 px-3 text-center font-bold">N° Facturas</th>
                            <th class="py-3 px-4 text-right font-bold text-teal-600 dark:text-teal-400">Total Comprado</th>
                            <th class="py-3 px-4 text-right">Ticket Promedio</th>
                            <th class="py-3 px-4 text-center">Última Compra</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                        @forelse ($items as $index => $row)
                            @php
                                $rankingNum = ($items->currentPage() - 1) * $items->perPage() + $index + 1;
                                $rankStyle = match($rankingNum) {
                                    1 => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950 dark:text-amber-300',
                                    2 => 'bg-slate-200 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-300',
                                    3 => 'bg-orange-100 text-orange-800 border-orange-300 dark:bg-orange-950 dark:text-orange-300',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold border {{ $rankStyle }}">
                                        {{ $rankingNum }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $row['nombre_cliente'] }}</div>
                                    @if($row['modelo']?->telefono)
                                        <div class="text-[11px] text-slate-400">
                                            <i class="fas fa-phone text-[9px] mr-0.5"></i> {{ $row['modelo']->telefono }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono">
                                    {{ $row['nit_cliente'] }}
                                    @if($row['modelo']?->complemento)
                                        <span class="text-teal-600 dark:text-teal-400 font-bold">-{{ $row['modelo']->complemento }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-mono font-bold text-slate-900 dark:text-white">
                                    {{ $row['total_facturas'] }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-extrabold text-teal-600 dark:text-teal-400">
                                    Bs. {{ number_format($row['total_comprado'], 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    Bs. {{ number_format($row['ticket_promedio'], 2) }}
                                </td>
                                <td class="py-3 px-4 text-center font-mono text-slate-500">
                                    {{ \Carbon\Carbon::parse($row['ultima_compra'])->format('d/m/Y') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <i class="fas fa-users-slash text-3xl mb-2 text-slate-300"></i>
                                    <div>No se encontraron registros de ventas a clientes en el rango de fechas seleccionado.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        <!-- 5. Paginación Clásica con Resultados -->
        @if ($items)
            <div class="p-4 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="text-xs text-slate-500">
                    Mostrando <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $items->firstItem() ?? 0 }}</span>
                    a <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $items->lastItem() ?? 0 }}</span>
                    de <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $items->total() }}</span> registros
                </div>
                <div>
                    {{ $items->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Modal de Auditoría de Utilidad por Lote Despachado -->
    @if ($showDetalleUtilidadModal && $detalleUtilidadData)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 dark:bg-slate-950/80"
             x-data @keydown.escape.window="$wire.cerrarDetalleUtilidad()">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl w-full max-w-4xl overflow-hidden flex flex-col max-h-[90vh]">
                <!-- Cabecera Sobria -->
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl {{ $detalleUtilidadData['es_recibo'] ? 'bg-amber-600' : 'bg-teal-600' }} text-white flex items-center justify-center shrink-0">
                            <i class="fas fa-boxes text-sm"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-white leading-tight">
                                Auditoría de Lotes y Utilidad — {{ $detalleUtilidadData['es_recibo'] ? 'Recibo' : 'Factura' }} #{{ $detalleUtilidadData['numero'] }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $detalleUtilidadData['fecha'] }} &bull; Cajero: {{ $detalleUtilidadData['cajero'] }} &bull; Caja: {{ $detalleUtilidadData['caja_id'] ? 'C#'.$detalleUtilidadData['caja_id'] : 'S/C' }} &bull; {{ $detalleUtilidadData['sucursal'] }}
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="cerrarDetalleUtilidad" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>

                <!-- Tabla de Detalles por Lote -->
                <div class="p-6 overflow-y-auto space-y-4">
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase text-slate-500 font-bold">
                                <tr>
                                    <th class="py-2.5 px-3">Medicamento</th>
                                    <th class="py-2.5 px-3 text-center">Lote Despachado</th>
                                    <th class="py-2.5 px-3 text-right">Cant.</th>
                                    <th class="py-2.5 px-3 text-right">Costo Unit. Lote</th>
                                    <th class="py-2.5 px-3 text-right">Costo Total</th>
                                    <th class="py-2.5 px-3 text-right">P. Venta</th>
                                    <th class="py-2.5 px-3 text-right">Desc.</th>
                                    <th class="py-2.5 px-3 text-right">Venta Línea</th>
                                    <th class="py-2.5 px-3 text-right text-emerald-600 dark:text-emerald-400">Utilidad</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                @foreach ($detalleUtilidadData['lineas'] as $linea)
                                    <tr>
                                        <td class="py-2.5 px-3 font-semibold text-slate-800 dark:text-white">
                                            {{ $linea['producto'] }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-mono">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-teal-700 dark:text-teal-400 font-bold text-[11px]">
                                                {{ $linea['numero_lote'] }}
                                            </span>
                                            <div class="text-[10px] text-slate-400">Vence: {{ $linea['fecha_vencimiento'] }}</div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold">{{ number_format($linea['cantidad'], 0) }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono">Bs. {{ number_format($linea['costo_unitario'], 2) }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-600 dark:text-slate-400">Bs. {{ number_format($linea['costo_linea'], 2) }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono">Bs. {{ number_format($linea['precio_venta'], 2) }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono text-rose-500">
                                            {{ $linea['descuento'] > 0 ? '-Bs. '.number_format($linea['descuento'], 2) : '0.00' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 dark:text-white">Bs. {{ number_format($linea['venta_linea'], 2) }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono font-extrabold {{ $linea['utilidad_linea'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600' }}">
                                            Bs. {{ number_format($linea['utilidad_linea'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Resumen de Cuadre de la Venta -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <span class="block text-[10px] uppercase font-semibold text-slate-500">Venta Total Neta</span>
                            <span class="text-base font-extrabold font-mono text-slate-900 dark:text-white">Bs. {{ number_format($detalleUtilidadData['venta_total'], 2) }}</span>
                            @if ($detalleUtilidadData['descuento_adicional'] > 0)
                                <span class="block text-[10px] text-rose-500 mt-0.5">Desc. adicional: -Bs. {{ number_format($detalleUtilidadData['descuento_adicional'], 2) }}</span>
                            @endif
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <span class="block text-[10px] uppercase font-semibold text-slate-500">Costo Total Lotes</span>
                            <span class="text-base font-extrabold font-mono text-slate-700 dark:text-slate-300">Bs. {{ number_format($detalleUtilidadData['costo_total'], 2) }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                            <span class="block text-[10px] uppercase font-semibold text-emerald-700 dark:text-emerald-400">Utilidad Exacta</span>
                            <span class="text-base font-extrabold font-mono {{ $detalleUtilidadData['utilidad_neta'] >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600' }}">
                                Bs. {{ number_format($detalleUtilidadData['utilidad_neta'], 2) }}
                            </span>
                        </div>
                        <div class="p-3 rounded-xl bg-teal-50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800">
                            <span class="block text-[10px] uppercase font-semibold text-teal-700 dark:text-teal-400">Margen s/ Venta</span>
                            <span class="text-base font-extrabold font-mono text-teal-700 dark:text-teal-300">{{ number_format($detalleUtilidadData['margen'], 1) }}%</span>
                        </div>
                    </div>
                </div>

                <!-- Pie del Modal -->
                <div class="px-6 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex justify-end">
                    <button type="button" wire:click="cerrarDetalleUtilidad"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>