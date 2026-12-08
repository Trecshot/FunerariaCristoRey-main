<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Libro Digital de Condolencias</h2>
            <p class="text-xs text-slate-500">Moderación de dedicatorias familiares y descarga en PDF conmemorativo</p>
        </div>
    </x-slot>

    <!-- Descarga Libro PDF por Servicio -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 space-y-3">
        <h3 class="font-bold text-sm text-indigo-950">📖 Exportar Libro de Condolencias en PDF para la Familia</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($expedientes as $exp)
                <div class="p-3.5 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                    <div>
                        <span class="font-bold text-indigo-950 block">{{ $exp->fallecido->nombre_completo }}</span>
                        <span class="text-slate-500">{{ $exp->folio }} • {{ $exp->condolencias_count }} mensaje(s)</span>
                    </div>
                    <a href="{{ route('condolencias.pdf', $exp) }}" target="_blank" class="px-3 py-1.5 bg-[#34287d] text-white font-bold rounded-lg">
                        Libro PDF ↗
                    </a>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Tabla de Moderación -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#231b56] text-white uppercase">
                <tr>
                    <th class="px-4 py-3">Servicio / Fallecido</th>
                    <th class="px-4 py-3">Remitente</th>
                    <th class="px-4 py-3">Mensaje</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Moderación</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($condolencias as $c)
                    <tr>
                        <td class="px-4 py-3 font-bold text-indigo-950">{{ $c->expediente->fallecido->nombre_completo ?? 'N/A' }}</td>
                        <td class="px-4 py-3">{{ $c->nombre_remitente }} ({{ $c->relacion }})</td>
                        <td class="px-4 py-3 text-slate-600 max-w-md">{{ $c->mensaje }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $c->aprobado ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $c->aprobado ? 'Visible' : 'Oculto' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('condolencias.toggle', $c) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1 bg-slate-200 hover:bg-slate-300 rounded-lg font-bold">
                                        {{ $c->aprobado ? 'Ocultar' : 'Aprobar' }}
                                    </button>
                                </form>
                                @if(Auth::user()->tieneRol(['admin', 'coordinador']))
                                    <form method="POST" action="{{ route('condolencias.destroy', $c) }}" onsubmit="return confirm('¿Eliminar esta condolencia?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white rounded-lg font-bold transition">
                                            Eliminar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $condolencias->links() }}
    </div>
</x-app-layout>