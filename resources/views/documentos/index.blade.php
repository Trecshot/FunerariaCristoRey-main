<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Repositorio de Documentos Digitales</h2>
            <p class="text-xs text-slate-500">Certificados de defunción, carnets, pases de sepultación, oficios SML y resoluciones Seremi</p>
        </div>
    </x-slot>

    <form method="GET" action="{{ route('documentos.index') }}" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 flex flex-wrap gap-3 text-xs">
        <select name="expediente_id" class="rounded-xl border-slate-300">
            <option value="">Todos los expedientes</option>
            @foreach($expedientes as $e)
                <option value="{{ $e->id }}" {{ request('expediente_id') == $e->id ? 'selected' : '' }}>{{ $e->folio }} — {{ $e->fallecido?->nombre_completo ?? 'Sin registro' }}</option>
            @endforeach
        </select>

        <select name="tipo_documento" class="rounded-xl border-slate-300">
            <option value="">Todos los tipos</option>
            @foreach([
                'CERTIFICADO_DEFUNCION' => 'Certificado de Defunción',
                'PASE_SEPULTACION' => 'Pase de Sepultación',
                'CARNET_CONTRATANTE' => 'Cédula Contratante',
                'CARNET_FALLECIDO' => 'Cédula Fallecido',
                'OFICIO_FISCALIA_SML' => 'Oficio Fiscalía / SML',
                'RESOLUCION_SEREMI' => 'Resolución Seremi',
                'CONTRATO_FIRMADO' => 'Contrato Firmado',
                'HOJA_MEDIDAS_CEMENTERIO' => 'Hoja de Medidas Cementerio',
                'OTRO' => 'Otro Documento',
            ] as $clave => $etiqueta)
                <option value="{{ $clave }}" {{ request('tipo_documento') === $clave ? 'selected' : '' }}>{{ $etiqueta }}</option>
            @endforeach
        </select>

        <button type="submit" class="px-4 py-2 bg-[#34287d] text-white font-bold rounded-xl">Filtrar</button>
        <a href="{{ route('documentos.index') }}" class="px-4 py-2 bg-slate-200 rounded-xl font-semibold">Limpiar</a>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#231b56] text-white uppercase">
                <tr>
                    <th class="px-4 py-3">Expediente</th>
                    <th class="px-4 py-3">Tipo Documento</th>
                    <th class="px-4 py-3">Archivo</th>
                    <th class="px-4 py-3">Fecha / Usuario</th>
                    <th class="px-4 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($documentos as $doc)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-indigo-950">{{ $doc->expediente->folio ?? 'N/A' }}</td>
                        <td class="px-4 py-3 font-semibold">{{ \App\Support\Etiquetas::texto($doc->tipo_documento) }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $doc->nombre_archivo }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $doc->created_at->format('d/m/Y H:i') }} ({{ $doc->subidoPor->name ?? 'Sistema' }})</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('documentos.ver', $doc) }}" target="_blank" class="px-3 py-1 bg-indigo-50 text-indigo-800 font-bold rounded-lg">
                                    Ver / Descargar ↗
                                </a>
                                @if(Auth::user()->tieneRol(['admin', 'coordinador']))
                                    <form method="POST" action="{{ route('documentos.destroy', $doc) }}" onsubmit="return confirm('¿Eliminar el documento {{ $doc->nombre_archivo }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white font-bold rounded-lg transition">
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
        {{ $documentos->links() }}
    </div>
</x-app-layout>