<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Control de Cobranzas por Antigüedad (10 / 20 / 30+ Días)</h2>
            <p class="text-xs text-slate-500">Seguimiento preventivo y gestión de saldos pendientes con recordatorio directo por WhatsApp</p>
        </div>
    </x-slot>

    <!-- Tarjetas de Tramos de Mora -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-2xl">
            <p class="text-xs font-bold uppercase text-amber-800">Aviso Preventivo (10 a 19 días)</p>
            <p class="text-2xl font-extrabold text-amber-950 mt-1">{{ $tramo10->count() }} caso(s)</p>
            <p class="text-xs text-amber-800 mt-0.5">${{ number_format($tramo10->sum('saldo_pendiente'), 0, ',', '.') }} CLP</p>
        </div>
        <div class="bg-orange-50 border-l-4 border-orange-500 p-4 rounded-2xl">
            <p class="text-xs font-bold uppercase text-orange-800">Gestión Activa (20 a 29 días)</p>
            <p class="text-2xl font-extrabold text-orange-950 mt-1">{{ $tramo20->count() }} caso(s)</p>
            <p class="text-xs text-orange-800 mt-0.5">${{ number_format($tramo20->sum('saldo_pendiente'), 0, ',', '.') }} CLP</p>
        </div>
        <div class="bg-rose-50 border-l-4 border-rose-600 p-4 rounded-2xl">
            <p class="text-xs font-bold uppercase text-rose-800">Mora Crítica (30+ días)</p>
            <p class="text-2xl font-extrabold text-rose-950 mt-1">{{ $tramo30->count() }} caso(s)</p>
            <p class="text-xs text-rose-800 mt-0.5">${{ number_format($tramo30->sum('saldo_pendiente'), 0, ',', '.') }} CLP</p>
        </div>
    </div>

    <!-- Tabla Detallada de Cartera Por Cobrar -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#231b56] text-white uppercase">
                <tr>
                    <th class="px-4 py-3">Expediente / Contratante</th>
                    <th class="px-4 py-3">Teléfono</th>
                    <th class="px-4 py-3">Antigüedad</th>
                    <th class="px-4 py-3">Saldo Pendiente</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($deudores as $d)
                    @php
                        $telLimpio = preg_replace('/[^0-9]/', '', $d->cliente->telefono ?? '');
                        $msg = urlencode("Estimado/a {$d->cliente->nombre_completo}, le saludamos cordialmente de Funeraria Cristo Rey respecto al saldo pendiente de $" . number_format($d->saldo_pendiente, 0, ',', '.') . " del servicio {$d->folio}.");
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <span class="font-bold text-indigo-950 block">{{ $d->folio }} — {{ $d->cliente->nombre_completo }}</span>
                            <span class="text-slate-500">Servicio: {{ $d->fallecido->nombre_completo }}</span>
                        </td>
                        <td class="px-4 py-3 font-medium">{{ $d->cliente->telefono }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full font-bold {{ $d->dias_mora >= 30 ? 'bg-rose-100 text-rose-800' : ($d->dias_mora >= 20 ? 'bg-orange-100 text-orange-800' : ($d->dias_mora >= 10 ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700')) }}">
                                {{ $d->dias_mora }} día(s)
                            </span>
                        </td>
                        <td class="px-4 py-3 font-extrabold text-rose-700">${{ number_format($d->saldo_pendiente, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="https://wa.me/{{ $telLimpio }}?text={{ $msg }}" target="_blank" class="px-3 py-1 bg-emerald-600 text-white font-bold rounded-lg">
                                WhatsApp ↗
                            </a>
                            <a href="{{ route('finanzas.index') }}" class="px-3 py-1 bg-indigo-100 text-indigo-900 font-bold rounded-lg">
                                Registrar Abono
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">No existen saldos pendientes de cobranza.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $deudores->links() }}
    </div>
</x-app-layout>