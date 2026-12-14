<?php

namespace App\Http\Controllers;

use App\Models\AbonoPago;
use App\Models\BitacoraAuditoria;
use App\Models\Condolencia;
use App\Models\DocumentoExpediente;
use App\Models\Expediente;
use App\Models\Urna;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DocumentoController extends Controller
{
    public function index(Request $request): View
    {
        $query = DocumentoExpediente::with(['expediente.fallecido', 'subidoPor']);

        if ($request->filled('tipo_documento')) {
            $query->where('tipo_documento', $request->tipo_documento);
        }

        if ($request->filled('expediente_id')) {
            $query->where('expediente_id', $request->expediente_id);
        }

        $documentos = $query->latest()->paginate(15)->withQueryString();
        $expedientes = Expediente::with('fallecido')->latest()->get();

        return view('documentos.index', compact('documentos', 'expedientes'));
    }

    public function destroy(DocumentoExpediente $documento): RedirectResponse
    {
        $nombre = $documento->nombre_archivo;
        $ruta = (string) $documento->ruta_s3;

        $documento->delete();

        if ($ruta !== '' && ! str_starts_with($ruta, 's3://') && ! str_contains($ruta, '..')) {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($ruta)) {
                    Storage::disk($disk)->delete($ruta);
                }
            }
        }

        return back()->with('success', "Documento \"{$nombre}\" eliminado correctamente.");
    }

    public function centroPdf(): View
    {
        $expedientes = Expediente::with(['cliente', 'fallecido', 'convenio'])->latest()->take(50)->get();
        $urnas = Urna::where('estado_urna', 'HABILITADO')->orderBy('modelo')->get();
        $abonos = AbonoPago::with(['expediente.cliente'])->latest('fecha_pago')->take(15)->get();

        return view('documentos.centro_pdf', compact('expedientes', 'urnas', 'abonos'));
    }

    public function condolencias(): View
    {
        $condolencias = Condolencia::with(['expediente.fallecido'])->latest()->paginate(15)->withQueryString();
        $expedientes = Expediente::with('fallecido')->withCount('condolencias')->latest()->take(30)->get();

        return view('documentos.condolencias', compact('condolencias', 'expedientes'));
    }

    public function toggleCondolencia(Condolencia $condolencia): RedirectResponse
    {
        $condolencia->update(['aprobado' => ! $condolencia->aprobado]);

        return back()->with('success', $condolencia->aprobado
            ? 'Mensaje aprobado y visible en el portal familiar.'
            : 'Mensaje ocultado del portal público.');
    }

    public function destroyCondolencia(Condolencia $condolencia): RedirectResponse
    {
        $remitente = $condolencia->nombre_remitente;
        $condolencia->delete();

        return back()->with('success', "Condolencia de \"{$remitente}\" eliminada correctamente.");
    }

    public function condolenciasPdf(Expediente $expediente): Response
    {
        $expediente->load(['fallecido', 'cliente', 'condolencias' => fn ($q) => $q->where('aprobado', true)->latest()]);

        BitacoraAuditoria::create([
            'modulo' => 'Documentos / Condolencias',
            'tabla_afectada' => 'expedientes',
            'registro_id' => $expediente->id,
            'accion' => 'EMISION_PDF',
            'valores_nuevos_json' => ['documento' => 'Libro Digital de Condolencias', 'folio' => $expediente->folio],
            'ip_origen' => request()->ip(),
            'usuario_id' => Auth::id(),
        ]);

        $pdf = Pdf::loadView('pdf.libro_condolencias', compact('expediente'));

        return $pdf->stream("Libro_Condolencias_{$expediente->folio}.pdf");
    }
}
