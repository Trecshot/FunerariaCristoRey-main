<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Centro de Alertas y Notificaciones Operativas</h2>
            <p class="text-xs text-slate-500">Consolidado en tiempo real de vencimientos Seremi, stock crítico, cobranzas y ausencias</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-rose-200 space-y-3">
            <h3 class="font-bold text-sm text-rose-800">🚨 Semáforo Legal Seremi (&lt; 6 hrs)</h3>
            @forelse($alertasSeremi as $a)
                <div class="p-3 rounded-xl bg-rose-50 text-xs flex justify-between items-center">
                    <span><strong>{{ $a->folio }}</strong> — {{ $a->fallecido->nombre_completo }}</span>
                    <a href="{{ route('expedientes.show', $a) }}" class="font-bold text-rose-800 underline">Abrir →</a>
                </div>
            @empty
                <p class="text-xs text-slate-400">Sin vencimientos legales próximos.</p>
            @endforelse
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-amber-200 space-y-3">
            <h3 class="font-bold text-sm text-amber-900">📦 Alertas de Stock Bajo (&le; 2 unidades)</h3>
            @forelse($alertasStock as $u)
                <div class="p-3 rounded-xl bg-amber-50 text-xs flex justify-between items-center">
                    <span><strong>{{ $u->modelo }}</strong>: quedan {{ $u->stock_salon + $u->stock_taller }} unidad(es)</span>
                    <a href="{{ route('bodega.index') }}" class="font-bold text-amber-900 underline">Reponer →</a>
                </div>
            @empty
                <p class="text-xs text-slate-400">Todo el catálogo sobre el stock mínimo.</p>
            @endforelse
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-indigo-200 space-y-3">
            <h3 class="font-bold text-sm text-indigo-950">💲 Cobranzas Pendientes (&ge; 10 días)</h3>
            @forelse($alertasCobranza as $c)
                <div class="p-3 rounded-xl bg-indigo-50 text-xs flex justify-between items-center">
                    <span><strong>{{ $c->folio }}</strong> ({{ $c->cliente->nombre_completo }}) — ${{ number_format($c->saldo_pendiente, 0, ',', '.') }}</span>
                    <a href="{{ route('cobranzas.index') }}" class="font-bold text-indigo-800 underline">Gestionar →</a>
                </div>
            @empty
                <p class="text-xs text-slate-400">Sin cobranzas vencidas.</p>
            @endforelse
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 space-y-3">
            <h3 class="font-bold text-sm text-slate-800">🏖️ Personal Ausente y Delegaciones Activas</h3>
            @forelse($personalAusente as $p)
                <div class="p-3 rounded-xl bg-slate-100 text-xs">
                    <strong>{{ $p->name }}</strong> ({{ \App\Support\Etiquetas::texto($p->tipo_ausencia) }})
                    @if($p->delegadoA)
                        — Delegado a <strong>{{ $p->delegadoA->name }}</strong>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-400">Todo el personal se encuentra activo hoy.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>