<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Centro de Generación de Documentos PDF Oficiales</h2>
            <p class="text-xs text-slate-500">Emisión inmediata de Contratos, Hojas de Medidas para Cementerio, Comprobantes, Convenios y Libro de Condolencias</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <!-- 1. Contratos, Convenios y Condolencias por Expediente -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 space-y-3">
            <h3 class="font-bold text-sm text-indigo-950">📑 Documentos por Expediente Funerario</h3>
            <div class="divide-y divide-slate-100">
                @foreach($expedientes as $exp)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-indigo-950 block">{{ $exp->folio }} — {{ $exp->fallecido?->nombre_completo ?? 'Sin registro' }}</span>
                            <span class="text-slate-500">Contratante: {{ $exp->cliente?->nombre_completo ?? 'Sin registro' }}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <a href="{{ route('expedientes.contrato-pdf', $exp) }}" target="_blank" class="px-2.5 py-1 bg-[#34287d] text-white rounded-lg font-bold">Contrato PDF</a>
                            <a href="{{ route('convenios.pdf', $exp) }}" target="_blank" class="px-2.5 py-1 bg-violet-100 text-violet-900 rounded-lg font-bold">Convenio PDF</a>
                            <a href="{{ route('condolencias.pdf', $exp) }}" target="_blank" class="px-2.5 py-1 bg-emerald-100 text-emerald-900 rounded-lg font-bold">Condolencias PDF</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 2. Hojas de Medidas Cementerio y Comprobantes de Pago -->
        <div class="space-y-5">
            @if(Auth::user()->tieneRol(['admin', 'coordinador', 'bodega']))
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 space-y-3">
                    <h3 class="font-bold text-sm text-indigo-950">📏 Hojas de Medidas Técnicas para Cementerio (Por Urna)</h3>
                    <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                        @foreach($urnas as $u)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-bold text-slate-800 block">{{ $u->modelo }} ({{ $u->codigo_sku }})</span>
                                    <span class="text-slate-500">{{ $u->largo_cm }} × {{ $u->ancho_cm }} × {{ $u->alto_cm }} cm</span>
                                </div>
                                <a href="{{ route('urnas.hoja-medidas', $u) }}" target="_blank" class="px-3 py-1 bg-indigo-50 text-indigo-800 font-bold rounded-lg">
                                    Hoja Medidas PDF ↗
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 space-y-3">
                <h3 class="font-bold text-sm text-indigo-950">🧾 Comprobantes de Pago Foliados</h3>
                <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @foreach($abonos as $ab)
                        <div class="py-2.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="font-bold text-slate-800 block">{{ $ab->folio_comprobante }} — ${{ number_format($ab->monto_abonado, 0, ',', '.') }}</span>
                                <span class="text-slate-500">{{ $ab->expediente?->folio ?? 'Sin expediente' }} ({{ $ab->fecha_pago->format('d/m/Y') }})</span>
                            </div>
                            <a href="{{ route('finanzas.comprobante-pdf', $ab) }}" target="_blank" class="px-3 py-1 bg-emerald-50 text-emerald-800 font-bold rounded-lg">
                                Comprobante PDF ↗
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>