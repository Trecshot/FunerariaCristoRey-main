<x-app-layout>
    <x-slot name="header">
        <div x-data="{ openCli: false }" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-indigo-950">Clientes y Familias — Historial por RUT</h2>
                <p class="text-xs text-slate-500">Consulta servicios anteriores, convenios utilizados y estado de pagos cuando vuelve una familia</p>
            </div>
            @if(Auth::user()->tieneRol(['admin', 'coordinador']))
                <button @click="openCli = true" class="px-4 py-2 bg-[#34287d] text-white text-xs sm:text-sm font-bold rounded-xl shadow">
                    + Registrar / Actualizar Cliente
                </button>

                <div x-show="openCli" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
                    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                        <div class="flex justify-between items-center border-b pb-3">
                            <h3 class="font-bold text-lg text-indigo-950">Ficha de Cliente Contratante</h3>
                            <button @click="openCli = false" class="text-slate-400 font-bold">✕</button>
                        </div>
                        <form method="POST" action="{{ route('clientes.store') }}" class="space-y-3 text-sm">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-xs font-semibold">RUT *</label>
                                    <input type="text" name="rut" required placeholder="12.345.678-9" class="w-full mt-1 rounded-xl border-slate-300">
                                </div>
                                <div>
                                    <label class="text-xs font-semibold">Teléfono *</label>
                                    <input type="text" name="telefono" required placeholder="+56 9 ..." class="w-full mt-1 rounded-xl border-slate-300">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-semibold">Nombre Completo *</label>
                                <input type="text" name="nombre_completo" required class="w-full mt-1 rounded-xl border-slate-300">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-xs font-semibold">Dirección *</label>
                                    <input type="text" name="direccion" required class="w-full mt-1 rounded-xl border-slate-300">
                                </div>
                                <div>
                                    <label class="text-xs font-semibold">Comuna *</label>
                                    <input type="text" name="comuna" value="Temuco" required class="w-full mt-1 rounded-xl border-slate-300">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-semibold">Correo Electrónico</label>
                                <input type="email" name="email" class="w-full mt-1 rounded-xl border-slate-300">
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="openCli = false" class="px-4 py-2 bg-slate-200 rounded-xl text-xs font-semibold">Cancelar</button>
                                <button type="submit" class="px-5 py-2 bg-[#34287d] text-white rounded-xl text-xs font-bold">Guardar Cliente</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </x-slot>

    <!-- Buscador por RUT o Nombre -->
    <form method="GET" action="{{ route('clientes.index') }}" class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200/80 flex flex-col sm:flex-row gap-3 text-sm">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar familia por RUT, nombre o teléfono..." class="flex-1 rounded-xl border-slate-300">
        <button type="submit" class="px-5 py-2 bg-[#34287d] text-white font-bold rounded-xl text-xs">Buscar Historial Familiar</button>
        @if(request('buscar'))
            <a href="{{ route('clientes.index') }}" class="px-4 py-2 bg-slate-200 rounded-xl font-semibold text-xs flex items-center">Limpiar</a>
        @endif
    </form>

    <!-- Listado con Historial Expandido -->
    <div class="space-y-4">
        @foreach($clientes as $cli)
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-base text-indigo-950">{{ $cli->nombre_completo }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-xs font-bold">{{ $cli->rut }}</span>
                        </div>
                        <p class="text-xs text-slate-500">📞 {{ $cli->telefono }} &nbsp;|&nbsp; 📍 {{ $cli->direccion }}, {{ $cli->comuna }} &nbsp;|&nbsp; ✉️ {{ $cli->email ?? 'Sin correo' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1 rounded-xl bg-violet-100 text-violet-900 text-xs font-bold">
                            {{ $cli->expedientes->count() }} servicio(s) en historial
                        </span>
                        @if(Auth::user()->tieneRol(['admin', 'coordinador']))
                            <form method="POST" action="{{ route('clientes.destroy', $cli) }}" onsubmit="return confirm('¿Eliminar ficha de {{ $cli->nombre_completo }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white rounded-xl text-xs font-bold transition">
                                    Eliminar
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if($cli->expedientes->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="text-slate-400">
                                <tr>
                                    <th class="py-1.5">Expediente</th>
                                    <th class="py-1.5">Fallecido</th>
                                    <th class="py-1.5">Convenio Utilizado</th>
                                    <th class="py-1.5">Total Servicio</th>
                                    <th class="py-1.5">Saldo Pendiente</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($cli->expedientes as $exp)
                                    <tr>
                                        <td class="py-2 font-bold text-indigo-800">
                                            <a href="{{ route('expedientes.show', $exp) }}" class="hover:underline">{{ $exp->folio }}</a>
                                        </td>
                                        <td class="py-2 font-semibold">{{ $exp->fallecido->nombre_completo ?? 'N/A' }}</td>
                                        <td class="py-2">{{ $exp->convenio->nombre ?? 'Particular' }}</td>
                                        <td class="py-2 font-semibold">${{ number_format($exp->valor_total_servicio, 0, ',', '.') }}</td>
                                        <td class="py-2 font-bold {{ $exp->saldo_pendiente > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                            ${{ number_format($exp->saldo_pendiente, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $clientes->links() }}
    </div>
</x-app-layout>