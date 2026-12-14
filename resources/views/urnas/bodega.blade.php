<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-indigo-950">Bodega y Kardex de Movimientos</h2>
                <p class="text-xs text-slate-500">Control de ingresos de proveedores (San Javier / Santiago), traspasos a Salón y salidas de inventario</p>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <span class="px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-900 font-bold">Salón: {{ $totalSalon }}/24</span>
                <span class="px-3 py-1.5 rounded-xl bg-indigo-100 text-indigo-900 font-bold">Taller: {{ $totalTaller }}</span>
            </div>
        </div>
    </x-slot>

    <!-- Formularios Operativos de Bodega: Entrada Proveedor + Traspaso + Salida -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Tarjeta 1: Entrada de Inventario (Proveedor) -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 space-y-3">
            <h3 class="font-bold text-sm text-indigo-950">📥 Registrar Entrada de Proveedor (San Javier / Santiago)</h3>
            <form method="POST" action="{{ $urnas->isNotEmpty() ? route('urnas.reponer', $urnas->first()) : '#' }}"
                  onsubmit="if (this.urna_select.selectedOptions[0] && this.urna_select.selectedOptions[0].dataset.action) { this.action = this.urna_select.selectedOptions[0].dataset.action; }"
                  class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                @csrf
                <div class="sm:col-span-2">
                    <label class="font-semibold">Modelo de Urna *</label>
                    <select name="urna_select" required class="w-full mt-1 rounded-xl border-slate-300" @disabled($urnas->isEmpty())>
                        @foreach($urnas as $u)
                            <option value="{{ $u->getRouteKey() }}" data-action="{{ route('urnas.reponer', $u) }}">{{ $u->modelo }} ({{ $u->codigo_sku }}) — Actual: {{ $u->stock_salon + $u->stock_taller }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Proveedor *</label>
                    <select name="proveedor" class="w-full mt-1 rounded-xl border-slate-300">
                        <option value="SAN_JAVIER">Fábrica San Javier (Flexible)</option>
                        <option value="SANTIAGO">Fábrica Santiago (Mín. 24 uds)</option>
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Destino Recepción *</label>
                    <select name="destino" class="w-full mt-1 rounded-xl border-slate-300">
                        <option value="TALLER">Bodega Taller</option>
                        <option value="SALON">Salón Calle Blanco</option>
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Cantidad a Ingresar *</label>
                    <input type="number" name="cantidad" value="4" min="1" required class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div>
                    <label class="font-semibold">N° Guía / Observación</label>
                    <input type="text" name="observacion" placeholder="Guía despacho #..." class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" @disabled($urnas->isEmpty()) class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold rounded-xl">
                        Registrar Entrada en Kardex
                    </button>
                </div>
            </form>
        </div>

        <!-- Tarjeta 2: Salida / Reposición Externa -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 space-y-3">
            <h3 class="font-bold text-sm text-indigo-950">📤 Registrar Salida / Ajuste de Bodega</h3>
            <form method="POST" action="{{ $urnas->isNotEmpty() ? route('urnas.salida', $urnas->first()) : '#' }}"
                  onsubmit="if (this.urna_select.selectedOptions[0] && this.urna_select.selectedOptions[0].dataset.action) { this.action = this.urna_select.selectedOptions[0].dataset.action; }"
                  class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                @csrf
                <div class="sm:col-span-2">
                    <label class="font-semibold">Modelo de Urna *</label>
                    <select name="urna_select" required class="w-full mt-1 rounded-xl border-slate-300" @disabled($urnas->isEmpty())>
                        @foreach($urnas as $u)
                            <option value="{{ $u->getRouteKey() }}" data-action="{{ route('urnas.salida', $u) }}">{{ $u->modelo }} — Salón: {{ $u->stock_salon }} / Taller: {{ $u->stock_taller }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Ubicación Origen *</label>
                    <select name="ubicacion" class="w-full mt-1 rounded-xl border-slate-300">
                        <option value="TALLER">Bodega Taller</option>
                        <option value="SALON">Salón Calle Blanco</option>
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Cantidad *</label>
                    <input type="number" name="cantidad" value="1" min="1" required class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="font-semibold">Motivo (Reposición / Traslado externo / Ajuste) *</label>
                    <input type="text" name="motivo" required placeholder="Ej: Reposición de stock o envío a sucursal" class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" @disabled($urnas->isEmpty()) class="px-5 py-2 bg-[#34287d] hover:bg-[#231b59] disabled:opacity-50 text-white font-bold rounded-xl">
                        Registrar Salida en Kardex
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filtros Kardex -->
    <form method="GET" action="{{ route('bodega.index') }}" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 flex flex-wrap gap-3 text-xs">
        <select name="urna_id" class="rounded-xl border-slate-300">
            <option value="">Todas las urnas</option>
            @foreach($urnas as $u)
                <option value="{{ $u->id }}" {{ request('urna_id') == $u->id ? 'selected' : '' }}>{{ $u->modelo }} ({{ $u->codigo_sku }})</option>
            @endforeach
        </select>

        <select name="tipo_movimiento" class="rounded-xl border-slate-300">
            <option value="">Todos los movimientos</option>
            <option value="INGRESO_PROVEEDOR" {{ request('tipo_movimiento') === 'INGRESO_PROVEEDOR' ? 'selected' : '' }}>Ingresos Proveedor</option>
            <option value="TRASPASO_TALLER_SALON" {{ request('tipo_movimiento') === 'TRASPASO_TALLER_SALON' ? 'selected' : '' }}>Traspaso Taller → Salón</option>
            <option value="REBAJA_VENTA" {{ request('tipo_movimiento') === 'REBAJA_VENTA' ? 'selected' : '' }}>Salida por Servicio Funerario</option>
            <option value="AJUSTE_INVENTARIO" {{ request('tipo_movimiento') === 'AJUSTE_INVENTARIO' ? 'selected' : '' }}>Ajuste / Reposición</option>
            <option value="DEVOLUCION_ANULACION" {{ request('tipo_movimiento') === 'DEVOLUCION_ANULACION' ? 'selected' : '' }}>Reingreso por cambio / anulación</option>
        </select>

        <button type="submit" class="px-4 py-2 bg-[#34287d] text-white font-bold rounded-xl">Filtrar Kardex</button>
        <a href="{{ route('bodega.index') }}" class="px-4 py-2 bg-slate-200 rounded-xl font-semibold">Limpiar</a>
    </form>

    <!-- Tabla Kardex Histórico Completo -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#231b56] text-white uppercase">
                <tr>
                    <th class="px-4 py-3">Fecha / Hora</th>
                    <th class="px-4 py-3">Tipo Movimiento</th>
                    <th class="px-4 py-3">Urna</th>
                    <th class="px-4 py-3 text-center">Cantidad</th>
                    <th class="px-4 py-3">Origen → Destino</th>
                    <th class="px-4 py-3">Observación / Responsable</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($movimientos as $mov)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-500">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] {{ $mov->tipo_movimiento === 'INGRESO_PROVEEDOR' ? 'bg-emerald-100 text-emerald-800' : ($mov->tipo_movimiento === 'REBAJA_VENTA' ? 'bg-rose-100 text-rose-800' : 'bg-indigo-100 text-indigo-800') }}">
                                {{ \App\Support\Etiquetas::texto($mov->tipo_movimiento) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-bold text-slate-800">{{ $mov->urna->modelo ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-center font-extrabold">{{ $mov->cantidad }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $mov->origen }} → {{ $mov->destino }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $mov->observacion }} ({{ $mov->registradoPor->name ?? 'Sistema' }})</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $movimientos->links() }}
    </div>
</x-app-layout>