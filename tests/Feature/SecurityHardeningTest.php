<?php

namespace Tests\Feature;

use App\Models\DocumentoExpediente;
use App\Models\Expediente;
use App\Models\Urna;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $chofer;

    private User $bodega;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@cristorey.cl')->firstOrFail();
        $this->chofer = User::where('email', 'chofer@cristorey.cl')->firstOrFail();
        $this->bodega = User::where('email', 'bodega@cristorey.cl')->firstOrFail();
    }

    public function test_raw_ids_sqli_and_tampered_hashes_are_rejected_in_urls(): void
    {
        $expediente = Expediente::firstOrFail();
        $urna = Urna::firstOrFail();

        // ID numérico plano debe devolver 404
        $this->actingAs($this->admin)->get("/expedientes/{$expediente->id}")->assertNotFound();
        $this->actingAs($this->admin)->get("/urnas/{$urna->id}/hoja-medidas")->assertNotFound();

        // Intentos de inyección en URL deben devolver 404
        $this->actingAs($this->admin)->get("/expedientes/1' OR '1'='1")->assertNotFound();
        $this->actingAs($this->admin)->get('/expedientes/1 UNION SELECT 1,2,3')->assertNotFound();

        // Hash de otro modelo (Urna usado en ruta de Expediente) debe devolver 404
        $this->actingAs($this->admin)->get("/expedientes/{$urna->getRouteKey()}")->assertNotFound();

        // Hash alterado en un carácter debe devolver 404
        $hashValido = $expediente->getRouteKey();
        $hashAlterado = substr($hashValido, 0, -1).($hashValido[-1] === 'A' ? 'B' : 'A');
        $this->actingAs($this->admin)->get("/expedientes/{$hashAlterado}")->assertNotFound();

        // Hash válido sí resuelve
        $this->actingAs($this->admin)->get(route('expedientes.show', $expediente, false))->assertOk();
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        $this->chofer->update(['estado_usuario' => 'INACTIVO']);

        $this->post('/login', [
            'email' => $this->chofer->email,
            'password' => '12345678',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_roleless_and_unauthorized_users_are_blocked_from_dashboard_and_config(): void
    {
        $sinRol = User::factory()->create();

        $this->actingAs($sinRol)->get('/dashboard')->assertForbidden();
        $this->actingAs($sinRol)->get('/configuracion')->assertForbidden();
        $this->actingAs($this->chofer)->get('/configuracion')->assertForbidden();
        $this->actingAs($this->bodega)->get('/documentos')->assertForbidden();
        $this->actingAs($this->bodega)->get('/condolencias')->assertForbidden();
    }

    public function test_chofer_cannot_access_unassigned_expedientes_or_mutate_records(): void
    {
        $expediente = Expediente::firstOrFail();
        $documento = DocumentoExpediente::firstOrFail();

        // Chofer asignado sí puede ver
        $this->actingAs($this->chofer)
            ->get(route('expedientes.show', $expediente, false))
            ->assertOk();

        // Otro chofer no asignado no puede ver expediente, documento ni contrato PDF
        $otroChofer = User::factory()->create([
            'rol_id' => $this->chofer->rol_id,
            'estado_usuario' => 'HABILITADO',
        ]);

        $this->actingAs($otroChofer)->get(route('expedientes.show', $expediente, false))->assertForbidden();
        $this->actingAs($otroChofer)->get(route('documentos.ver', $documento, false))->assertForbidden();
        $this->actingAs($otroChofer)->get(route('expedientes.contrato-pdf', $expediente, false))->assertForbidden();

        // Chofer tampoco puede buscar clientes, cambiar estado ni subir documentos
        $this->actingAs($this->chofer)->get('/api/clientes/buscar?rut=11.456.789-2')->assertForbidden();
        $this->actingAs($this->chofer)->patch(route('expedientes.estado', $expediente, false), ['estado_expediente' => 'CERRADO'])->assertForbidden();
        $this->actingAs($this->chofer)->post('/clientes', ['rut' => '11.456.789-2'])->assertForbidden();
    }

    public function test_like_wildcard_and_malformed_calendar_dates_are_handled_safely(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/clientes/buscar?rut=%25')
            ->assertOk()
            ->assertJson(['encontrado' => false]);

        $this->actingAs($this->admin)
            ->get('/calendario?fecha=invalid-date-payload')
            ->assertOk();
    }

    public function test_uploaded_documents_are_stored_privately_and_external_urls_require_https(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $expediente = Expediente::firstOrFail();
        $archivo = UploadedFile::fake()->create('carnet.pdf', 120, 'application/pdf');

        $this->actingAs($this->admin)
            ->post(route('expedientes.documentos.store', $expediente, false), [
                'tipo_documento' => 'CARNET_CONTRATANTE',
                'archivo' => $archivo,
            ])
            ->assertRedirect();

        $doc = DocumentoExpediente::latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($doc->ruta_s3);
        Storage::disk('public')->assertMissing($doc->ruta_s3);

        // URL externa sin HTTPS debe ser rechazada
        $this->actingAs($this->admin)
            ->post(route('urnas.store', [], false), [
                'codigo_sku' => 'URN-TEST-HTTPS',
                'modelo' => 'Urna Prueba',
                'categoria_tamano' => 'ESTANDAR',
                'acabado_tallado' => 'LISA',
                'color' => 'Roble',
                'largo_cm' => 195,
                'ancho_cm' => 64,
                'alto_cm' => 52,
                'precio_venta' => 500000,
                'stock_salon' => 1,
                'stock_taller' => 1,
                'proveedor_origen' => 'SAN_JAVIER',
                'foto_url_externa' => 'http://169.254.169.254/latest/meta-data/',
            ])
            ->assertSessionHasErrors('foto_url_externa');
    }

    public function test_security_headers_and_xss_escaping_are_present(): void
    {
        $expediente = Expediente::firstOrFail();

        $this->post(route('publico.condolencia.store', $expediente->folio, false), [
            'nombre_remitente' => '<script>alert("xss")</script>Juan',
            'relacion' => 'Amigo',
            'mensaje' => 'Descansa en paz <img src=x onerror=alert(1)>',
        ])->assertRedirect();

        $response = $this->get(route('publico.memorial', $expediente->folio, false));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $html = (string) $response->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
