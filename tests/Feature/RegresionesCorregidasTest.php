<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ConvenioPrevisional;
use App\Models\DocumentoExpediente;
use App\Models\Expediente;
use App\Models\Fallecido;
use App\Models\Urna;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PoblacionDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegresionesCorregidasTest extends TestCase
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

    public function test_bodega_forms_use_hashed_route_keys_and_kardex_operations_work(): void
    {
        $urna = Urna::where('codigo_sku', 'URN-SJ-001')->firstOrFail();
        $tallerInicial = $urna->stock_taller;

        $response = $this->actingAs($this->bodega)->get('/bodega');
        $response->assertOk()
            ->assertSee($urna->getRouteKey(), false)
            ->assertSee(route('urnas.reponer', $urna), false)
            ->assertSee(route('urnas.salida', $urna), false);

        $this->actingAs($this->bodega)
            ->post(route('urnas.reponer', $urna, false), [
                'proveedor' => 'SAN_JAVIER',
                'destino' => 'TALLER',
                'cantidad' => 2,
                'observacion' => 'Guía #100',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($tallerInicial + 2, $urna->fresh()->stock_taller);

        $this->actingAs($this->bodega)
            ->post(route('urnas.salida', $urna, false), [
                'ubicacion' => 'TALLER',
                'cantidad' => 1,
                'motivo' => 'Traslado externo',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($tallerInicial + 1, $urna->fresh()->stock_taller);
    }

    public function test_expediente_update_handles_urna_swap_and_validates_stock_reservation_fleet_and_dates(): void
    {
        $expediente = Expediente::firstOrFail();
        $urnaOriginal = $expediente->urna;
        $urnaNueva = Urna::where('codigo_sku', 'URN-ST-002')->firstOrFail();
        $urnaReservada = Urna::where('reservada_en_vida', true)->firstOrFail();

        $urnaSinStock = Urna::create([
            'codigo_sku' => 'URN-ZERO-01',
            'modelo' => 'Urna Sin Stock',
            'categoria_tamano' => 'ESTANDAR',
            'acabado_tallado' => 'LISA',
            'color' => 'Negro',
            'largo_cm' => 195,
            'ancho_cm' => 64,
            'alto_cm' => 52,
            'precio_venta' => 700000,
            'stock_salon' => 0,
            'stock_taller' => 0,
            'proveedor_origen' => 'SAN_JAVIER',
            'creado_por_id' => $this->admin->id,
        ]);

        $payloadBase = [
            'urna_id' => $urnaOriginal->id,
            'vehiculo_id' => $expediente->vehiculo_id,
            'chofer_id' => $expediente->chofer_id,
            'ayudante_id' => $expediente->ayudante_id,
            'tipo_servicio' => $expediente->tipo_servicio,
            'lugar_velatorio' => $expediente->lugar_velatorio,
            'fecha_inicio_velatorio' => $expediente->fecha_inicio_velatorio->format('Y-m-d H:i:s'),
            'fecha_cortejo' => $expediente->fecha_cortejo->format('Y-m-d H:i:s'),
            'cementerio_destino' => $expediente->cementerio_destino,
            'convenio_id' => $expediente->convenio_id,
            'valor_total_servicio' => $expediente->valor_total_servicio,
            'motivo_cambio' => 'Ajuste solicitado por familia',
        ];

        // 1. Cortejo anterior al velatorio debe rechazarse
        $this->actingAs($this->admin)
            ->put(route('expedientes.update', $expediente, false), array_merge($payloadBase, [
                'fecha_cortejo' => $expediente->fecha_inicio_velatorio->copy()->subHour()->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors('fecha_cortejo');

        // 2. Urna sin stock debe bloquearse y no bajar a negativo
        $this->actingAs($this->admin)
            ->put(route('expedientes.update', $expediente, false), array_merge($payloadBase, [
                'urna_id' => $urnaSinStock->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, $urnaSinStock->fresh()->stock_taller);
        $this->assertSame($urnaOriginal->id, $expediente->fresh()->urna_id);

        // 3. Urna reservada en vida para otro RUT debe bloquearse
        $this->actingAs($this->admin)
            ->put(route('expedientes.update', $expediente, false), array_merge($payloadBase, [
                'urna_id' => $urnaReservada->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 4. Cambio válido de urna reintegra anterior con DEVOLUCION_ANULACION y rebaja la nueva
        $tallerOriginalAntes = $urnaOriginal->stock_taller;
        $salonNuevaAntes = $urnaNueva->stock_salon;

        $this->actingAs($this->admin)
            ->put(route('expedientes.update', $expediente, false), array_merge($payloadBase, [
                'urna_id' => $urnaNueva->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($urnaNueva->id, $expediente->fresh()->urna_id);
        $this->assertSame($tallerOriginalAntes + 1, $urnaOriginal->fresh()->stock_taller);
        $this->assertSame($salonNuevaAntes - 1, $urnaNueva->fresh()->stock_salon);
        $this->assertDatabaseHas('movimientos_inventario', [
            'urna_id' => $urnaOriginal->id,
            'tipo_movimiento' => 'DEVOLUCION_ANULACION',
            'cantidad' => 1,
        ]);
    }

    public function test_annulment_returns_urna_once_and_keeps_vehicle_busy_when_shared_with_another_active_expediente(): void
    {
        $expediente1 = Expediente::firstOrFail();
        $vehiculo = $expediente1->vehiculo;
        $urna = $expediente1->urna;
        $tallerAntes = $urna->stock_taller;

        $expediente2 = Expediente::create([
            'folio' => 'EXP-2026-9999',
            'cliente_id' => $expediente1->cliente_id,
            'fallecido_id' => $expediente1->fallecido_id,
            'urna_id' => $urna->id,
            'vehiculo_id' => $vehiculo->id,
            'chofer_id' => $this->chofer->id,
            'tipo_servicio' => 'VELATORIO_Y_SEPULTACION',
            'lugar_velatorio' => 'Capilla Central',
            'fecha_inicio_velatorio' => now()->addDays(3),
            'fecha_cortejo' => now()->addDays(4),
            'cementerio_destino' => 'Cementerio General',
            'valor_total_servicio' => 1200000,
            'monto_cobertura_convenio' => 0,
            'saldo_pendiente' => 1200000,
            'estado_expediente' => 'ABIERTO',
            'creado_por_id' => $this->admin->id,
        ]);

        // Anular expediente1 mediante estado: devuelve 1 urna pero NO libera el vehículo porque expediente2 sigue activo
        $this->actingAs($this->admin)
            ->patch(route('expedientes.estado', $expediente1, false), [
                'estado_expediente' => 'ANULADO_INACTIVO',
            ])
            ->assertRedirect();

        $this->assertSame($tallerAntes + 1, $urna->fresh()->stock_taller);
        $this->assertSame('EN_SERVICIO', $vehiculo->fresh()->estado_vehiculo);

        // Eliminar lógicamente expediente1 ya anulado NO debe devolver la urna una segunda vez
        $this->actingAs($this->admin)
            ->delete(route('expedientes.destroy', $expediente1, false))
            ->assertRedirect();

        $this->assertSame($tallerAntes + 1, $urna->fresh()->stock_taller);
        $this->assertSame('EN_SERVICIO', $vehiculo->fresh()->estado_vehiculo);

        // Al cerrar expediente2, el vehículo sí pasa a DISPONIBLE
        $this->actingAs($this->admin)
            ->patch(route('expedientes.estado', $expediente2, false), [
                'estado_expediente' => 'CERRADO',
            ])
            ->assertRedirect();

        $this->assertSame('DISPONIBLE', $vehiculo->fresh()->estado_vehiculo);
    }

    public function test_updating_fallecido_preserves_and_updates_sml_fields_without_silent_data_loss(): void
    {
        $fallecido = Fallecido::firstOrFail();
        $fallecido->update([
            'causa_muerte_preliminar' => 'Traumatismo en investigación',
            'intervencion_sml' => true,
            'numero_oficio_fiscalia' => 'OF-SML-2026-777',
        ]);

        // Envío sin campos SML preserva los existentes
        $this->actingAs($this->admin)
            ->put(route('fallecidos.update', $fallecido, false), [
                'rut' => $fallecido->rut,
                'nombre_completo' => $fallecido->nombre_completo,
                'fecha_fallecimiento' => $fallecido->fecha_fallecimiento->format('Y-m-d H:i:s'),
                'lugar_fallecimiento' => $fallecido->lugar_fallecimiento,
                'comuna_defuncion' => $fallecido->comuna_defuncion,
                'estado_civil' => 'Viudo(a)',
                'escolaridad' => 'Superior',
                'profesion' => 'Profesor',
            ])
            ->assertRedirect();

        $fallecido->refresh();
        $this->assertTrue($fallecido->intervencion_sml);
        $this->assertSame('OF-SML-2026-777', $fallecido->numero_oficio_fiscalia);
        $this->assertSame('Traumatismo en investigación', $fallecido->causa_muerte_preliminar);
        $this->assertSame('Profesor', $fallecido->profesion);

        // Envío explícito con intervencion_sml = 0 limpia el oficio
        $this->actingAs($this->admin)
            ->put(route('fallecidos.update', $fallecido, false), [
                'rut' => $fallecido->rut,
                'nombre_completo' => $fallecido->nombre_completo,
                'fecha_fallecimiento' => $fallecido->fecha_fallecimiento->format('Y-m-d H:i:s'),
                'lugar_fallecimiento' => $fallecido->lugar_fallecimiento,
                'comuna_defuncion' => $fallecido->comuna_defuncion,
                'causa_muerte_preliminar' => 'Causa natural confirmada',
                'intervencion_sml' => '0',
                'numero_oficio_fiscalia' => '',
            ])
            ->assertRedirect();

        $fallecido->refresh();
        $this->assertFalse($fallecido->intervencion_sml);
        $this->assertNull($fallecido->numero_oficio_fiscalia);
        $this->assertSame('Causa natural confirmada', $fallecido->causa_muerte_preliminar);
    }

    public function test_postgresql_column_lengths_are_respected_for_phone_and_document_filename(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin)
            ->post('/usuarios', [
                'rut' => '18.999.888-7',
                'name' => 'Usuario Telefono Largo',
                'email' => 'largo@cristorey.cl',
                'telefono' => str_repeat('9', 21),
                'rol_id' => $this->chofer->rol_id,
                'password' => 'PasswordSeguro123!',
            ])
            ->assertSessionHasErrors('telefono');

        $expediente = Expediente::firstOrFail();
        $nombreLargo = str_repeat('a', 210).'.pdf';
        $archivo = UploadedFile::fake()->create($nombreLargo, 64, 'application/pdf');

        $this->actingAs($this->admin)
            ->post(route('expedientes.documentos.store', $expediente, false), [
                'tipo_documento' => 'OTRO',
                'archivo' => $archivo,
            ])
            ->assertRedirect();

        $doc = DocumentoExpediente::latest('id')->firstOrFail();
        $this->assertLessThanOrEqual(180, mb_strlen($doc->nombre_archivo));
        $this->assertStringEndsWith('.pdf', $doc->nombre_archivo);
    }

    public function test_chofer_scope_is_isolated_in_operaciones_and_inactive_delegator_cannot_grant_admin_role(): void
    {
        $otroChofer = User::factory()->create([
            'rol_id' => $this->chofer->rol_id,
            'estado_usuario' => 'HABILITADO',
        ]);

        $clienteAjeno = Expediente::firstOrFail()->cliente;
        $fallecidoAjeno = Expediente::firstOrFail()->fallecido;

        // Otro chofer sin expedientes asignados no debe ver clientes ni fallecidos ajenos
        $this->actingAs($otroChofer)
            ->get('/clientes')
            ->assertOk()
            ->assertDontSee($clienteAjeno->nombre_completo)
            ->assertDontSee('+ Registrar / Actualizar Cliente');

        $this->actingAs($otroChofer)
            ->get('/fallecidos')
            ->assertOk()
            ->assertDontSee($fallecidoAjeno->nombre_completo)
            ->assertDontSee('Completar Datos');

        // Admin inactivo en vacaciones NO delega rol admin
        $adminInactivo = User::factory()->create([
            'rol_id' => $this->admin->rol_id,
            'estado_usuario' => 'INACTIVO',
            'en_vacaciones' => true,
            'delegado_a_id' => $otroChofer->id,
        ]);

        $this->assertFalse($otroChofer->fresh()->tieneRol(['admin']));
        $this->actingAs($otroChofer->fresh())->get('/usuarios')->assertForbidden();
        $this->assertSame('INACTIVO', $adminInactivo->estado_usuario);
    }

    public function test_inactive_vehicle_cannot_be_assigned_and_dashboard_convenios_do_not_double_count(): void
    {
        $expediente = Expediente::firstOrFail();
        $vehiculoInactivo = Vehiculo::where('estado_vehiculo', 'DISPONIBLE')->firstOrFail();
        $vehiculoInactivo->update(['estado_vehiculo' => 'INACTIVO']);

        $this->actingAs($this->admin)
            ->patch(route('vehiculos.asignar', $expediente, false), [
                'vehiculo_id' => $vehiculoInactivo->id,
                'chofer_id' => $this->chofer->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $convenioFfaa = ConvenioPrevisional::where('tipo', 'FFAA_ORDEN')->firstOrFail();
        $expediente->update(['convenio_id' => $convenioFfaa->id]);

        $response = $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        $conveniosStats = $response->viewData('conveniosStats');

        $totalActivos = Expediente::where('estado_expediente', '!=', 'ANULADO_INACTIVO')->count();
        $this->assertSame($totalActivos, array_sum($conveniosStats));
        $this->assertSame(1, $conveniosStats['Dipreca / Capredena']);
    }

    public function test_documentos_filter_preserves_selected_option_and_lists_all_valid_types(): void
    {
        $response = $this->actingAs($this->admin)->get('/documentos?tipo_documento=CARNET_CONTRATANTE');

        $response->assertOk()
            ->assertSee('value="CARNET_CONTRATANTE" selected', false)
            ->assertSee('value="CARNET_FALLECIDO"', false)
            ->assertSee('value="HOJA_MEDIDAS_CEMENTERIO"', false)
            ->assertSee('value="OTRO"', false);
    }

    public function test_poblacion_demo_seeder_is_idempotent_and_populates_all_modules(): void
    {
        $this->seed(PoblacionDemoSeeder::class);
        $totalExpedientes = Expediente::count();
        $totalClientes = Cliente::count();
        $totalFallecidos = Fallecido::count();

        // Ejecutar segunda vez no debe duplicar registros
        $this->seed(PoblacionDemoSeeder::class);

        $this->assertSame($totalExpedientes, Expediente::count());
        $this->assertSame($totalClientes, Cliente::count());
        $this->assertSame($totalFallecidos, Fallecido::count());
        $this->assertGreaterThanOrEqual(8, $totalExpedientes);

        $this->actingAs($this->admin)->get('/calendario')->assertOk()->assertDontSee('0 actividad(es) programada(s)');
        $this->actingAs($this->admin)->get('/clientes')->assertOk()->assertSee('Carlos Alberto Sepúlveda Morales');
        $this->actingAs($this->admin)->get('/fallecidos')->assertOk()->assertSee('Elena del Carmen Morales Vera');
        $this->actingAs($this->admin)->get('/bodega')->assertOk()->assertSee('Guía despacho #SJ-4821');
        $this->actingAs($this->admin)->get('/cobranzas')->assertOk()->assertSee('EXP-2026-0007');
        $this->actingAs($this->admin)->get('/dashboard')->assertOk();
    }
}
