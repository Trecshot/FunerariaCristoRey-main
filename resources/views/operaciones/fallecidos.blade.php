<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Registro de Fallecidos — Datos para Inscripción Registro Civil</h2>
            <p class="text-xs text-slate-500">Control de escolaridad, profesión, estado civil, lugar de defunción, SML y cementerio destino</p>
        </div>
    </x-slot>

    <form method="GET" action="{{ route('fallecidos.index') }}" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 flex flex-col sm:flex-row gap-3 text-sm">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar por nombre, RUT o lugar de fallecimiento..." class="flex-1 rounded-xl border-slate-300">
        <button type="submit" class="px-5 py-2 bg-[#34287d] text-white font-bold rounded-xl text-xs">Buscar</button>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-xs sm:text-sm text-left">
            <thead class="bg-[#231b56] text-white text-xs uppercase">
                <tr>
                    <th class="px-4 py-3">Fallecido / RUT</th>
                    <th class="px-4 py-3">Defunción</th>
                    <th class="px-4 py-3">Datos Registro Civil</th>
                    <th class="px-4 py-3">SML / Cementerio</th>
                    <th class="px-4 py-3 text-right">Ficha</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($fallecidos as $fal)
                    @php $exp = $fal->expedientes->first(); @endphp
                    <tr x-data="{ editFal: false }" class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-bold text-slate-900">{{ $fal->nombre_completo }}</p>
                            <p class="text-xs text-slate-500">RUT: {{ $fal->rut ?? 'No registrado' }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p class="font-semibold">{{ $fal->fecha_fallecimiento->format('d/m/Y H:i') }} hrs</p>
                            <p class="text-slate-500">{{ $fal->lugar_fallecimiento }} ({{ $fal->comuna_defuncion }})</p>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p><strong>Estado Civil:</strong> {{ $fal->estado_civil ?? 'Sin dato' }}</p>
                            <p><strong>Escolaridad:</strong> {{ $fal->escolaridad ?? 'Sin dato' }} | <strong>Prof.:</strong> {{ $fal->profesion ?? 'Sin dato' }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p class="font-semibold">{{ $exp->cementerio_destino ?? 'Por definir' }}</p>
                            @if($fal->intervencion_sml)
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">SML Oficio: {{ $fal->numero_oficio_fiscalia }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            @if(Auth::user()->tieneRol(['admin', 'coordinador']))
                                <button @click="editFal = true" class="px-3 py-1.5 bg-indigo-50 text-indigo-800 font-bold rounded-xl text-xs hover:bg-indigo-100">
                                    Completar Datos
                                </button>

                                <!-- Modal Edición Registro Civil -->
                                <div x-show="editFal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4 text-left">
                                    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4">
                                        <div class="flex justify-between items-center border-b pb-3">
                                            <h3 class="font-bold text-base text-indigo-950">Ficha Registro Civil — {{ $fal->nombre_completo }}</h3>
                                            <button @click="editFal = false" class="text-slate-400 font-bold">✕</button>
                                        </div>
                                        <form method="POST" action="{{ route('fallecidos.update', $fal) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                            @csrf
                                            @method('PUT')
                                            <div>
                                                <label class="font-semibold">Nombre Completo *</label>
                                                <input type="text" name="nombre_completo" value="{{ $fal->nombre_completo }}" required class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div>
                                                <label class="font-semibold">RUT</label>
                                                <input type="text" name="rut" value="{{ $fal->rut }}" class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div>
                                                <label class="font-semibold">Fecha y Hora Defunción *</label>
                                                <input type="datetime-local" name="fecha_fallecimiento" value="{{ $fal->fecha_fallecimiento->format('Y-m-d\TH:i') }}" required class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div>
                                                <label class="font-semibold">Lugar Fallecimiento *</label>
                                                <input type="text" name="lugar_fallecimiento" value="{{ $fal->lugar_fallecimiento }}" required class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div>
                                                <label class="font-semibold">Comuna Defunción *</label>
                                                <input type="text" name="comuna_defuncion" value="{{ $fal->comuna_defuncion }}" required class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div>
                                                <label class="font-semibold">Estado Civil (Reg. Civil)</label>
                                                <input type="text" name="estado_civil" value="{{ $fal->estado_civil }}" placeholder="Casado(a) / Viudo(a)" class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div>
                                                <label class="font-semibold">Escolaridad (Reg. Civil)</label>
                                                <input type="text" name="escolaridad" value="{{ $fal->escolaridad }}" placeholder="Media / Básica / Superior" class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div>
                                                <label class="font-semibold">Profesión / Oficio (Reg. Civil)</label>
                                                <input type="text" name="profesion" value="{{ $fal->profesion }}" class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="font-semibold">Causa Preliminar de Muerte</label>
                                                <input type="text" name="causa_muerte_preliminar" value="{{ $fal->causa_muerte_preliminar }}" placeholder="Ej: Paro cardiorrespiratorio / En investigación SML" class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div class="flex items-center gap-2 pt-2">
                                                <input type="hidden" name="intervencion_sml" value="0">
                                                <input type="checkbox" id="sml_{{ $fal->id }}" name="intervencion_sml" value="1" {{ $fal->intervencion_sml ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-700">
                                                <label for="sml_{{ $fal->id }}" class="font-semibold text-amber-900">Intervención SML / Fiscalía</label>
                                            </div>
                                            <div>
                                                <label class="font-semibold">N° Oficio Fiscalía / SML</label>
                                                <input type="text" name="numero_oficio_fiscalia" value="{{ $fal->numero_oficio_fiscalia }}" placeholder="Ej: OF-SML-2026-..." class="w-full mt-1 rounded-xl border-slate-300">
                                            </div>
                                            <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                                                <button type="button" @click="editFal = false" class="px-4 py-2 bg-slate-200 rounded-xl font-semibold">Cancelar</button>
                                                <button type="submit" class="px-5 py-2 bg-[#34287d] text-white rounded-xl font-bold">Guardar Ficha</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-slate-400">Solo lectura</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $fallecidos->links() }}
    </div>
</x-app-layout>