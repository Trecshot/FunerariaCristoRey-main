<?php

namespace App\Http\Controllers;

use App\Models\BitacoraAuditoria;
use App\Models\Expediente;
use App\Models\Rol;
use App\Models\Urna;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdministracionController extends Controller
{
    public function usuarios()
    {
        $usuarios = User::with(['rol', 'delegadoA'])->orderBy('name')->get();
        $roles = Rol::where('estado_rol', 'HABILITADO')->get();

        return view('admin.usuarios', compact('usuarios', 'roles'));
    }

    public function storeUsuario(Request $request)
    {
        $data = $request->validate([
            'rut' => 'required|string|max:15|unique:users,rut',
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'telefono' => 'nullable|string|max:20',
            'rol_id' => 'required|exists:roles,id',
            'password' => ['required', 'string', Password::defaults()],
        ]);

        User::create([
            'rut' => trim($data['rut']),
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'telefono' => $data['telefono'] ?? null,
            'rol_id' => $data['rol_id'],
            'password' => Hash::make($data['password']),
            'estado_usuario' => 'HABILITADO',
            'tipo_ausencia' => 'ACTIVO',
        ]);

        return back()->with('success', "Colaborador {$data['name']} creado correctamente.");
    }

    public function actualizarAusencia(Request $request, User $user)
    {
        $data = $request->validate([
            'tipo_ausencia' => 'required|in:ACTIVO,VACACIONES,PERMISO,LICENCIA_MEDICA',
            'ausencia_hasta' => 'nullable|date',
            'delegado_a_id' => 'nullable|exists:users,id',
        ]);

        $ausente = $data['tipo_ausencia'] !== 'ACTIVO';
        $delegadoId = $ausente ? ($data['delegado_a_id'] ?? null) : null;

        if ($delegadoId !== null && (int) $delegadoId === (int) $user->id) {
            return back()->with('error', 'No se puede delegar un usuario a sí mismo.');
        }

        if ($delegadoId !== null && ! User::where('id', $delegadoId)->where('estado_usuario', 'HABILITADO')->exists()) {
            return back()->with('error', 'El usuario delegado debe estar habilitado.');
        }

        $user->update([
            'en_vacaciones' => $ausente,
            'tipo_ausencia' => $data['tipo_ausencia'],
            'ausencia_hasta' => $ausente ? ($data['ausencia_hasta'] ?? null) : null,
            'delegado_a_id' => $delegadoId,
        ]);

        return back()->with('success', "Disponibilidad de {$user->name} actualizada ({$data['tipo_ausencia']}).");
    }

    public function toggleEstadoUsuario(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'No puedes deshabilitar tu propio usuario en sesión.');
        }

        $nuevoEstado = $user->estado_usuario === 'HABILITADO' ? 'INACTIVO' : 'HABILITADO';
        $user->update(['estado_usuario' => $nuevoEstado]);

        return back()->with('success', "Usuario {$user->name} cambiado a estado {$nuevoEstado}.");
    }

    public function roles()
    {
        $roles = Rol::withCount('usuarios')->get();

        return view('admin.roles', compact('roles'));
    }

    public function bitacora(Request $request)
    {
        $query = BitacoraAuditoria::with('usuario');

        if ($request->filled('accion')) {
            $query->where('accion', $request->accion);
        }

        if ($request->filled('tabla')) {
            $query->where('tabla_afectada', $request->tabla);
        }

        $registros = $query->latest('created_at')->paginate(25)->withQueryString();

        return view('admin.bitacora', compact('registros'));
    }

    public function notificaciones()
    {
        $alertasSeremi = Expediente::with('fallecido')
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->where('limite_legal_seremi_at', '<=', now()->addHours(6))
            ->get();

        $alertasStock = Urna::where('estado_urna', 'HABILITADO')
            ->whereRaw('(stock_salon + stock_taller) <= 2')
            ->get();

        $alertasCobranza = Expediente::with(['cliente', 'fallecido'])
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->where('saldo_pendiente', '>', 0)
            ->where('created_at', '<=', now()->subDays(10))
            ->get();

        $personalAusente = User::with(['rol', 'delegadoA'])
            ->where('en_vacaciones', true)
            ->get();

        return view('admin.notificaciones', compact(
            'alertasSeremi',
            'alertasStock',
            'alertasCobranza',
            'personalAusente'
        ));
    }

    public function configuracion()
    {
        return view('admin.configuracion');
    }
}
