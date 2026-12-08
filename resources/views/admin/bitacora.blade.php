<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Bitácora de Auditoría</h2>
            <p class="text-xs text-slate-500">Historial detallado de registros creados, modificaciones (Antes y Después), cambios de estado y documentos PDF emitidos</p>
        </div>
    </x-slot>

    <form method="GET" action="{{ route('bitacora.index') }}" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 flex flex-wrap gap-3 text-xs">
        <select name="accion" class="rounded-xl border-slate-300">
            <option value="">Todas las acciones</option>
            <option value="CREACION" {{ request('accion') === 'CREACION' ? 'selected' : '' }}>Creación</option>
            <option value="ACTUALIZACION" {{ request('accion') === 'ACTUALIZACION' ? 'selected' : '' }}>Actualización</option>
            <option value="MODIFICACION_CONTRATO" {{ request('accion') === 'MODIFICACION_CONTRATO' ? 'selected' : '' }}>Modificación de contrato</option>
            <option value="CAMBIO_ESTADO_FLOTA" {{ request('accion') === 'CAMBIO_ESTADO_FLOTA' ? 'selected' : '' }}>Cambio de estado flota</option>
            <option value="ASIGNACION_FLOTA_PERSONAL" {{ request('accion') === 'ASIGNACION_FLOTA_PERSONAL' ? 'selected' : '' }}>Asignación de flota</option>
            <option value="CAMBIO_ESTADO_INACTIVO" {{ request('accion') === 'CAMBIO_ESTADO_INACTIVO' ? 'selected' : '' }}>Desactivación / Anulación</option>
            <option value="ELIMINACION" {{ request('accion') === 'ELIMINACION' ? 'selected' : '' }}>Eliminación</option>
            <option value="EMISION_PDF" {{ request('accion') === 'EMISION_PDF' ? 'selected' : '' }}>Emisión de PDF</option>
        </select>

        <select name="tabla" class="rounded-xl border-slate-300">
            <option value="">Todos los módulos</option>
            <option value="expedientes" {{ request('tabla') === 'expedientes' ? 'selected' : '' }}>Expedientes</option>
            <option value="clientes" {{ request('tabla') === 'clientes' ? 'selected' : '' }}>Clientes</option>
            <option value="fallecidos" {{ request('tabla') === 'fallecidos' ? 'selected' : '' }}>Fallecidos</option>
            <option value="urnas" {{ request('tabla') === 'urnas' ? 'selected' : '' }}>Urnas</option>
            <option value="vehiculos" {{ request('tabla') === 'vehiculos' ? 'selected' : '' }}>Vehículos</option>
            <option value="convenios_previsionales" {{ request('tabla') === 'convenios_previsionales' ? 'selected' : '' }}>Convenios previsionales</option>
            <option value="abonos_pagos" {{ request('tabla') === 'abonos_pagos' ? 'selected' : '' }}>Abonos y pagos</option>
            <option value="documentos_expediente" {{ request('tabla') === 'documentos_expediente' ? 'selected' : '' }}>Documentos legales</option>
            <option value="users" {{ request('tabla') === 'users' ? 'selected' : '' }}>Usuarios</option>
        </select>

        <button type="submit" class="px-4 py-2 bg-[#34287d] text-white font-bold rounded-xl">Filtrar Bitácora</button>
        <a href="{{ route('bitacora.index') }}" class="px-4 py-2 bg-slate-200 rounded-xl font-semibold">Limpiar</a>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#231b56] text-white uppercase">
                <tr>
                    <th class="px-4 py-3">Fecha y Responsable</th>
                    <th class="px-4 py-3">Acción y Registro</th>
                    <th class="px-4 py-3">Datos Anteriores (Antes)</th>
                    <th class="px-4 py-3">Datos Nuevos (Después)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($registros as $reg)
                    @php
                        $antes = $reg->formatearValores($reg->valores_anteriores_json);
                        $despues = $reg->formatearValores($reg->valores_nuevos_json);
                    @endphp
                    <tr class="align-top hover:bg-slate-50/70">
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="font-bold text-indigo-950 block">{{ $reg->usuario->name ?? 'Sistema inicial' }}</span>
                            <span class="text-slate-500 block">{{ \Carbon\Carbon::parse($reg->created_at)->format('d/m/Y H:i:s') }}</span>
                            <span class="text-[10px] text-slate-400">Origen: {{ $reg->ip_origen ?? 'Local' }}</span>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[11px] inline-block {{ $reg->claseBadgeAccion() }}">
                                {{ $reg->etiquetaAccion() }}
                            </span>
                            <span class="text-slate-700 font-semibold mt-1 block">
                                {{ $reg->etiquetaTabla() }} #{{ $reg->registro_id }}
                            </span>
                            @if($reg->modulo)
                                <span class="text-[11px] text-slate-400 block">{{ $reg->modulo }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 max-w-xs">
                            @if(count($antes) > 0)
                                <div x-data="{ verMas: false }" class="flex flex-col gap-1">
                                    @foreach(array_slice($antes, 0, 4, true) as $campo => $valor)
                                        <div class="text-xs leading-snug">
                                            <span class="font-semibold text-rose-900">{{ $campo }}:</span>
                                            <span class="text-rose-700">{{ $valor }}</span>
                                        </div>
                                    @endforeach
                                    @if(count($antes) > 4)
                                        <div x-show="verMas" x-cloak class="flex flex-col gap-1">
                                            @foreach(array_slice($antes, 4, null, true) as $campo => $valor)
                                                <div class="text-xs leading-snug">
                                                    <span class="font-semibold text-rose-900">{{ $campo }}:</span>
                                                    <span class="text-rose-700">{{ $valor }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                        <button type="button" @click="verMas = !verMas" class="text-[11px] font-bold text-indigo-700 hover:underline self-start mt-1">
                                            <span x-text="verMas ? 'Ocultar detalles' : 'Ver ' + {{ count($antes) - 4 }} + ' detalles más'"></span>
                                        </button>
                                    @endif
                                </div>
                            @else
                                <span class="text-slate-400 italic">Sin registro previo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 max-w-sm">
                            @if(count($despues) > 0)
                                <div x-data="{ verMas: false }" class="flex flex-col gap-1">
                                    @foreach(array_slice($despues, 0, 5, true) as $campo => $valor)
                                        <div class="text-xs leading-snug">
                                            <span class="font-semibold text-slate-800">{{ $campo }}:</span>
                                            <span class="text-emerald-800">{{ $valor }}</span>
                                        </div>
                                    @endforeach
                                    @if(count($despues) > 5)
                                        <div x-show="verMas" x-cloak class="flex flex-col gap-1">
                                            @foreach(array_slice($despues, 5, null, true) as $campo => $valor)
                                                <div class="text-xs leading-snug">
                                                    <span class="font-semibold text-slate-800">{{ $campo }}:</span>
                                                    <span class="text-emerald-800">{{ $valor }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                        <button type="button" @click="verMas = !verMas" class="text-[11px] font-bold text-indigo-700 hover:underline self-start mt-1">
                                            <span x-text="verMas ? 'Ocultar detalles' : 'Ver ' + {{ count($despues) - 5 }} + ' detalles más'"></span>
                                        </button>
                                    @endif
                                </div>
                            @else
                                <span class="text-slate-400 italic">
                                    {{ $reg->accion === 'ELIMINACION' ? 'Registro archivado' : 'Actualización de sesión / acceso' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-400">No se encontraron movimientos en la bitácora con los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $registros->links() }}
    </div>
</x-app-layout>
