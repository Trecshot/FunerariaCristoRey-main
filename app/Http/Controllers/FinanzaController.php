<?php

namespace App\Http\Controllers;

use App\Models\AbonoPago;
use App\Models\BitacoraAuditoria;
use App\Models\ConvenioPrevisional;
use App\Models\Expediente;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanzaController extends Controller
{
    public function index(): View
    {
        $totales = DB::table('expedientes')
            ->whereNull('deleted_at')
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->selectRaw(
                'COALESCE(SUM(valor_total_servicio), 0) AS total_facturado,
                 COALESCE(SUM(monto_cobertura_convenio), 0) AS total_convenios,
                 COALESCE(SUM(saldo_pendiente), 0) AS total_por_cobrar'
            )
            ->first();

        $totalFacturado = (int) ($totales->total_facturado ?? 0);
        $totalConvenios = (int) ($totales->total_convenios ?? 0);
        $totalPorCobrar = (int) ($totales->total_por_cobrar ?? 0);

        $expedientes = Expediente::with(['cliente', 'fallecido', 'convenio'])
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $abonos = AbonoPago::with(['expediente.cliente'])
            ->where('estado_pago', 'VALIDO')
            ->latest('fecha_pago')
            ->take(20)
            ->get();

        $convenios = ConvenioPrevisional::where('estado_convenio', 'HABILITADO')->get();

        return view('finanzas.index', compact(
            'expedientes',
            'abonos',
            'convenios',
            'totalFacturado',
            'totalConvenios',
            'totalPorCobrar'
        ));
    }

    public function registrarAbono(Request $request, Expediente $expediente): RedirectResponse
    {
        $data = $request->validate([
            'monto_abonado' => 'required|integer|min:1000',
            'metodo_pago' => 'required|in:EFECTIVO,TRANSFERENCIA,TARJETA_DEBITO,TARJETA_CREDITO,CONVENIO_DIRECTO',
            'observacion' => 'nullable|string|max:255',
        ]);

        $abono = DB::transaction(function () use ($data, $expediente): ?AbonoPago {
            $expBloqueado = Expediente::lockForUpdate()->findOrFail($expediente->id);
            if ($data['monto_abonado'] > $expBloqueado->saldo_pendiente) {
                return null;
            }

            $folioComp = $this->generarSiguienteFolioComprobante();

            $nuevoAbono = AbonoPago::create([
                'folio_comprobante' => $folioComp,
                'expediente_id' => $expBloqueado->id,
                'monto_abonado' => $data['monto_abonado'],
                'metodo_pago' => $data['metodo_pago'],
                'fecha_pago' => now(),
                'observacion' => $data['observacion'] ?? 'Abono registrado en caja',
                'registrado_por_id' => Auth::id(),
            ]);

            $expBloqueado->decrement('saldo_pendiente', (int) $data['monto_abonado']);

            return $nuevoAbono;
        });

        if (! $abono) {
            return back()->with('error', 'El monto ingresado supera el saldo pendiente ($'.number_format($expediente->fresh()->saldo_pendiente, 0, ',', '.').').');
        }

        return back()->with('success', "Abono registrado con folio {$abono->folio_comprobante}. Saldo actualizado.");
    }

    public function comprobantePdf(AbonoPago $abono): Response
    {
        $abono->load(['expediente.cliente', 'expediente.fallecido', 'expediente.convenio']);

        BitacoraAuditoria::create([
            'modulo' => 'Finanzas / PDF',
            'tabla_afectada' => 'abonos_pagos',
            'registro_id' => $abono->id,
            'accion' => 'EMISION_PDF',
            'valores_nuevos_json' => ['documento' => 'Comprobante Foliado', 'folio' => $abono->folio_comprobante],
            'ip_origen' => request()->ip(),
            'usuario_id' => Auth::id(),
        ]);

        $pdf = Pdf::loadView('pdf.comprobante_pago', compact('abono'));

        return $pdf->stream("{$abono->folio_comprobante}.pdf");
    }

    public function cobranzas(): View
    {
        $baseQuery = Expediente::where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->where('saldo_pendiente', '>', 0);

        $todosSaldos = (clone $baseQuery)
            ->select(['id', 'saldo_pendiente', 'created_at'])
            ->get()
            ->map(function (Expediente $exp): Expediente {
                $dias = (int) Carbon::parse($exp->created_at)->diffInDays(now());
                $exp->tramo_mora = $dias >= 30 ? 'CRITICA_30' : ($dias >= 20 ? 'GESTION_20' : ($dias >= 10 ? 'PREVENTIVA_10' : 'AL_DIA'));

                return $exp;
            });

        $tramo10 = $todosSaldos->where('tramo_mora', 'PREVENTIVA_10');
        $tramo20 = $todosSaldos->where('tramo_mora', 'GESTION_20');
        $tramo30 = $todosSaldos->where('tramo_mora', 'CRITICA_30');

        $deudores = $baseQuery
            ->with(['cliente', 'fallecido', 'convenio'])
            ->orderBy('created_at', 'asc')
            ->paginate(15)
            ->withQueryString();

        $deudores->getCollection()->transform(function (Expediente $exp): Expediente {
            $dias = (int) Carbon::parse($exp->created_at)->diffInDays(now());
            $exp->dias_mora = $dias;
            $exp->tramo_mora = $dias >= 30 ? 'CRITICA_30' : ($dias >= 20 ? 'GESTION_20' : ($dias >= 10 ? 'PREVENTIVA_10' : 'AL_DIA'));

            return $exp;
        });

        return view('finanzas.cobranzas', compact('deudores', 'tramo10', 'tramo20', 'tramo30'));
    }

    public function convenios(): View
    {
        $convenios = ConvenioPrevisional::withCount('expedientes')->orderBy('nombre')->get();
        $expedientesConvenio = Expediente::with(['cliente', 'fallecido', 'convenio'])
            ->whereNotNull('convenio_id')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('finanzas.convenios', compact('convenios', 'expedientesConvenio'));
    }

    public function storeConvenio(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:100',
            'tipo' => 'required|in:IPS,AFP,FFAA_ORDEN,SINDICATO,PARTICULAR',
            'monto_tope_clp' => 'required|integer|min:0',
            'monto_tope_uf' => 'nullable|numeric|min:0|max:50',
            'requiere_resolucion' => 'nullable|boolean',
        ]);

        ConvenioPrevisional::create([
            'nombre' => $data['nombre'],
            'tipo' => $data['tipo'],
            'monto_tope_clp' => $data['monto_tope_clp'],
            'monto_tope_uf' => $data['monto_tope_uf'] ?? 0,
            'requiere_resolucion' => $request->boolean('requiere_resolucion'),
            'estado_convenio' => 'HABILITADO',
            'creado_por_id' => Auth::id(),
        ]);

        return back()->with('success', 'Convenio previsional registrado correctamente.');
    }

    public function destroyConvenio(ConvenioPrevisional $convenio): RedirectResponse
    {
        $enUsoActivo = $convenio->expedientes()
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->exists();

        if ($enUsoActivo) {
            return back()->with('error', "No se puede eliminar el convenio \"{$convenio->nombre}\" porque tiene expedientes activos asociados.");
        }

        $nombre = $convenio->nombre;
        $convenio->delete();

        return back()->with('success', "Convenio \"{$nombre}\" eliminado correctamente.");
    }

    public function convenioPdf(Expediente $expediente): Response
    {
        $expediente->load(['cliente', 'fallecido', 'convenio', 'urna']);

        BitacoraAuditoria::create([
            'modulo' => 'Finanzas / Convenios',
            'tabla_afectada' => 'expedientes',
            'registro_id' => $expediente->id,
            'accion' => 'EMISION_PDF',
            'valores_nuevos_json' => ['documento' => 'Liquidación Convenio Previsional', 'folio' => $expediente->folio],
            'ip_origen' => request()->ip(),
            'usuario_id' => Auth::id(),
        ]);

        $pdf = Pdf::loadView('pdf.liquidacion_convenios', compact('expediente'));

        return $pdf->stream("Liquidacion_Convenio_{$expediente->folio}.pdf");
    }

    private function generarSiguienteFolioComprobante(): string
    {
        $prefijo = 'COMP-'.date('Y').'-';
        $ultimoFolio = AbonoPago::withTrashed()
            ->where('folio_comprobante', 'like', $prefijo.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('folio_comprobante');

        $siguiente = 1;
        if (is_string($ultimoFolio) && preg_match('/(\d+)$/', $ultimoFolio, $matches) === 1) {
            $siguiente = ((int) $matches[1]) + 1;
        } else {
            $siguiente = AbonoPago::withTrashed()->count() + 1;
        }

        while (AbonoPago::withTrashed()->where('folio_comprobante', $prefijo.str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT))->exists()) {
            $siguiente++;
        }

        return $prefijo.str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
    }
}
