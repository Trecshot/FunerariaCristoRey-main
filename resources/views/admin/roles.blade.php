<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Roles y Permisos del Equipo</h2>
            <p class="text-xs text-slate-500">Estructura de accesos y funciones por perfil operativo de Funeraria Cristo Rey</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($roles as $rol)
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-900 text-xs font-extrabold">{{ \App\Support\Etiquetas::texto($rol->slug) }}</span>
                    <span class="text-xs font-bold text-slate-500">{{ $rol->usuarios_count }} usuario(s)</span>
                </div>
                <h3 class="font-bold text-base text-indigo-950">{{ $rol->nombre }}</h3>
                <p class="text-xs text-slate-600">{{ $rol->descripcion }}</p>
            </div>
        @endforeach
    </div>
</x-app-layout>