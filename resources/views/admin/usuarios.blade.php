<x-app-layout>
    <x-slot name="header">
        <div x-data="{ openUser: false }" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-indigo-950">Usuarios, Personal y Control de Ausencias</h2>
                <p class="text-xs text-slate-500">Gestión de equipo, vacaciones, permisos, licencias médicas y delegación temporal de funciones</p>
            </div>
            <button @click="openUser = true" class="px-4 py-2 bg-[#34287d] hover:bg-[#231b59] text-white text-xs font-bold rounded-xl shadow">
                + Nuevo Colaborador
            </button>

            <!-- Modal Nuevo Usuario -->
            <div x-show="openUser" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="font-bold text-lg text-indigo-950">Registrar Nuevo Colaborador</h3>
                        <button @click="openUser = false" class="text-slate-400 font-bold">✕</button>
                    </div>
                    <form method="POST" action="{{ route('usuarios.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        @csrf
                        <div>
                            <label class="text-xs font-semibold">RUT *</label>
                            <input type="text" name="rut" required placeholder="18.234.567-8" class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                        <div>
                            <label class="text-xs font-semibold">Rol / Perfil *</label>
                            <select name="rol_id" class="w-full mt-1 rounded-xl border-slate-300">
                                @foreach($roles as $rol)
                                    <option value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold">Nombre Completo *</label>
                            <input type="text" name="name" required class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                        <div>
                            <label class="text-xs font-semibold">Correo Acceso *</label>
                            <input type="email" name="email" required class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                        <div>
                            <label class="text-xs font-semibold">Teléfono</label>
                            <input type="text" name="telefono" placeholder="+56 9..." class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold">Contraseña Inicial *</label>
                            <input type="password" name="password" minlength="8" autocomplete="new-password" required placeholder="Mínimo 8 caracteres" class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                            <button type="button" @click="openUser = false" class="px-4 py-2 bg-slate-200 rounded-xl text-xs font-semibold">Cancelar</button>
                            <button type="submit" class="px-5 py-2 bg-[#34287d] text-white rounded-xl text-xs font-bold">Guardar Usuario</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#231b56] text-white uppercase">
                <tr>
                    <th class="px-4 py-3">Colaborador / Rol</th>
                    <th class="px-4 py-3">Estado Cuenta</th>
                    <th class="px-4 py-3">Disponibilidad / Vacaciones / Licencia / Delegación</th>
                    <th class="px-4 py-3 text-right">Acceso</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($usuarios as $u)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <span class="font-bold text-indigo-950 block">{{ $u->name }}</span>
                            <span class="text-slate-500">{{ $u->rut }} • {{ $u->email }} • <strong>{{ $u->rol->nombre ?? 'Sin Rol' }}</strong></span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $u->estado_usuario === 'HABILITADO' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ \App\Support\Etiquetas::texto($u->estado_usuario) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('usuarios.ausencia', $u) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="tipo_ausencia" class="rounded-xl border-slate-300 text-xs py-1">
                                    <option value="ACTIVO" {{ ($u->tipo_ausencia ?? 'ACTIVO') === 'ACTIVO' ? 'selected' : '' }}>✅ Disponible Activo</option>
                                    <option value="VACACIONES" {{ $u->tipo_ausencia === 'VACACIONES' ? 'selected' : '' }}>🏖️ Vacaciones</option>
                                    <option value="PERMISO" {{ $u->tipo_ausencia === 'PERMISO' ? 'selected' : '' }}>📋 Permiso Administrativo</option>
                                    <option value="LICENCIA_MEDICA" {{ $u->tipo_ausencia === 'LICENCIA_MEDICA' ? 'selected' : '' }}>🏥 Licencia Médica</option>
                                </select>

                                <input type="date" name="ausencia_hasta" value="{{ $u->ausencia_hasta?->format('Y-m-d') }}" class="rounded-xl border-slate-300 text-xs py-1" title="Fecha término ausencia">

                                <select name="delegado_a_id" class="rounded-xl border-slate-300 text-xs py-1" title="Delegar funciones a:">
                                    <option value="">-- Sin delegación --</option>
                                    @foreach($usuarios->where('id', '!=', $u->id) as $otro)
                                        <option value="{{ $otro->id }}" {{ $u->delegado_a_id == $otro->id ? 'selected' : '' }}>Delegar a: {{ $otro->name }}</option>
                                    @endforeach
                                </select>

                                <button type="submit" class="px-3 py-1 bg-[#34287d] text-white font-bold rounded-xl">Aplicar</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($u->id !== Auth::id())
                                <form method="POST" action="{{ route('usuarios.estado', $u) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1 bg-slate-200 hover:bg-slate-300 rounded-lg font-bold">
                                        {{ $u->estado_usuario === 'HABILITADO' ? 'Deshabilitar' : 'Habilitar' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>