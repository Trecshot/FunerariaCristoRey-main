<x-app-layout>
    <!-- 1. HERO BANNER DE BIENVENIDA CON RELOJ EN VIVO EN TEMUCO -->
    <section class="relative rounded-2xl overflow-hidden bg-gradient-to-r from-[#231b59] via-[#34287d] to-[#4838a3] text-white shadow-lg"
             x-data="{
                 hora: '',
                 fecha: '',
                 actualizarReloj() {
                     const ahora = new Date();
                     this.hora = ahora.toLocaleTimeString('es-CL', { hour: '2-digit', minute: '2-digit' });
                     const f = ahora.toLocaleDateString('es-CL', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                     this.fecha = f.charAt(0).toUpperCase() + f.slice(1);
                 }
             }"
             x-init="actualizarReloj(); setInterval(() => actualizarReloj(), 1000)">

        <!-- Imagen atmosférica de fondo fusionada -->
        <img src="{{ asset('images/hero-cristo-rey.jpg') }}"
             alt="Funeraria Cristo Rey"
             class="absolute inset-0 w-full h-full object-cover object-right opacity-35 mix-blend-luminosity pointer-events-none">
        <div class="absolute inset-0 bg-gradient-to-r from-[#1e174d]/95 via-[#2c226e]/75 to-transparent pointer-events-none"></div>

        <div class="relative z-10 p-6 sm:px-8 sm:py-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">
                    Bienvenido, {{ Auth::user()->name }}
                </h1>
                <p class="text-sm text-indigo-200 font-medium">Tu gestión hace la diferencia</p>
                <p class="text-xs italic text-violet-200/90 pt-1">
                    “Un servicio con respeto, cercanía y profesionalismo”
                </p>
            </div>

            <div class="md:text-right space-y-0.5">
                <p class="text-xs text-indigo-200" x-text="fecha"></p>
                <div class="flex items-center md:justify-end gap-2">
                    <span class="text-3xl sm:text-4xl font-extrabold tracking-tight" x-text="hora"></span>
                    <span class="text-amber-300 text-xl">☀</span>
                </div>
                <p class="text-xs text-indigo-200">Temuco, Chile &nbsp; 12°C</p>
            </div>
        </div>
    </section>

    <!-- 2. FILA DE 6 INDICADORES KPI -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <!-- KPI 1 -->
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0 font-bold text-lg">
                📋
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Servicios del mes</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-slate-900">{{ $serviciosMes }}</span>
                    <span class="text-[11px] font-bold text-emerald-600">↑ +8%</span>
                </div>
                <p class="text-[10px] text-slate-400">(vs. mes anterior)</p>
            </div>
        </div>

        <!-- KPI 2 -->
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-violet-100 text-violet-700 flex items-center justify-center shrink-0 font-bold text-lg">
                👥
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Familias atendidas</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-slate-900">{{ $familiasAtendidas }}</span>
                    <span class="text-[11px] font-bold text-emerald-600">↑ +6%</span>
                </div>
            </div>
        </div>

        <!-- KPI 3 -->
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0 font-extrabold text-lg">
                $
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Ingresos del mes</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-lg font-extrabold text-slate-900">${{ number_format($ingresosMes, 0, ',', '.') }}</span>
                    <span class="text-[10px] font-bold text-emerald-600">↑ +2%</span>
                </div>
            </div>
        </div>

        <!-- KPI 4 -->
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 font-bold text-lg">
                💳
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Saldo por cobrar</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-lg font-extrabold text-slate-900">${{ number_format($saldoPorCobrar, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- KPI 5 -->
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center shrink-0 font-bold text-lg">
                ⚰️
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Urnas disponibles</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-slate-900">{{ $urnasDisponibles }}</span>
                    <span class="text-[11px] font-bold text-indigo-600">Salón/Taller</span>
                </div>
            </div>
        </div>

        <!-- KPI 6 -->
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 font-bold text-lg">
                🚐
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-500">Vehículos disponibles</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-extrabold text-slate-900">{{ $vehiculosDisponibles }}/{{ $vehiculos->count() }}</span>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Operativos</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. SERVICIOS QUE REQUIEREN ATENCIÓN + CALENDARIO DE HOY -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Izquierda: Servicios que requieren atención -->
        <div class="lg:col-span-8 bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-sm sm:text-base text-slate-800 flex items-center gap-2">
                    <span class="text-rose-600">▲</span> Servicios que requieren atención
                </h2>
                @if(Auth::user()->tieneRol(['admin', 'coordinador', 'chofer', 'finanzas']))
                    <a href="{{ route('expedientes.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver todos →</a>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                @php
                    $expCritico = $alertasSeremi->first() ?? $expedientesActivos->first();
                    $expPendientePago = $expedientesActivos->where('saldo_pendiente', '>', 0)->first();
                    $expDocumentos = $expedientesActivos->filter(fn($e) => ($e->documentos_count ?? 0) < 2)->first() ?? $expedientesActivos->last();
                @endphp

                <!-- Tarjeta Roja CRÍTICO -->
                <div class="rounded-xl bg-rose-50/90 border border-rose-200 p-3.5 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-xs text-rose-950 flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span>
                            {{ $expCritico->folio ?? 'EXP-2026-0001' }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold">CRÍTICO</span>
                    </div>
                    <p class="text-xs font-semibold text-rose-900">
                        {{ $expCritico ? 'Control Plazo Sanitario Seremi (48 hrs)' : 'Falta Resolución de Traslado Seremi' }}
                    </p>
                    <p class="text-[11px] text-rose-700">
                        🕒 {{ $expCritico && $expCritico->limite_legal_seremi_at ? 'Vence: ' . $expCritico->limite_legal_seremi_at->format('d/m H:i') : 'Sin alertas críticas inmediatas' }}
                    </p>
                </div>

                <!-- Tarjeta Amarilla PENDIENTE -->
                <div class="rounded-xl bg-amber-50/90 border border-amber-200 p-3.5 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-xs text-amber-950 flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            {{ $expPendientePago->folio ?? 'Sin saldos' }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-amber-500 text-white text-[10px] font-bold">PENDIENTE</span>
                    </div>
                    <p class="text-xs font-semibold text-amber-900">
                        @if($expPendientePago)
                            Pago pendiente: ${{ number_format($expPendientePago->saldo_pendiente, 0, ',', '.') }}
                        @else
                            Todos los servicios activos al día
                        @endif
                    </p>
                    <p class="text-[11px] text-amber-800">
                        🕒 {{ $expPendientePago ? 'Velatorio: ' . $expPendientePago->fecha_inicio_velatorio->format('d/m H:i') . ' hrs' : 'Caja conciliada' }}
                    </p>
                </div>

                <!-- Tarjeta Azul DOCUMENTOS -->
                <div class="rounded-xl bg-indigo-50/90 border border-indigo-200 p-3.5 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-xs text-indigo-950 flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                            {{ $expDocumentos->folio ?? 'Al día' }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-bold">DOCUMENTOS</span>
                    </div>
                    <p class="text-xs font-semibold text-indigo-900">
                        {{ $expDocumentos && $expDocumentos->fallecido?->intervencion_sml ? 'Verificar Oficio Fiscalía (SML)' : 'Carpeta legal en revisión' }}
                    </p>
                    <p class="text-[11px] text-indigo-700">
                        🕒 {{ $expDocumentos ? 'Cortejo: ' . $expDocumentos->fecha_cortejo->format('d/m H:i') . ' hrs' : 'Sin pendientes' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Derecha: Calendario de Hoy -->
        <div class="lg:col-span-4 bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-sm sm:text-base text-slate-800 flex items-center gap-2">
                    <span>📅</span> Calendario operacional
                </h2>
                @if(Auth::user()->tieneRol(['admin', 'coordinador', 'chofer', 'finanzas']))
                    <a href="{{ route('calendario.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver calendario →</a>
                @endif
            </div>

            <div class="space-y-2.5 text-xs">
                @forelse($expedientesActivos->take(4) as $agenda)
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100 last:border-0">
                        <div class="flex items-start gap-2.5">
                            <span class="font-bold text-slate-500 w-11 shrink-0">{{ $agenda->fecha_cortejo->format('H:i') }}</span>
                            <div>
                                <p class="font-bold text-slate-800">• Cortejo {{ $agenda->folio }}</p>
                                <p class="text-[11px] text-slate-500">{{ $agenda->cementerio_destino }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-bold shrink-0">
                            {{ \App\Support\Etiquetas::texto($agenda->estado_expediente) }}
                        </span>
                    </div>
                @empty
                    <p class="text-slate-500 py-4 text-center">No hay cortejos programados para hoy.</p>
                @endforelse
            </div>
        </div>
    </section>

    <!-- 4. FILA DE 3 GRÁFICOS ANALÍTICOS (Chart.js) -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Gráfico 1: Servicios por mes -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
            <h3 class="font-bold text-sm text-slate-800 mb-3">
                📊 Servicios por mes <span class="text-xs font-normal text-slate-400">(Últimos 6 meses)</span>
            </h3>
            <div class="h-44">
                <canvas id="chartServiciosMes"></canvas>
            </div>
        </div>

        <!-- Gráfico 2: Servicios por tipo de convenio -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
            <h3 class="font-bold text-sm text-slate-800 mb-3">💲 Servicios por tipo de convenio</h3>
            <div class="h-44 flex items-center justify-center">
                <canvas id="chartConvenios"></canvas>
            </div>
        </div>

        <!-- Gráfico 3: Estado de expedientes -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
            <h3 class="font-bold text-sm text-slate-800 mb-3">🕒 Estado de expedientes</h3>
            <div class="h-44 flex items-center justify-center">
                <canvas id="chartEstados"></canvas>
            </div>
        </div>
    </section>

    <!-- 5. FILA DE 3 TABLAS OPERATIVAS -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Tabla 1: Últimos servicios registrados -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 overflow-x-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-sm text-slate-800">Últimos servicios registrados</h3>
                @if(Auth::user()->tieneRol(['admin', 'coordinador', 'chofer', 'finanzas']))
                    <a href="{{ route('expedientes.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver todos →</a>
                @endif
            </div>
            <table class="w-full text-xs text-left">
                <thead class="text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2">Folio</th>
                        <th class="py-2">Fallecido</th>
                        <th class="py-2">Estado</th>
                        <th class="py-2 text-right">Fecha</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($ultimosServicios as $srv)
                        @php
                            $puedeVerExpediente = Auth::user()->tieneRol(['admin', 'coordinador', 'finanzas'])
                                || (int) $srv->chofer_id === (int) Auth::id()
                                || (int) $srv->ayudante_id === (int) Auth::id();
                        @endphp
                        <tr>
                            <td class="py-2.5 font-bold text-indigo-900">
                                @if($puedeVerExpediente)
                                    <a href="{{ route('expedientes.show', $srv) }}" class="hover:underline">{{ $srv->folio }}</a>
                                @else
                                    <span>{{ $srv->folio }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 text-slate-700">{{ Str::limit($srv->fallecido?->nombre_completo ?? 'Sin registro', 18) }}</td>
                            <td class="py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $srv->estado_expediente === 'CERRADO' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' }}">
                                    {{ \App\Support\Etiquetas::texto($srv->estado_expediente) }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right text-slate-500">{{ $srv->created_at->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Tabla 2: Cobranzas pendientes (10 / 20 / 30+ días) -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 overflow-x-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-sm text-slate-800">Cobranzas pendientes</h3>
                @if(Auth::user()->tieneRol(['admin', 'coordinador', 'finanzas']))
                    <a href="{{ route('cobranzas.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver todas →</a>
                @endif
            </div>
            <table class="w-full text-xs text-left">
                <thead class="text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2">Servicio</th>
                        <th class="py-2">Familia</th>
                        <th class="py-2">Saldo</th>
                        <th class="py-2 text-right">Días</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cobranzasPendientes as $cob)
                        @php
                            $badgeDias = $cob->dias_atraso >= 30 ? 'bg-rose-100 text-rose-800' : ($cob->dias_atraso >= 15 ? 'bg-amber-100 text-amber-800' : 'bg-yellow-100 text-yellow-800');
                        @endphp
                        <tr>
                            <td class="py-2.5 font-bold text-slate-800">{{ $cob->folio }}</td>
                            <td class="py-2.5 text-slate-600">{{ Str::limit($cob->cliente?->nombre_completo ?? 'Sin registro', 16) }}</td>
                            <td class="py-2.5 font-bold text-slate-900">${{ number_format($cob->saldo_pendiente, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right">
                                <span class="px-2 py-0.5 rounded font-bold {{ $badgeDias }}">{{ $cob->dias_atraso }} d</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-slate-400">No hay saldos vencidos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tabla 3: Stock crítico de urnas -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 overflow-x-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-sm text-slate-800">Stock crítico de urnas</h3>
                @if(Auth::user()->tieneRol(['admin', 'coordinador', 'bodega']))
                    <a href="{{ route('urnas.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver inventario →</a>
                @endif
            </div>
            <table class="w-full text-xs text-left">
                <thead class="text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2">Modelo</th>
                        <th class="py-2">Color</th>
                        <th class="py-2 text-center">Stock</th>
                        <th class="py-2 text-right">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($urnasStockCritico as $u)
                        @php
                            $totalU = $u->stock_salon + $u->stock_taller;
                            $estadoStock = $totalU <= 2 ? ['Crítico', 'bg-rose-100 text-rose-800'] : ($totalU <= 4 ? ['Bajo Stock', 'bg-amber-100 text-amber-800'] : ['Disponible', 'bg-emerald-100 text-emerald-800']);
                        @endphp
                        <tr>
                            <td class="py-2.5 font-bold text-slate-800">{{ Str::limit($u->modelo, 18) }}</td>
                            <td class="py-2.5 text-slate-600">{{ $u->color }}</td>
                            <td class="py-2.5 text-center font-bold">{{ $totalU }}</td>
                            <td class="py-2.5 text-right">
                                <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $estadoStock[1] }}">{{ $estadoStock[0] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- 6. FILA INFERIOR: ACTIVIDAD RECIENTE + SEMÁFORO DOCUMENTAL + VEHÍCULOS EN SERVICIO -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Panel 1: Actividad Reciente -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 overflow-x-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-sm text-slate-800">Actividad reciente</h3>
                @if(Auth::user()->tieneRol(['admin']))
                    <a href="{{ route('bitacora.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver toda la actividad →</a>
                @endif
            </div>
            <div class="space-y-2.5 text-xs">
                @foreach($bitacora as $log)
                    <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100 last:border-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-slate-400 font-mono text-[11px]">{{ $log->created_at->format('H:i') }}</span>
                            <span class="font-semibold text-slate-800 truncate">{{ $log->usuario->name ?? 'Sistema' }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded font-bold text-[10px] shrink-0 {{ $log->claseBadgeAccion() }}">{{ $log->etiquetaAccion() }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Panel 2: Semáforo Documental -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-sm text-slate-800">Semáforo documental</h3>
                @if(Auth::user()->tieneRol(['admin', 'coordinador', 'finanzas']))
                    <a href="{{ route('documentos.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver detalle →</a>
                @endif
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-rose-50/70 border border-rose-100">
                    <div class="flex items-center gap-3">
                        <span class="w-4 h-4 rounded-full bg-rose-600 shadow-sm"></span>
                        <span class="text-xl font-extrabold text-rose-700">{{ $semaforoCriticos }}</span>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Críticos</p>
                            <p class="text-[11px] text-slate-500">Requiere acción inmediata (&lt; 3 hrs)</p>
                        </div>
                    </div>
                    @if(Auth::user()->tieneRol(['admin', 'coordinador', 'chofer', 'finanzas']))
                        <a href="{{ route('expedientes.index', ['urgente_seremi' => 1]) }}" class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50">Ver</a>
                    @endif
                </div>

                <div class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50/70 border border-amber-100">
                    <div class="flex items-center gap-3">
                        <span class="w-4 h-4 rounded-full bg-amber-400 shadow-sm"></span>
                        <span class="text-xl font-extrabold text-amber-700">{{ $semaforoPendientes }}</span>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Pendientes</p>
                            <p class="text-[11px] text-slate-500">Documentos incompletos</p>
                        </div>
                    </div>
                    @if(Auth::user()->tieneRol(['admin', 'coordinador', 'chofer', 'finanzas']))
                        <a href="{{ route('expedientes.index') }}" class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50">Ver</a>
                    @endif
                </div>

                <div class="flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-100">
                    <div class="flex items-center gap-3">
                        <span class="w-4 h-4 rounded-full bg-emerald-500 shadow-sm"></span>
                        <span class="text-xl font-extrabold text-emerald-700">{{ $semaforoCompletos }}</span>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Completos</p>
                            <p class="text-[11px] text-slate-500">Sin observaciones legales</p>
                        </div>
                    </div>
                    @if(Auth::user()->tieneRol(['admin', 'coordinador', 'chofer', 'finanzas']))
                        <a href="{{ route('expedientes.index') }}" class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50">Ver</a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Panel 3: Vehículos en servicio -->
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 overflow-x-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-sm text-slate-800">Vehículos en servicio</h3>
                @if(Auth::user()->tieneRol(['admin', 'coordinador', 'chofer', 'bodega']))
                    <a href="{{ route('vehiculos.index') }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ver flota →</a>
                @endif
            </div>
            <table class="w-full text-xs text-left">
                <thead class="text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2">Patente</th>
                        <th class="py-2">Modelo</th>
                        <th class="py-2">Tipo</th>
                        <th class="py-2 text-right">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($vehiculos as $veh)
                        @php
                            $badgeVeh = $veh->estado_vehiculo === 'DISPONIBLE'
                                ? 'bg-emerald-100 text-emerald-800'
                                : ($veh->estado_vehiculo === 'EN_SERVICIO' ? 'bg-indigo-100 text-indigo-800' : 'bg-amber-100 text-amber-800');
                        @endphp
                        <tr>
                            <td class="py-2.5 font-bold text-slate-800">{{ $veh->patente }}</td>
                            <td class="py-2.5 text-slate-600">{{ Str::limit($veh->marca_modelo, 16) }}</td>
                            <td class="py-2.5 text-slate-500">{{ \App\Support\Etiquetas::texto($veh->tipo_vehiculo ?? 'CARROZA') }}</td>
                            <td class="py-2.5 text-right">
                                <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $badgeVeh }}">{{ \App\Support\Etiquetas::texto($veh->estado_vehiculo) }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- Scripts de Gráficos Interactivos (Chart.js) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Barras: Servicios por mes
            new Chart(document.getElementById('chartServiciosMes'), {
                type: 'bar',
                data: {
                    labels: @json($mesesLabels),
                    datasets: [{
                        label: 'Servicios',
                        data: @json($mesesValores),
                        backgroundColor: '#5c4db8',
                        borderRadius: 6,
                        barThickness: 24
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 10 } }, grid: { color: '#f1f5f9' } },
                        x: { ticks: { font: { size: 11 } }, grid: { display: false } }
                    }
                }
            });

            // 2. Dona: Servicios por tipo de convenio
            new Chart(document.getElementById('chartConvenios'), {
                type: 'doughnut',
                data: {
                    labels: @json(array_keys($conveniosStats)),
                    datasets: [{
                        data: @json(array_values($conveniosStats)),
                        backgroundColor: ['#4f46e5', '#8b5cf6', '#f59e0b', '#ec4899', '#94a3b8'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } }
                    }
                }
            });

            // 3. Dona: Estado de expedientes
            new Chart(document.getElementById('chartEstados'), {
                type: 'doughnut',
                data: {
                    labels: ['Completados', 'En proceso', 'Abiertos'],
                    datasets: [{
                        data: [{{ $estadosStats['completados'] }}, {{ $estadosStats['en_proceso'] }}, {{ $estadosStats['pendientes'] }}],
                        backgroundColor: ['#10b981', '#6366f1', '#f59e0b'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } }
                    }
                }
            });
        });
    </script>
</x-app-layout>