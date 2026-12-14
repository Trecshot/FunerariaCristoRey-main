<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Expediente;
use App\Models\Fallecido;
use App\Support\SqlHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OperacionesController extends Controller
{
    public function calendario(Request $request)
    {
        $vista = $request->get('vista', 'semana');
        $fechaBase = now();
        if ($request->filled('fecha')) {
            try {
                $fechaBase = Carbon::parse((string) $request->query('fecha'));
            } catch (\Throwable) {
                $fechaBase = now();
            }
        }

        if ($vista === 'dia') {
            $inicio = $fechaBase->copy()->startOfDay();
            $fin = $fechaBase->copy()->endOfDay();
        } elseif ($vista === 'mes') {
            $inicio = $fechaBase->copy()->startOfMonth()->startOfWeek();
            $fin = $fechaBase->copy()->endOfMonth()->endOfWeek();
        } else {
            $vista = 'semana';
            $inicio = $fechaBase->copy()->startOfWeek();
            $fin = $fechaBase->copy()->endOfWeek();
        }

        $expedientesQuery = Expediente::with(['fallecido', 'cliente', 'vehiculo', 'chofer', 'ayudante'])
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->where(function ($q) use ($inicio, $fin): void {
                $q->whereBetween('fecha_instalacion', [$inicio, $fin])
                    ->orWhereBetween('fecha_inicio_velatorio', [$inicio, $fin])
                    ->orWhereBetween('fecha_misa', [$inicio, $fin])
                    ->orWhereBetween('fecha_cortejo', [$inicio, $fin])
                    ->orWhereBetween('fecha_retiro_carroza', [$inicio, $fin]);
            });

        if ($this->esSoloChofer()) {
            $userId = Auth::id();
            $expedientesQuery->where(function ($q) use ($userId): void {
                $q->where('chofer_id', $userId)
                    ->orWhere('ayudante_id', $userId);
            });
        }

        $expedientes = $expedientesQuery->get();

        // Construir lista cronológica de todos los eventos operativos (Instalación, Velatorio, Misa, Funeral/Cremación, Retiro)
        $eventos = collect();
        foreach ($expedientes as $exp) {
            $nombreFallecido = $exp->fallecido?->nombre_completo ?? 'Sin registro';

            if ($exp->fecha_instalacion) {
                $eventos->push($this->formatearEventoCalendario(
                    $exp,
                    $exp->fecha_instalacion,
                    'INSTALACION',
                    'bg-violet-100 text-violet-900 border-violet-300',
                    "Instalación — {$nombreFallecido}",
                    $exp->lugar_velatorio
                ));
            }

            if ($exp->fecha_inicio_velatorio) {
                $eventos->push($this->formatearEventoCalendario(
                    $exp,
                    $exp->fecha_inicio_velatorio,
                    'VELATORIO',
                    'bg-indigo-100 text-indigo-900 border-indigo-300',
                    "Inicio Velatorio — {$nombreFallecido}",
                    $exp->lugar_velatorio
                ));
            }

            if ($exp->fecha_misa) {
                $eventos->push($this->formatearEventoCalendario(
                    $exp,
                    $exp->fecha_misa,
                    'MISA',
                    'bg-sky-100 text-sky-900 border-sky-300',
                    "Misa / Responso — {$nombreFallecido}",
                    $exp->lugar_misa ?: $exp->lugar_velatorio
                ));
            }

            if ($exp->fecha_cortejo) {
                $esCremacion = $exp->tipo_servicio === 'CREMACION';
                $eventos->push($this->formatearEventoCalendario(
                    $exp,
                    $exp->fecha_cortejo,
                    $esCremacion ? 'CREMACION' : 'FUNERAL',
                    $esCremacion ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-rose-100 text-rose-900 border-rose-300',
                    ($esCremacion ? 'Cremación' : 'Cortejo y Funeral')." — {$nombreFallecido}",
                    $exp->cementerio_destino
                ));
            }

            if ($exp->fecha_retiro_carroza) {
                $eventos->push($this->formatearEventoCalendario(
                    $exp,
                    $exp->fecha_retiro_carroza,
                    'TRASLADO',
                    'bg-emerald-100 text-emerald-900 border-emerald-300',
                    "Retiro / Traslado — {$nombreFallecido}",
                    $exp->cementerio_destino
                ));
            }
        }

        $eventosFiltrados = $eventos
            ->filter(fn ($ev) => $ev['fecha']->between($inicio, $fin))
            ->sortBy('fecha')
            ->values();

        return view('operaciones.calendario', compact(
            'vista',
            'fechaBase',
            'inicio',
            'fin',
            'eventosFiltrados',
            'eventos'
        ));
    }

    public function clientes(Request $request): View
    {
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $esSoloChofer = $this->esSoloChofer();
        $userId = Auth::id();

        $query = Cliente::with([
            'expedientes' => function ($q) use ($esSoloChofer, $userId): void {
                $q->with(['fallecido', 'convenio']);
                if ($esSoloChofer) {
                    $q->where(function ($sub) use ($userId): void {
                        $sub->where('chofer_id', $userId)
                            ->orWhere('ayudante_id', $userId);
                    });
                }
            },
        ]);

        if ($esSoloChofer) {
            $query->whereHas('expedientes', function ($q) use ($userId): void {
                $q->where('chofer_id', $userId)
                    ->orWhere('ayudante_id', $userId);
            });
        }

        if ($request->filled('buscar')) {
            $term = '%'.SqlHelper::escapeLike((string) $request->buscar).'%';
            $query->where(function ($q) use ($term, $like): void {
                $q->where('rut', $like, $term)
                    ->orWhere('nombre_completo', $like, $term)
                    ->orWhere('telefono', $like, $term);
            });
        }

        $clientes = $query->latest()->paginate(15)->withQueryString();

        return view('operaciones.clientes', compact('clientes'));
    }

    public function storeCliente(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rut' => 'required|string|max:15',
            'nombre_completo' => 'required|string|max:150',
            'direccion' => 'required|string|max:255',
            'comuna' => 'required|string|max:80',
            'telefono' => 'required|string|max:25',
            'email' => 'nullable|email|max:120',
        ]);

        Cliente::updateOrCreate(
            ['rut' => trim($data['rut'])],
            [
                'nombre_completo' => $data['nombre_completo'],
                'direccion' => $data['direccion'],
                'comuna' => $data['comuna'],
                'telefono' => $data['telefono'],
                'email' => $data['email'] ?? null,
                'creado_por_id' => Auth::id(),
            ]
        );

        return back()->with('success', "Ficha de cliente {$data['nombre_completo']} guardada correctamente.");
    }

    public function destroyCliente(Cliente $cliente): RedirectResponse
    {
        $tieneExpedientesActivos = $cliente->expedientes()
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->exists();

        if ($tieneExpedientesActivos) {
            return back()->with('error', "No se puede eliminar al cliente {$cliente->nombre_completo} porque tiene expedientes activos asociados.");
        }

        $nombre = $cliente->nombre_completo;
        $cliente->delete();

        return back()->with('success', "Cliente {$nombre} eliminado correctamente (borrado lógico auditable).");
    }

    public function fallecidos(Request $request): View
    {
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $esSoloChofer = $this->esSoloChofer();
        $userId = Auth::id();

        $query = Fallecido::with([
            'expedientes' => function ($q) use ($esSoloChofer, $userId): void {
                $q->with('cliente');
                if ($esSoloChofer) {
                    $q->where(function ($sub) use ($userId): void {
                        $sub->where('chofer_id', $userId)
                            ->orWhere('ayudante_id', $userId);
                    });
                }
            },
        ]);

        if ($esSoloChofer) {
            $query->whereHas('expedientes', function ($q) use ($userId): void {
                $q->where('chofer_id', $userId)
                    ->orWhere('ayudante_id', $userId);
            });
        }

        if ($request->filled('buscar')) {
            $term = '%'.SqlHelper::escapeLike((string) $request->buscar).'%';
            $query->where(function ($q) use ($term, $like): void {
                $q->where('rut', $like, $term)
                    ->orWhere('nombre_completo', $like, $term)
                    ->orWhere('lugar_fallecimiento', $like, $term);
            });
        }

        $fallecidos = $query->latest('fecha_fallecimiento')->paginate(15)->withQueryString();

        return view('operaciones.fallecidos', compact('fallecidos'));
    }

    public function updateFallecido(Request $request, Fallecido $fallecido)
    {
        $data = $request->validate([
            'rut' => 'nullable|string|max:15',
            'nombre_completo' => 'required|string|max:150',
            'fecha_fallecimiento' => 'required|date',
            'lugar_fallecimiento' => 'required|string|max:180',
            'comuna_defuncion' => 'required|string|max:80',
            'escolaridad' => 'nullable|string|max:80',
            'profesion' => 'nullable|string|max:100',
            'estado_civil' => 'nullable|string|max:40',
            'causa_muerte_preliminar' => 'nullable|string|max:200',
            'intervencion_sml' => 'nullable|boolean',
            'numero_oficio_fiscalia' => 'nullable|string|max:60',
        ]);

        $actualizarSml = $request->has('intervencion_sml');
        $intervencionSml = $actualizarSml ? $request->boolean('intervencion_sml') : (bool) $fallecido->intervencion_sml;
        $oficioFiscalia = $intervencionSml
            ? ($request->exists('numero_oficio_fiscalia') ? ($data['numero_oficio_fiscalia'] ?? null) : $fallecido->numero_oficio_fiscalia)
            : null;

        $fallecido->update([
            'rut' => $data['rut'] ?? null,
            'nombre_completo' => $data['nombre_completo'],
            'fecha_fallecimiento' => $data['fecha_fallecimiento'],
            'lugar_fallecimiento' => $data['lugar_fallecimiento'],
            'comuna_defuncion' => $data['comuna_defuncion'],
            'escolaridad' => $data['escolaridad'] ?? null,
            'profesion' => $data['profesion'] ?? null,
            'estado_civil' => $data['estado_civil'] ?? null,
            'causa_muerte_preliminar' => $request->exists('causa_muerte_preliminar')
                ? ($data['causa_muerte_preliminar'] ?? null)
                : $fallecido->causa_muerte_preliminar,
            'intervencion_sml' => $intervencionSml,
            'numero_oficio_fiscalia' => $oficioFiscalia,
        ]);

        return back()->with('success', "Ficha de Registro Civil de {$fallecido->nombre_completo} actualizada.");
    }

    private function esSoloChofer(): bool
    {
        $usuario = Auth::user();

        return $usuario !== null && ! $usuario->tieneRol(['admin', 'coordinador', 'finanzas']);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatearEventoCalendario(
        Expediente $exp,
        Carbon $fecha,
        string $tipo,
        string $color,
        string $titulo,
        string $lugar
    ): array {
        return [
            'fecha' => $fecha,
            'tipo' => $tipo,
            'color' => $color,
            'titulo' => $titulo,
            'lugar' => $lugar,
            'folio' => $exp->folio,
            'expediente' => $exp,
            'vehiculo' => $exp->vehiculo->patente ?? 'Sin asignar',
            'chofer' => $exp->chofer->name ?? 'Pendiente',
        ];
    }
}
