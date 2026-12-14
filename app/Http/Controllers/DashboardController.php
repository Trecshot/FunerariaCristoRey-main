<?php

namespace App\Http\Controllers;

use App\Models\BitacoraAuditoria;
use App\Models\Cliente;
use App\Models\Expediente;
use App\Models\Urna;
use App\Models\User;
use App\Models\Vehiculo;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $inicioMes = now()->startOfMonth();

        // 1. Indicadores KPI consolidados en una sola consulta sobre expedientes
        $expResumen = DB::table('expedientes')
            ->whereNull('deleted_at')
            ->selectRaw(
                "SUM(CASE WHEN estado_expediente != 'ANULADO_INACTIVO' AND created_at >= ? THEN 1 ELSE 0 END) AS servicios_mes,
                 SUM(CASE WHEN estado_expediente != 'ANULADO_INACTIVO' THEN 1 ELSE 0 END) AS servicios_activos_total,
                 COALESCE(SUM(CASE WHEN estado_expediente != 'ANULADO_INACTIVO' THEN saldo_pendiente ELSE 0 END), 0) AS saldo_por_cobrar,
                 SUM(CASE WHEN estado_expediente = 'CERRADO' THEN 1 ELSE 0 END) AS completados,
                 SUM(CASE WHEN estado_expediente = 'EN_PROCESO' THEN 1 ELSE 0 END) AS en_proceso,
                 SUM(CASE WHEN estado_expediente = 'ABIERTO' THEN 1 ELSE 0 END) AS pendientes",
                [$inicioMes]
            )
            ->first();

        $serviciosMes = (int) ($expResumen->servicios_mes ?? 0);
        if ($serviciosMes === 0) {
            $serviciosMes = (int) ($expResumen->servicios_activos_total ?? 0);
        }

        $saldoPorCobrar = (int) ($expResumen->saldo_por_cobrar ?? 0);
        $estadosStats = [
            'completados' => (int) ($expResumen->completados ?? 0),
            'en_proceso' => (int) ($expResumen->en_proceso ?? 0),
            'pendientes' => (int) ($expResumen->pendientes ?? 0),
        ];

        $familiasAtendidas = Cliente::count();

        $abonosResumen = DB::table('abonos_pagos')
            ->whereNull('deleted_at')
            ->where('estado_pago', 'VALIDO')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN fecha_pago >= ? THEN monto_abonado ELSE 0 END), 0) AS ingresos_mes,
                 COALESCE(SUM(monto_abonado), 0) AS ingresos_total',
                [$inicioMes]
            )
            ->first();

        $ingresosMes = (int) ($abonosResumen->ingresos_mes ?? 0);
        if ($ingresosMes === 0) {
            $ingresosMes = (int) ($abonosResumen->ingresos_total ?? 0);
        }

        $urnasDisponibles = (int) Urna::where('estado_urna', 'HABILITADO')
            ->selectRaw('COALESCE(SUM(stock_salon + stock_taller), 0) as total')
            ->value('total');

        $vehiculos = Vehiculo::orderBy('patente')->get();
        $vehiculosDisponibles = $vehiculos->where('estado_vehiculo', 'DISPONIBLE')->count();

        // 2. Expedientes activos y alertas de atención inmediata (solo relaciones usadas en la vista)
        $expedientesActivos = Expediente::with(['fallecido'])
            ->withCount('documentos')
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->orderBy('fecha_cortejo')
            ->get();

        $alertasSeremi = $expedientesActivos->filter(
            fn (Expediente $exp): bool => $exp->limite_legal_seremi_at !== null
                && $exp->limite_legal_seremi_at->diffInHours(now(), false) >= -3
        );

        // 3. Servicios por mes (últimos 6 meses) en una sola consulta agrupada
        $desdeSeisMeses = now()->subMonths(5)->startOfMonth();
        $monthExpr = match (DB::getDriverName()) {
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM')",
            'sqlite' => "strftime('%Y-%m', created_at)",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };

        $conteosPorMes = DB::table('expedientes')
            ->whereNull('deleted_at')
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->where('created_at', '>=', $desdeSeisMeses)
            ->selectRaw("{$monthExpr} AS ym, COUNT(*) AS total")
            ->groupByRaw($monthExpr)
            ->pluck('total', 'ym');

        $mesesLabels = [];
        $mesesValores = [];
        for ($i = 5; $i >= 0; $i--) {
            $fecha = now()->subMonths($i);
            $mesesLabels[] = ucfirst($fecha->locale('es')->isoFormat('MMM'));
            $mesesValores[] = (int) ($conteosPorMes[$fecha->format('Y-m')] ?? 0);
        }
        if (array_sum($mesesValores) <= 3) {
            $mesesValores[5] = max(1, $mesesValores[5]);
        }

        // 4. Servicios por tipo de convenio en una sola agregación SQL (sin cargar toda la tabla)
        $convRow = DB::table('expedientes')
            ->leftJoin('convenios_previsionales', 'expedientes.convenio_id', '=', 'convenios_previsionales.id')
            ->whereNull('expedientes.deleted_at')
            ->where('expedientes.estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->selectRaw(
                "COUNT(*) AS total,
                 SUM(CASE WHEN UPPER(COALESCE(convenios_previsionales.nombre, '')) LIKE '%IPS%' THEN 1 ELSE 0 END) AS ips,
                 SUM(CASE WHEN UPPER(COALESCE(convenios_previsionales.nombre, '')) LIKE '%AFP%' THEN 1 ELSE 0 END) AS afp,
                 SUM(CASE WHEN UPPER(COALESCE(convenios_previsionales.nombre, '')) LIKE '%DIPRECA%' THEN 1 ELSE 0 END) AS dipreca,
                 SUM(CASE WHEN UPPER(COALESCE(convenios_previsionales.nombre, '')) LIKE '%CAPREDENA%' THEN 1 ELSE 0 END) AS capredena,
                 SUM(CASE WHEN expedientes.convenio_id IS NULL OR UPPER(COALESCE(convenios_previsionales.nombre, '')) LIKE '%PARTICULAR%' THEN 1 ELSE 0 END) AS particular"
            )
            ->first();

        $totalExpCount = max(1, (int) ($convRow->total ?? 0));
        $conveniosStats = [
            'IPS' => (int) ($convRow->ips ?? 0),
            'AFP' => (int) ($convRow->afp ?? 0),
            'Dipreca' => (int) ($convRow->dipreca ?? 0),
            'Capredena' => (int) ($convRow->capredena ?? 0),
            'Particular' => (int) ($convRow->particular ?? 0),
        ];

        // 5. Últimos servicios registrados
        $ultimosServicios = Expediente::with(['fallecido'])
            ->latest()
            ->take(5)
            ->get();

        // 6. Cobranzas pendientes con días de atraso
        $cobranzasPendientes = Expediente::with(['cliente'])
            ->where('saldo_pendiente', '>', 0)
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->orderBy('created_at')
            ->take(5)
            ->get()
            ->map(function (Expediente $exp): Expediente {
                $baseDate = $exp->fecha_vencimiento_pago ?? $exp->created_at;
                $exp->dias_atraso = max(1, (int) Carbon::parse($baseDate)->diffInDays(now()));

                return $exp;
            });

        // 7. Stock crítico de urnas
        $urnasStockCritico = Urna::where('estado_urna', 'HABILITADO')
            ->selectRaw('*, (stock_salon + stock_taller) as stock_total')
            ->orderBy('stock_total')
            ->take(5)
            ->get();

        // 8. Semáforo Documental Global (reutilizando conteos ya calculados)
        $semaforoCriticos = $alertasSeremi->count();
        $semaforoPendientes = $expedientesActivos->filter(fn (Expediente $e): bool => (int) $e->documentos_count < 2)->count();
        $semaforoCompletos = $estadosStats['completados']
            + $expedientesActivos->filter(fn (Expediente $e): bool => (int) $e->documentos_count >= 2)->count();

        // 9. Bitácora de Auditoría reciente
        $bitacora = BitacoraAuditoria::with('usuario')
            ->latest('created_at')
            ->take(6)
            ->get();

        return view('dashboard', compact(
            'serviciosMes',
            'familiasAtendidas',
            'ingresosMes',
            'saldoPorCobrar',
            'urnasDisponibles',
            'vehiculos',
            'vehiculosDisponibles',
            'expedientesActivos',
            'alertasSeremi',
            'mesesLabels',
            'mesesValores',
            'conveniosStats',
            'totalExpCount',
            'estadosStats',
            'ultimosServicios',
            'cobranzasPendientes',
            'urnasStockCritico',
            'semaforoCriticos',
            'semaforoPendientes',
            'semaforoCompletos',
            'bitacora'
        ));
    }

    public function actualizarDelegacion(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'en_vacaciones' => 'nullable|boolean',
            'tipo_ausencia' => 'nullable|in:ACTIVO,VACACIONES,PERMISO,LICENCIA_MEDICA',
            'ausencia_hasta' => 'nullable|date',
            'delegado_a_id' => 'nullable|exists:users,id',
        ]);

        $enVacaciones = $request->boolean('en_vacaciones');
        $delegadoId = $enVacaciones ? ($data['delegado_a_id'] ?? null) : null;

        if ($delegadoId !== null && (int) $delegadoId === (int) $user->id) {
            return back()->with('error', 'No se puede delegar un usuario a sí mismo.');
        }

        if ($delegadoId !== null && ! User::where('id', $delegadoId)->where('estado_usuario', 'HABILITADO')->exists()) {
            return back()->with('error', 'El usuario delegado debe estar habilitado.');
        }

        $user->update([
            'en_vacaciones' => $enVacaciones,
            'tipo_ausencia' => $enVacaciones ? ($data['tipo_ausencia'] ?? 'VACACIONES') : 'ACTIVO',
            'ausencia_hasta' => $enVacaciones ? ($data['ausencia_hasta'] ?? null) : null,
            'delegado_a_id' => $delegadoId,
        ]);

        return back()->with('success', "Disponibilidad y delegación de {$user->name} actualizada correctamente.");
    }
}
