<?php

namespace Database\Seeders;

use App\Models\AbonoPago;
use App\Models\Cliente;
use App\Models\Condolencia;
use App\Models\ConvenioPrevisional;
use App\Models\DocumentoExpediente;
use App\Models\Expediente;
use App\Models\Fallecido;
use App\Models\MovimientoInventario;
use App\Models\Urna;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Database\Seeder;

class PoblacionDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@cristorey.cl')->first() ?? User::firstOrFail();
        $coord = User::where('email', 'coordinador@cristorey.cl')->first() ?? $admin;
        $bodega = User::where('email', 'bodega@cristorey.cl')->first() ?? $admin;
        $chofer = User::where('email', 'chofer@cristorey.cl')->first() ?? $admin;
        $finanzas = User::where('email', 'finanzas@cristorey.cl')->first() ?? $admin;

        $convIps = ConvenioPrevisional::where('tipo', 'IPS')->first();
        $convAfp = ConvenioPrevisional::where('tipo', 'AFP')->first();
        $convFfaa = ConvenioPrevisional::where('tipo', 'FFAA_ORDEN')->first();
        $convPart = ConvenioPrevisional::where('tipo', 'PARTICULAR')->first();

        $urnaCaoba = Urna::where('codigo_sku', 'URN-SJ-001')->first() ?? Urna::firstOrFail();
        $urnaRoble = Urna::where('codigo_sku', 'URN-ST-002')->first() ?? $urnaCaoba;
        $urnaNino = Urna::where('codigo_sku', 'URN-NIN-003')->first() ?? $urnaCaoba;
        $urnaXl = Urna::where('codigo_sku', 'URN-XL-004')->first() ?? $urnaCaoba;

        $carroza1 = Vehiculo::where('patente', 'RK-BL-42')->first() ?? Vehiculo::first();
        $carroza2 = Vehiculo::where('patente', 'PL-RT-88')->first() ?? $carroza1;
        $furgon = Vehiculo::where('patente', 'ST-GH-19')->first() ?? $carroza1;

        // 1. Cuarto vehículo para completar la grilla de 4 columnas en Flota
        $vehApoyo = Vehiculo::firstOrCreate(
            ['patente' => 'WX-YZ-65'],
            [
                'marca_modelo' => 'Toyota Rav4 Vehículo de Acompañamiento',
                'tipo_vehiculo' => 'VEHICULO_ACOMPANAMIENTO',
                'anio' => 2024,
                'kilometraje' => 18400,
                'estado_vehiculo' => 'DISPONIBLE',
                'creado_por_id' => $admin->id,
            ]
        );

        // 2. Completar datos de Registro Civil del fallecido inicial si aún están vacíos
        $fallecidoInicial = Fallecido::where('rut', '5.678.901-3')->first();
        if ($fallecidoInicial && $fallecidoInicial->estado_civil === null) {
            $fallecidoInicial->update([
                'estado_civil' => 'Casado(a)',
                'escolaridad' => 'Media Completa',
                'profesion' => 'Comerciante jubilado',
            ]);
        }

        // 3. Familias / Clientes de La Araucanía
        $clienteRiquelme = Cliente::where('rut', '11.456.789-2')->first();

        $cliSepulveda = Cliente::firstOrCreate(
            ['rut' => '13.245.876-4'],
            [
                'nombre_completo' => 'Carlos Alberto Sepúlveda Morales',
                'telefono' => '+56 9 8451 2230',
                'email' => 'csepulveda.tco@gmail.com',
                'direccion' => 'Calle Manuel Montt 1120',
                'comuna' => 'Temuco',
                'creado_por_id' => $coord->id,
            ]
        );

        $cliHuenchullan = Cliente::firstOrCreate(
            ['rut' => '14.876.543-1'],
            [
                'nombre_completo' => 'Rosa Ester Huenchullán Catrileo',
                'telefono' => '+56 9 7721 9045',
                'email' => 'rosa.huenchullan@outlook.cl',
                'direccion' => 'Av. Maquehue 458',
                'comuna' => 'Padre Las Casas',
                'creado_por_id' => $coord->id,
            ]
        );

        $cliValenzuela = Cliente::firstOrCreate(
            ['rut' => '10.654.321-8'],
            [
                'nombre_completo' => 'Patricio Hernán Valenzuela Lagos',
                'telefono' => '+56 9 9334 1180',
                'email' => 'pvalenzuela@araucania.cl',
                'direccion' => 'Pedro de Valdivia 0620',
                'comuna' => 'Temuco',
                'creado_por_id' => $coord->id,
            ]
        );

        $cliCarrasco = Cliente::firstOrCreate(
            ['rut' => '16.112.908-5'],
            [
                'nombre_completo' => 'Andrea Paola Carrasco Fuentes',
                'telefono' => '+56 9 6890 4412',
                'email' => 'andrea.carrasco@gmail.com',
                'direccion' => 'Av. Camilo Henríquez 790',
                'comuna' => 'Villarrica',
                'creado_por_id' => $coord->id,
            ]
        );

        $cliMolina = Cliente::firstOrCreate(
            ['rut' => '9.874.120-K'],
            [
                'nombre_completo' => 'Jorge Eduardo Molina Paredes',
                'telefono' => '+56 9 8112 3399',
                'email' => 'jmolina.lautaro@gmail.com',
                'direccion' => 'Calle O’Higgins 315',
                'comuna' => 'Lautaro',
                'creado_por_id' => $coord->id,
            ]
        );

        $cliNavarrete = Cliente::firstOrCreate(
            ['rut' => '12.908.345-7'],
            [
                'nombre_completo' => 'Verónica Isabel Navarrete Soto',
                'telefono' => '+56 9 9456 7701',
                'email' => 'vnavarrete@gmail.com',
                'direccion' => 'Los Pablos 1980, Depto 304',
                'comuna' => 'Temuco',
                'creado_por_id' => $coord->id,
            ]
        );

        // 4. Fallecidos con ficha Registro Civil completa
        $fal2 = Fallecido::firstOrCreate(
            ['rut' => '4.912.340-6'],
            [
                'nombre_completo' => 'Elena del Carmen Morales Vera',
                'fecha_nacimiento' => '1941-08-23',
                'fecha_fallecimiento' => now()->subHours(10),
                'lugar_fallecimiento' => 'Clínica Alemana de Temuco',
                'comuna_defuncion' => 'Temuco',
                'escolaridad' => 'Superior / Universitaria',
                'profesion' => 'Profesora normalista jubilada',
                'estado_civil' => 'Viudo(a)',
                'causa_muerte_preliminar' => 'Paro cardiorrespiratorio',
                'intervencion_sml' => false,
                'creado_por_id' => $coord->id,
            ]
        );

        $fal3 = Fallecido::firstOrCreate(
            ['rut' => '6.234.819-2'],
            [
                'nombre_completo' => 'Segundo Antonio Huenchullán Paillalef',
                'fecha_nacimiento' => '1952-03-15',
                'fecha_fallecimiento' => now()->subHours(6),
                'lugar_fallecimiento' => 'Hospital Makewe',
                'comuna_defuncion' => 'Padre Las Casas',
                'escolaridad' => 'Básica Completa',
                'profesion' => 'Agricultor',
                'estado_civil' => 'Casado(a)',
                'causa_muerte_preliminar' => 'Neumonía aguda',
                'intervencion_sml' => false,
                'creado_por_id' => $coord->id,
            ]
        );

        $fal4 = Fallecido::firstOrCreate(
            ['rut' => '5.401.229-9'],
            [
                'nombre_completo' => 'Manuel Jesús Valenzuela Ortiz',
                'fecha_nacimiento' => '1948-11-04',
                'fecha_fallecimiento' => now()->subDay(),
                'lugar_fallecimiento' => 'Domicilio particular',
                'comuna_defuncion' => 'Temuco',
                'escolaridad' => 'Media Completa',
                'profesion' => 'Suboficial (R) Carabineros',
                'estado_civil' => 'Casado(a)',
                'causa_muerte_preliminar' => 'Accidente vascular encefálico',
                'intervencion_sml' => false,
                'creado_por_id' => $coord->id,
            ]
        );

        $fal5 = Fallecido::firstOrCreate(
            ['rut' => '7.812.004-1'],
            [
                'nombre_completo' => 'Humberto Enrique Carrasco Díaz',
                'fecha_nacimiento' => '1958-01-19',
                'fecha_fallecimiento' => now()->subDays(14),
                'lugar_fallecimiento' => 'Hospital de Villarrica',
                'comuna_defuncion' => 'Villarrica',
                'escolaridad' => 'Media Completa',
                'profesion' => 'Técnico mecánico',
                'estado_civil' => 'Divorciado(a)',
                'causa_muerte_preliminar' => 'Traumatismo por accidente en ruta',
                'intervencion_sml' => true,
                'numero_oficio_fiscalia' => 'OF-SML-2026-4120',
                'creado_por_id' => $coord->id,
            ]
        );

        $fal6 = Fallecido::firstOrCreate(
            ['rut' => '4.330.715-8'],
            [
                'nombre_completo' => 'Gladys Margarita Paredes Riquelme',
                'fecha_nacimiento' => '1939-06-30',
                'fecha_fallecimiento' => now()->subDays(24),
                'lugar_fallecimiento' => 'Hospital Dr. Abraham Godoy Peña',
                'comuna_defuncion' => 'Lautaro',
                'escolaridad' => 'Básica Completa',
                'profesion' => 'Dueña de casa',
                'estado_civil' => 'Viudo(a)',
                'causa_muerte_preliminar' => 'Insuficiencia renal crónica',
                'intervencion_sml' => false,
                'creado_por_id' => $coord->id,
            ]
        );

        $fal7 = Fallecido::firstOrCreate(
            ['rut' => '5.118.902-K'],
            [
                'nombre_completo' => 'Arturo Segundo Navarrete Alarcón',
                'fecha_nacimiento' => '1944-09-10',
                'fecha_fallecimiento' => now()->subDays(38),
                'lugar_fallecimiento' => 'Hospital Dr. Hernán Henríquez Aravena',
                'comuna_defuncion' => 'Temuco',
                'escolaridad' => 'Superior / Universitaria',
                'profesion' => 'Contador auditor',
                'estado_civil' => 'Casado(a)',
                'causa_muerte_preliminar' => 'Infarto agudo al miocardio',
                'intervencion_sml' => false,
                'creado_por_id' => $coord->id,
            ]
        );

        $fal8 = Fallecido::firstOrCreate(
            ['rut' => '3.987.654-3'],
            [
                'nombre_completo' => 'Aurelia Ester Castro Sandoval',
                'fecha_nacimiento' => '1936-02-14',
                'fecha_fallecimiento' => now()->subMonths(2)->subDays(5),
                'lugar_fallecimiento' => 'Domicilio particular',
                'comuna_defuncion' => 'Temuco',
                'escolaridad' => 'Media Completa',
                'profesion' => 'Modista',
                'estado_civil' => 'Viudo(a)',
                'causa_muerte_preliminar' => 'Causa natural',
                'intervencion_sml' => false,
                'creado_por_id' => $coord->id,
            ]
        );

        // 5. Expedientes: 3 programados ESTA SEMANA (llenan el Calendario) + 4 históricos (llenan Gráficos y Cobranzas 10/20/30+)
        $expedientesDefinidos = [
            // Esta semana — Servicio 1: Velatorio + Misa + Funeral
            [
                'folio' => 'EXP-2026-0002',
                'cliente_id' => $cliSepulveda->id,
                'fallecido_id' => $fal2->id,
                'urna_id' => $urnaRoble->id,
                'vehiculo_id' => $carroza2?->id,
                'chofer_id' => $chofer->id,
                'ayudante_id' => $bodega->id,
                'convenio_id' => $convAfp?->id,
                'tipo_servicio' => 'VELATORIO_Y_SEPULTACION',
                'lugar_velatorio' => 'Capilla Salón Calle Blanco #412, Temuco',
                'fecha_instalacion' => now()->copy()->setTime(10, 0),
                'fecha_inicio_velatorio' => now()->copy()->setTime(11, 30),
                'fecha_misa' => now()->copy()->addDay()->setTime(11, 0),
                'lugar_misa' => 'Parroquia San Juan Bautista, Temuco',
                'fecha_cortejo' => now()->copy()->addDay()->setTime(15, 0),
                'fecha_retiro_carroza' => now()->copy()->addDay()->setTime(17, 0),
                'cementerio_destino' => 'Cementerio Parque del Sendero Temuco',
                'metadatos_ruta_json' => [
                    'sector_rural' => false,
                    'observaciones_chofer' => 'Salida puntual desde capilla hacia parroquia',
                ],
                'limite_legal_seremi_at' => now()->copy()->addHours(20),
                'valor_total_servicio' => 1680000,
                'monto_cobertura_convenio' => 577500,
                'saldo_pendiente' => 502500,
                'fecha_vencimiento_pago' => now()->copy()->addDays(15)->toDateString(),
                'estado_expediente' => 'EN_PROCESO',
                'created_at' => now()->copy()->subHours(8),
            ],
            // Esta semana — Servicio 2: Cremación + Misa
            [
                'folio' => 'EXP-2026-0003',
                'cliente_id' => $cliHuenchullan->id,
                'fallecido_id' => $fal3->id,
                'urna_id' => $urnaCaoba->id,
                'vehiculo_id' => $furgon?->id,
                'chofer_id' => $chofer->id,
                'ayudante_id' => null,
                'convenio_id' => $convIps?->id,
                'tipo_servicio' => 'CREMACION',
                'lugar_velatorio' => 'Sede Comunitaria Maquehue, Padre Las Casas',
                'fecha_instalacion' => now()->copy()->addDay()->setTime(9, 0),
                'fecha_inicio_velatorio' => now()->copy()->addDay()->setTime(10, 0),
                'fecha_misa' => now()->copy()->addDays(2)->setTime(10, 30),
                'lugar_misa' => 'Iglesia San Antonio, Padre Las Casas',
                'fecha_cortejo' => now()->copy()->addDays(2)->setTime(14, 0),
                'fecha_retiro_carroza' => now()->copy()->addDays(2)->setTime(16, 30),
                'cementerio_destino' => 'Crematorio Parque del Sendero Temuco',
                'metadatos_ruta_json' => [
                    'sector_rural' => true,
                    'observaciones_chofer' => 'Camino vecinal ripiado, coordinar acceso con familia',
                ],
                'limite_legal_seremi_at' => now()->copy()->addHours(36),
                'valor_total_servicio' => 1390000,
                'monto_cobertura_convenio' => 1070000,
                'saldo_pendiente' => 120000,
                'fecha_vencimiento_pago' => now()->copy()->addDays(12)->toDateString(),
                'estado_expediente' => 'ABIERTO',
                'created_at' => now()->copy()->subHours(4),
            ],
            // Esta semana — Servicio 3: Convenio FF.AA. (DIPRECA / CAPREDENA)
            [
                'folio' => 'EXP-2026-0004',
                'cliente_id' => $cliValenzuela->id,
                'fallecido_id' => $fal4->id,
                'urna_id' => $urnaXl->id,
                'vehiculo_id' => $vehApoyo->id,
                'chofer_id' => $chofer->id,
                'ayudante_id' => $bodega->id,
                'convenio_id' => $convFfaa?->id,
                'tipo_servicio' => 'VELATORIO_Y_SEPULTACION',
                'lugar_velatorio' => 'Capilla Institucional Temuco',
                'fecha_instalacion' => now()->copy()->addDays(2)->setTime(9, 30),
                'fecha_inicio_velatorio' => now()->copy()->addDays(2)->setTime(11, 0),
                'fecha_misa' => now()->copy()->addDays(3)->setTime(11, 30),
                'lugar_misa' => 'Catedral de Temuco',
                'fecha_cortejo' => now()->copy()->addDays(3)->setTime(15, 30),
                'fecha_retiro_carroza' => now()->copy()->addDays(3)->setTime(17, 30),
                'cementerio_destino' => 'Cementerio General de Temuco',
                'metadatos_ruta_json' => [
                    'sector_rural' => false,
                    'observaciones_chofer' => 'Cortejo con honores institucionales',
                ],
                'limite_legal_seremi_at' => now()->copy()->addHours(26),
                'valor_total_servicio' => 1850000,
                'monto_cobertura_convenio' => 950000,
                'saldo_pendiente' => 400000,
                'fecha_vencimiento_pago' => now()->copy()->addDays(10)->toDateString(),
                'estado_expediente' => 'EN_PROCESO',
                'created_at' => now()->copy()->subDay(),
            ],
            // Mora preventiva 10+ días (hace 14 días)
            [
                'folio' => 'EXP-2026-0005',
                'cliente_id' => $cliCarrasco->id,
                'fallecido_id' => $fal5->id,
                'urna_id' => $urnaCaoba->id,
                'vehiculo_id' => $furgon?->id,
                'chofer_id' => $chofer->id,
                'ayudante_id' => null,
                'convenio_id' => $convPart?->id,
                'tipo_servicio' => 'TRASLADO_REGIONAL',
                'lugar_velatorio' => 'Parroquia Catedral de Villarrica',
                'fecha_instalacion' => now()->copy()->subDays(14)->setTime(11, 0),
                'fecha_inicio_velatorio' => now()->copy()->subDays(14)->setTime(12, 0),
                'fecha_misa' => now()->copy()->subDays(13)->setTime(11, 0),
                'lugar_misa' => 'Parroquia Catedral de Villarrica',
                'fecha_cortejo' => now()->copy()->subDays(13)->setTime(15, 0),
                'fecha_retiro_carroza' => now()->copy()->subDays(13)->setTime(17, 30),
                'cementerio_destino' => 'Cementerio Municipal de Villarrica',
                'metadatos_ruta_json' => [
                    'sector_rural' => false,
                    'observaciones_chofer' => 'Traslado Temuco — Villarrica realizado sin novedades',
                ],
                'limite_legal_seremi_at' => now()->copy()->subDays(12),
                'valor_total_servicio' => 1520000,
                'monto_cobertura_convenio' => 0,
                'saldo_pendiente' => 520000,
                'fecha_vencimiento_pago' => now()->copy()->subDays(4)->toDateString(),
                'estado_expediente' => 'CERRADO',
                'created_at' => now()->copy()->subDays(14),
            ],
            // Mora gestión 20+ días (hace 24 días)
            [
                'folio' => 'EXP-2026-0006',
                'cliente_id' => $cliMolina->id,
                'fallecido_id' => $fal6->id,
                'urna_id' => $urnaRoble->id,
                'vehiculo_id' => $carroza2?->id,
                'chofer_id' => $chofer->id,
                'ayudante_id' => null,
                'convenio_id' => $convIps?->id,
                'tipo_servicio' => 'VELATORIO_Y_SEPULTACION',
                'lugar_velatorio' => 'Salón Velatorio Lautaro Centro',
                'fecha_instalacion' => now()->copy()->subDays(24)->setTime(10, 0),
                'fecha_inicio_velatorio' => now()->copy()->subDays(24)->setTime(11, 0),
                'fecha_misa' => now()->copy()->subDays(23)->setTime(11, 0),
                'lugar_misa' => 'Parroquia Sagrado Corazón, Lautaro',
                'fecha_cortejo' => now()->copy()->subDays(23)->setTime(15, 0),
                'fecha_retiro_carroza' => now()->copy()->subDays(23)->setTime(17, 0),
                'cementerio_destino' => 'Cementerio Municipal de Lautaro',
                'metadatos_ruta_json' => [
                    'sector_rural' => false,
                    'observaciones_chofer' => 'Servicio concluido',
                ],
                'limite_legal_seremi_at' => now()->copy()->subDays(22),
                'valor_total_servicio' => 1420000,
                'monto_cobertura_convenio' => 1070000,
                'saldo_pendiente' => 250000,
                'fecha_vencimiento_pago' => now()->copy()->subDays(10)->toDateString(),
                'estado_expediente' => 'CERRADO',
                'created_at' => now()->copy()->subDays(24),
            ],
            // Mora crítica 30+ días (hace 38 días — mes anterior)
            [
                'folio' => 'EXP-2026-0007',
                'cliente_id' => $cliNavarrete->id,
                'fallecido_id' => $fal7->id,
                'urna_id' => $urnaRoble->id,
                'vehiculo_id' => $carroza1?->id,
                'chofer_id' => $chofer->id,
                'ayudante_id' => null,
                'convenio_id' => $convAfp?->id,
                'tipo_servicio' => 'VELATORIO_Y_SEPULTACION',
                'lugar_velatorio' => 'Capilla Salón Calle Blanco #412, Temuco',
                'fecha_instalacion' => now()->copy()->subDays(38)->setTime(10, 0),
                'fecha_inicio_velatorio' => now()->copy()->subDays(38)->setTime(11, 0),
                'fecha_misa' => now()->copy()->subDays(37)->setTime(10, 30),
                'lugar_misa' => 'Parroquia Perpetuo Socorro, Temuco',
                'fecha_cortejo' => now()->copy()->subDays(37)->setTime(15, 0),
                'fecha_retiro_carroza' => now()->copy()->subDays(37)->setTime(17, 0),
                'cementerio_destino' => 'Cementerio Parque Jardín Las Flores',
                'metadatos_ruta_json' => [
                    'sector_rural' => false,
                    'observaciones_chofer' => 'Servicio cerrado',
                ],
                'limite_legal_seremi_at' => now()->copy()->subDays(36),
                'valor_total_servicio' => 1580000,
                'monto_cobertura_convenio' => 577500,
                'saldo_pendiente' => 302500,
                'fecha_vencimiento_pago' => now()->copy()->subDays(23)->toDateString(),
                'estado_expediente' => 'CERRADO',
                'created_at' => now()->copy()->subDays(38),
            ],
            // Servicio histórico de hace 2 meses (familia recurrente Riquelme, pagado 100%)
            [
                'folio' => 'EXP-2026-0008',
                'cliente_id' => ($clienteRiquelme ?? $cliSepulveda)->id,
                'fallecido_id' => $fal8->id,
                'urna_id' => $urnaCaoba->id,
                'vehiculo_id' => $carroza1?->id,
                'chofer_id' => $chofer->id,
                'ayudante_id' => null,
                'convenio_id' => $convIps?->id,
                'tipo_servicio' => 'VELATORIO_Y_SEPULTACION',
                'lugar_velatorio' => 'Capilla Salón Calle Blanco #412, Temuco',
                'fecha_instalacion' => now()->copy()->subMonths(2)->subDays(5)->setTime(10, 0),
                'fecha_inicio_velatorio' => now()->copy()->subMonths(2)->subDays(5)->setTime(11, 0),
                'fecha_misa' => now()->copy()->subMonths(2)->subDays(4)->setTime(11, 0),
                'lugar_misa' => 'Parroquia San Francisco, Temuco',
                'fecha_cortejo' => now()->copy()->subMonths(2)->subDays(4)->setTime(15, 0),
                'fecha_retiro_carroza' => now()->copy()->subMonths(2)->subDays(4)->setTime(17, 0),
                'cementerio_destino' => 'Cementerio General de Temuco',
                'metadatos_ruta_json' => [
                    'sector_rural' => false,
                    'observaciones_chofer' => 'Servicio histórico cerrado y pagado',
                ],
                'limite_legal_seremi_at' => now()->copy()->subMonths(2)->subDays(3),
                'valor_total_servicio' => 1280000,
                'monto_cobertura_convenio' => 1070000,
                'saldo_pendiente' => 0,
                'fecha_vencimiento_pago' => now()->copy()->subMonths(2)->toDateString(),
                'estado_expediente' => 'CERRADO',
                'created_at' => now()->copy()->subMonths(2)->subDays(5),
            ],
        ];

        $expedientesPorFolio = [];
        foreach ($expedientesDefinidos as $def) {
            $createdAt = $def['created_at'];
            unset($def['created_at']);

            $exp = Expediente::where('folio', $def['folio'])->first();
            if (! $exp) {
                $exp = Expediente::create(array_merge($def, [
                    'creado_por_id' => $coord->id,
                ]));
                $exp->timestamps = false;
                $exp->created_at = $createdAt;
                $exp->updated_at = $createdAt;
                $exp->save();
            }
            $expedientesPorFolio[$def['folio']] = $exp;
        }

        // 6. Abonos y comprobantes foliados
        $abonosDefinidos = [
            ['folio_comprobante' => 'COMP-2026-0002', 'exp' => 'EXP-2026-0002', 'monto' => 600000, 'metodo' => 'TRANSFERENCIA', 'fecha' => now()->subHours(5), 'obs' => 'Abono inicial contrato funerario'],
            ['folio_comprobante' => 'COMP-2026-0003', 'exp' => 'EXP-2026-0003', 'monto' => 200000, 'metodo' => 'EFECTIVO', 'fecha' => now()->subHours(2), 'obs' => 'Pago en caja Salón Calle Blanco'],
            ['folio_comprobante' => 'COMP-2026-0004', 'exp' => 'EXP-2026-0004', 'monto' => 500000, 'metodo' => 'TARJETA_DEBITO', 'fecha' => now()->subDay(), 'obs' => 'Pie servicio convenio FF.AA.'],
            ['folio_comprobante' => 'COMP-2026-0005', 'exp' => 'EXP-2026-0005', 'monto' => 1000000, 'metodo' => 'TRANSFERENCIA', 'fecha' => now()->subDays(13), 'obs' => 'Transferencia familia Carrasco'],
            ['folio_comprobante' => 'COMP-2026-0006', 'exp' => 'EXP-2026-0006', 'monto' => 100000, 'metodo' => 'EFECTIVO', 'fecha' => now()->subDays(22), 'obs' => 'Primer abono saldo diferencia'],
            ['folio_comprobante' => 'COMP-2026-0007', 'exp' => 'EXP-2026-0007', 'monto' => 700000, 'metodo' => 'TARJETA_CREDITO', 'fecha' => now()->subDays(36), 'obs' => 'Abono tarjeta de crédito'],
            ['folio_comprobante' => 'COMP-2026-0008', 'exp' => 'EXP-2026-0008', 'monto' => 210000, 'metodo' => 'TRANSFERENCIA', 'fecha' => now()->subMonths(2)->subDays(3), 'obs' => 'Cancelación total diferencia convenio IPS'],
        ];

        foreach ($abonosDefinidos as $ab) {
            if (! AbonoPago::where('folio_comprobante', $ab['folio_comprobante'])->exists() && isset($expedientesPorFolio[$ab['exp']])) {
                AbonoPago::create([
                    'folio_comprobante' => $ab['folio_comprobante'],
                    'expediente_id' => $expedientesPorFolio[$ab['exp']]->id,
                    'monto_abonado' => $ab['monto'],
                    'metodo_pago' => $ab['metodo'],
                    'fecha_pago' => $ab['fecha'],
                    'observacion' => $ab['obs'],
                    'registrado_por_id' => $finanzas->id,
                ]);
            }
        }

        // 7. Documentos digitales (alimenta /documentos y Semáforo Documental)
        $docsDefinidos = [
            ['exp' => 'EXP-2026-0002', 'tipo' => 'CERTIFICADO_DEFUNCION', 'archivo' => 'certificado_defuncion_morales.pdf'],
            ['exp' => 'EXP-2026-0002', 'tipo' => 'PASE_SEPULTACION', 'archivo' => 'pase_sepultacion_morales.pdf'],
            ['exp' => 'EXP-2026-0002', 'tipo' => 'CONTRATO_FIRMADO', 'archivo' => 'contrato_EXP-2026-0002.pdf'],
            ['exp' => 'EXP-2026-0003', 'tipo' => 'CERTIFICADO_DEFUNCION', 'archivo' => 'certificado_defuncion_huenchullan.pdf'],
            ['exp' => 'EXP-2026-0004', 'tipo' => 'CERTIFICADO_DEFUNCION', 'archivo' => 'certificado_defuncion_valenzuela.pdf'],
            ['exp' => 'EXP-2026-0004', 'tipo' => 'CARNET_CONTRATANTE', 'archivo' => 'cedula_valenzuela.jpg'],
            ['exp' => 'EXP-2026-0005', 'tipo' => 'OFICIO_FISCALIA_SML', 'archivo' => 'oficio_sml_carrasco.pdf'],
            ['exp' => 'EXP-2026-0005', 'tipo' => 'RESOLUCION_SEREMI', 'archivo' => 'resolucion_seremi_traslado_villarrica.pdf'],
            ['exp' => 'EXP-2026-0006', 'tipo' => 'PASE_SEPULTACION', 'archivo' => 'pase_sepultacion_lautaro.pdf'],
            ['exp' => 'EXP-2026-0008', 'tipo' => 'CONTRATO_FIRMADO', 'archivo' => 'contrato_EXP-2026-0008.pdf'],
        ];

        foreach ($docsDefinidos as $doc) {
            if (! isset($expedientesPorFolio[$doc['exp']])) {
                continue;
            }
            $expId = $expedientesPorFolio[$doc['exp']]->id;
            DocumentoExpediente::firstOrCreate(
                ['expediente_id' => $expId, 'nombre_archivo' => $doc['archivo']],
                [
                    'tipo_documento' => $doc['tipo'],
                    'ruta_s3' => "s3://cristorey-expedientes/2026/{$doc['exp']}/{$doc['archivo']}",
                    'validado' => true,
                    'subido_por_id' => $coord->id,
                ]
            );
        }

        // 8. Movimientos Kardex de Bodega (solo si aún no existen los movimientos demo)
        $kardexDefinidos = [
            ['urna' => $urnaCaoba, 'tipo' => 'INGRESO_PROVEEDOR', 'cant' => 6, 'origen' => 'Fábrica SAN_JAVIER', 'destino' => 'Bodega Taller', 'obs' => 'Guía despacho #SJ-4821 — Reposición mensual'],
            ['urna' => $urnaRoble, 'tipo' => 'TRASPASO_TALLER_SALON', 'cant' => 2, 'origen' => 'Bodega Taller', 'destino' => 'Salón Calle Blanco', 'obs' => 'Reposición vitrina exhibición Salón'],
            ['urna' => $urnaRoble, 'tipo' => 'REBAJA_VENTA', 'cant' => 1, 'origen' => 'Salón Calle Blanco', 'destino' => 'Expediente EXP-2026-0002', 'obs' => 'Asignada a servicio Elena Morales Vera'],
            ['urna' => $urnaCaoba, 'tipo' => 'REBAJA_VENTA', 'cant' => 1, 'origen' => 'Salón Calle Blanco', 'destino' => 'Expediente EXP-2026-0003', 'obs' => 'Asignada a servicio Segundo Huenchullán'],
            ['urna' => $urnaXl, 'tipo' => 'REBAJA_VENTA', 'cant' => 1, 'origen' => 'Bodega Taller', 'destino' => 'Expediente EXP-2026-0004', 'obs' => 'Asignada a servicio Manuel Valenzuela Ortiz'],
            ['urna' => $urnaNino, 'tipo' => 'INGRESO_PROVEEDOR', 'cant' => 3, 'origen' => 'Fábrica SAN_JAVIER', 'destino' => 'Bodega Taller', 'obs' => 'Stock preventivo Norma Seremi'],
        ];

        foreach ($kardexDefinidos as $mov) {
            MovimientoInventario::firstOrCreate(
                ['urna_id' => $mov['urna']->id, 'observacion' => $mov['obs']],
                [
                    'tipo_movimiento' => $mov['tipo'],
                    'cantidad' => $mov['cant'],
                    'origen' => $mov['origen'],
                    'destino' => $mov['destino'],
                    'registrado_por_id' => $bodega->id,
                ]
            );
        }

        // 9. Condolencias (aprobadas + 1 pendiente para moderación)
        $condolenciasDefinidas = [
            ['exp' => 'EXP-2026-0002', 'remitente' => 'Comunidad Escuela N° 1 de Temuco', 'relacion' => 'Ex colegas', 'mensaje' => 'Recordaremos siempre la vocación y cariño de la profesora Elena. Un abrazo fraterno a toda su familia.', 'aprobado' => true],
            ['exp' => 'EXP-2026-0002', 'remitente' => 'Familia Muñoz Lagos', 'relacion' => 'Vecinos', 'mensaje' => 'Acompañamos en el dolor a Carlos y hermanos en este difícil momento. Que descanse en paz.', 'aprobado' => true],
            ['exp' => 'EXP-2026-0003', 'remitente' => 'Comunidad Indígena Maquehue', 'relacion' => 'Comunidad', 'mensaje' => 'Peukayal don Segundo, gracias por su sabiduría y apoyo constante a nuestras familias.', 'aprobado' => true],
            ['exp' => 'EXP-2026-0004', 'remitente' => 'Círculo de Suboficiales en Retiro Temuco', 'relacion' => 'Camaradas', 'mensaje' => 'Honramos la trayectoria y entrega de nuestro camarada Manuel Valenzuela. Fuerza a su familia.', 'aprobado' => true],
            ['exp' => 'EXP-2026-0004', 'remitente' => 'Roberto Herrera y señora', 'relacion' => 'Amigos', 'mensaje' => 'Sentido pésame para toda la familia Valenzuela Lagos, mucha fortaleza.', 'aprobado' => false],
            ['exp' => 'EXP-2026-0005', 'remitente' => 'Taller Mecánico Sur Villarrica', 'relacion' => 'Compañeros de trabajo', 'mensaje' => 'Te extrañaremos maestro Humberto, siempre dispuesto a ayudar. Descansa en paz.', 'aprobado' => true],
        ];

        foreach ($condolenciasDefinidas as $cond) {
            if (! isset($expedientesPorFolio[$cond['exp']])) {
                continue;
            }
            Condolencia::firstOrCreate(
                [
                    'expediente_id' => $expedientesPorFolio[$cond['exp']]->id,
                    'nombre_remitente' => $cond['remitente'],
                ],
                [
                    'relacion' => $cond['relacion'],
                    'mensaje' => $cond['mensaje'],
                    'aprobado' => $cond['aprobado'],
                ]
            );
        }
    }
}
