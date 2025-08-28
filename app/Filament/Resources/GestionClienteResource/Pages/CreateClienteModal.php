<?php

namespace App\Filament\Resources\GestionClienteResource\Pages;

use Exception;
use App\Filament\Resources\GestionClienteResource;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Form;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Log;
use App\Models\ZDepartamentos;
use App\Models\ZMunicipios;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Filament\Forms\Get;
use Filament\Forms\Set;
use App\Services\TercerosApiService;
use Illuminate\Support\Carbon;
use App\Models\TipoDocumento;

class CreateClienteModal extends Page
{
    protected static string $resource = GestionClienteResource::class;
    protected static string $view = 'filament.resources.gestion-cliente-resource.pages.create-cliente-modal';

    public $cedula;
    public $tipoDocumento;
    public $nit;
    public $codigoInterno;
    public $nombre1;
    public $nombre2;
    public $apellido1;
    public $apellido2;
    public $ciudadExpedicionCedula;
    public $direccion;
    public $codigoCiudad;
    public $barrio;
    public $celular;
    public $telefono1;
    public $email;
    public $clasificacion;
    public $tipoNit;
    public $clase;
    public $nombreComercial;
    public $regimen;
    public $agenteRetenedor;
    public $autoretenedor;
    public $naturalezaJuridica;
    public $residencia_id_departamento; // Nueva propiedad para el departamento de residencia
    public $fecha_nac; // Propiedad para la fecha de nacimiento
    public $fecha_expedicion; // Propiedad para la fecha de expedición
    public $ID_Identificacion_Cliente; // Propiedad para el tipo de identificación
    public $tipoBusqueda;

    // Añadimos una propiedad para controlar el estado de creación
    public bool $isCreating = false;

    public function mount(): void
    {
        // Obtener los datos de la URL
        $tipoDocumentoUrl = request()->query('tipoDocumento');
        $cedulaUrl = request()->query('cedula');


         // recoge el tipo de búsqueda
        $this->tipoBusqueda   = request()->query('tipoBusqueda') ?? 'plataforma';
        $this->tipoDocumento  = $tipoDocumentoUrl;
        $this->cedula         = $cedulaUrl;

        // Preparar los datos iniciales del formulario, incluyendo los valores por defecto
        $initialData = [
            'ID_Identificacion_Cliente' => $tipoDocumentoUrl,
            'nit' => $cedulaUrl,
            'codigoInterno' => $cedulaUrl,
            'clasificacion' => '02', // Valor predeterminado para Cliente
            'clase' => 'C', // Valor predeterminado para Cliente
            'regimen' => '01', // Valor predeterminado Común (si aplica, según revisión anterior)
            'naturalezaJuridica' => 'N', // Valor predeterminado Persona Natural (si aplica)
            'agenteRetenedor' => false, // Valor predeterminado
            'autoretenedor' => false, // Valor predeterminado
            'permitirTerceroDuplicado' => false, // Valor predeterminado
            'idRegion' => 1, // Valor fijo
            'controlCupoCredito' => 0, // Valor fijo
            'diasEntrega' => 0, // Valor fijo
            'facturarAlcantarillado' => 'S', // Valor fijo
            'fecha_expedicion' => null, // Valor inicial para la fecha de expedición
            'fecha_nac' => null, // Valor inicial para la fecha de nacimiento
        ];

        // Llenar el formulario con los datos iniciales
        $this->form->fill($initialData);

        // Si se cargó un tipo de documento desde la URL, intentar simular la actualización para activar afterStateUpdated
        // Esto podría requerir un manejo más avanzado en Livewire/Filament dependiendo de la versión
        if ($tipoDocumentoUrl !== null) {
            // Aunque fill() puede no activar afterStateUpdated, aseguramos que tipoNit tenga un valor inicial
             if ($tipoDocumentoUrl === '13') {
                 $this->tipoNit = '01'; // Persona Natural
             } elseif ($tipoDocumentoUrl === '31') {
                 $this->tipoNit = '02'; // Persona Jurídica
             }
             // Nota: Es posible que necesites emitir un evento o usar un enfoque diferente
             // si la simple asignación de la propiedad no actualiza reactivamente el campo.
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Datos Básicos')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('ID_Identificacion_Cliente')
                                ->label('Tipo de Identificación')
                                ->disabled()    
                                ->dehydrated() 
                                ->required()

                                ->options(\App\Models\TipoDocumento::pluck('desc_identificacion', 'ID_Identificacion_Tributaria'))
                                ->live()
                                ->dehydrateStateUsing(fn ($state) => (int) $state)
                                ->afterStateUpdated(function (
                                    $state, Set $set
                                ) {
                                    if ($state === '13') {
                                        $set('tipoNit', '01'); // Persona Natural
                                    } elseif ($state === '31') {
                                        $set('tipoNit', '02'); // Persona Jurídica
                                    }
                                }),
                            TextInput::make('nit')
                                ->label('Número de Identificación')
                                ->required()
                                ->readonly()
                                ->numeric(),
                            TextInput::make('codigoInterno')
                                ->label('Código Interno')
                                ->required()
                                ->hidden(),
                        ]),
                    ],),

                Section::make('Información Personal')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('nombre1')
                                ->label('Primer Nombre')
                                ->required()
                                ->maxLength(50)
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => $set('nombreComercial', strtoupper(implode(' ', array_filter([$get('nombre1'), $get('nombre2'), $get('apellido1'), $get('apellido2')])))))
                                ->extraInputAttributes(['oninput' => 'this.value = this.value.toUpperCase()']),
                            TextInput::make('nombre2')
                                ->label('Segundo Nombre')
                                ->maxLength(50)
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => $set('nombreComercial', strtoupper(implode(' ', array_filter([$get('nombre1'), $get('nombre2'), $get('apellido1'), $get('apellido2')])))))
                                ->extraInputAttributes(['oninput' => 'this.value = this.value.toUpperCase()']),
                            TextInput::make('apellido1')
                                ->label('Primer Apellido')
                                ->required()
                                ->maxLength(50)
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => $set('nombreComercial', strtoupper(implode(' ', array_filter([$get('nombre1'), $get('nombre2'), $get('apellido1'), $get('apellido2')])))))
                                ->extraInputAttributes(['oninput' => 'this.value = this.value.toUpperCase()']),
                            TextInput::make('apellido2')
                                ->label('Segundo Apellido')
                                ->maxLength(50)
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => $set('nombreComercial', strtoupper(implode(' ', array_filter([$get('nombre1'), $get('nombre2'), $get('apellido1'), $get('apellido2')])))))
                                ->extraInputAttributes(['oninput' => 'this.value = this.value.toUpperCase()']),
                            DatePicker::make('fecha_nac')
                                ->label('Fecha de Nacimiento')
                                ->format('Y-m-d') // Formato para guardar la fecha
                                ->displayFormat('d/m/Y') // Formato para mostrar la fecha
                                ->required(),
                        ]),
                    ],),

                Section::make('Información de Ubicación')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('direccion')
                                ->label('Dirección')
                                ->required()
                                ->minLength(5)
                                ->maxLength(100)
                                ->extraInputAttributes(['oninput' => 'this.value = this.value.toUpperCase()']),
                            DatePicker::make('fecha_expedicion')
                                ->label('Fecha de Expedición')
                                ->format('Y-m-d') // Formato para guardar la fecha
                                ->displayFormat('d/m/Y') // Formato para mostrar la fecha
                                ->required(),
                            Select::make('residencia_id_departamento')
                                ->label('Departamento de Residencia')
                                ->required()
                                ->options(ZDepartamentos::all()->pluck('name_departamento', 'id')) // Asegúrate de que 'id' sea el campo correcto en la tabla ZDepartamentos
                                ->searchable()
                                ->preload()
                                ->reactive()
                                ->afterStateUpdated(function (Set $set, $state) {
                                    // Limpiar el campo de municipios cuando se cambie el departamento
                                    Log::info('Departamento seleccionado:', ['departamento_id' => $state]);
                                    $set('codigoCiudad', null);
                                }),
                            Select::make('codigoCiudad')
                                ->label('Municipio de Residencia')
                                ->required()
                                ->options(function (Get $get) {
                                    $departamentoId = $get('residencia_id_departamento');
                                    Log::info('Departamento seleccionado para municipios:', ['departamento_id' => $departamentoId]);
                                    if ($departamentoId) {
                                        $municipios = ZMunicipios::where('departamento_id', $departamentoId)->pluck('name_municipio', 'id');
                                        Log::info('Municipios cargados:', ['municipios' => $municipios]);
                                        return $municipios;
                                    }
                                    return [];
                                })
                                ->searchable()
                                ->preload(),
                            TextInput::make('barrio')
                                ->label('Barrio')
                                ->maxLength(50)
                                ->extraInputAttributes(['oninput' => 'this.value = this.value.toUpperCase()']),
                        ]),
                    ]),

                Section::make('Información de Contacto')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('celular')
                                ->label('Celular')
                                ->required()
                                ->tel()
                                ->maxLength(10),
                            TextInput::make('telefono1')
                                ->label('Teléfono Fijo')
                               //->required()
                                ->tel()
                                ->maxLength(10),
                            TextInput::make('email')
                                ->label('Correo Electrónico')
                                ->email()
                                ->maxLength(100)
                                ->required(),
                        ]),
                    ]),

                Section::make('Información Adicional')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('clasificacion')
                                ->label('Clasificación')
                                ->required()
                                ->options([
                                    '02' => 'Cliente',
                                ])
                                ->default('02'),
                            Select::make('tipoNit')
                                ->label('Tipo NIT')
                                ->required()
                                ->options([
                                    '01' => 'Persona Natural',
                                    '02' => 'Persona Jurídica',
                                ]),
                            Select::make('clase')
                                ->label('Clase')
                                ->required()
                                ->options([
                                    'C' => 'Cliente',
                                    'P' => 'Proveedor',
                                    'CP' => 'Cliente y Proveedor',
                                ])
                                ->default('C'),
                            TextInput::make('nombreComercial')
                                ->label('Nombre Comercial')
                                ->hidden()
                                ->maxLength(100),
                        ]),
                    ])->hidden(),

                Section::make('Configuración Tributaria')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('regimen')
                                ->label('Régimen')
                                ->required()
                                ->options([
                                    '01' => 'Común',
                                    '02' => 'Simplificado',
                                    '03' => 'Gran Contribuyente',
                                ])
                                ->default('01'),
                            Checkbox::make('agenteRetenedor')
                                ->label('Agente Retenedor')
                                ->default(false),
                            Checkbox::make('autoretenedor')
                                ->label('Autorretenedor')
                                ->default(false),
                            Select::make('naturalezaJuridica')
                                ->label('Naturaleza Jurídica')
                                ->required()
                                ->options([
                                    'N' => 'Persona Natural',
                                    'J' => 'Persona Jurídica',
                                ])
                                ->default('N'),
                        ]),
                    ])->hidden(),
            ]);
    }

    public function create()
    {
        // Si ya estamos creando, salimos del método para evitar duplicados
        if ($this->isCreating) {
            return;
        }

        // Establecer el estado de creación a true al iniciar el proceso
        $this->isCreating = true;

        $data = $this->form->getState();
        
        // Loggear los datos del formulario para verificación
        Log::info('Datos del formulario en CreateClienteModal:', $data);
        Log::info('Estado del formulario en CreateClienteModal:', $this->form->getState());

        // Buscar el municipio de residencia para obtener el código DANE si es necesario
        $municipioResidencia = null;
        if (!empty($data['codigoCiudad'])) {
            $municipioResidencia = ZMunicipios::find($data['codigoCiudad']);
        }

        // Buscar el municipio de expedición para obtener el código DANE si es necesario
        $municipioExpedicion = null;
        if (!empty($data['ciudadExpedicionCedula'])) {
             $municipioExpedicion = ZMunicipios::find($data['ciudadExpedicionCedula']);
        }

        // Log para verificar el valor de ID_Identificacion_Cliente antes de enviar a la API
        Log::debug('CreateClienteModal - Valor de ID_Identificacion_Cliente antes de enviar a la API:', ['ID_Identificacion_Cliente' => $data['ID_Identificacion_Cliente'] ?? 'null']);

        // Mapear los datos del formulario a la estructura esperada por la API de Yeminus (nitModel)
        $datosApi = [
            "tipoIdentificacionTributaria" => (string)($data['ID_Identificacion_Cliente'] ?? ''),
            "nit" => (string)($data['nit'] ?? ''),
            "codigoInterno" => (string)($data['nit'] ?? ''), // Usar nit como codigoInterno para nuevos
            "nombre1" => $data['nombre1'] ?? '',
            "nombre2" => $data['nombre2'] ?? '',
            "apellido1" => $data['apellido1'] ?? '',
            "apellido2" => $data['apellido2'] ?? '',
            "ciudadExpecidionCedula" => $municipioExpedicion ? $municipioExpedicion->code_municipio : '', // Mapea el código DANE
            "descripcion" => strtoupper(implode(' ', array_filter([$data['nombre1'] ?? '', $data['nombre2'] ?? '', $data['apellido1'] ?? '', $data['apellido2'] ?? '']))), // Combinar nombres y apellidos para descripción
            "nombreComercial" => strtoupper(implode(' ', array_filter([$data['nombre1'] ?? '', $data['nombre2'] ?? '', $data['apellido1'] ?? '', $data['apellido2'] ?? '']))), // Generado como en el formulario
            "clasificacion" => $data['clasificacion'] ?? '', // Según formulario
            "tipoNit" => $data['tipoNit'] ?? '', // Según formulario
            "clase" => $data['clase'] ?? 'C', // Según formulario, default C
            "observacionGeneral" => '', // Puedes obtenerlo de otro campo si lo agregas al formulario
            "direccion" => $data['direccion'] ?? '', // Según formulario
            "codigoCiudad" => $municipioResidencia ? $municipioResidencia->id : '',
            "barrio" => $data['barrio'] ?? '',
            "celular" => $data['celular'] ?? '',
            "telefono1" => $data['telefono1'] ?? '', // Teléfono fijo
            "email" => $data['email'] ?? '', // Email principal
            // Mapear fecha de nacimiento al formato YYYY-MM-DDTHH:i:s
            "fechaNacimiento" => isset($data['fecha_nac']) ? \Illuminate\Support\Carbon::parse($data['fecha_nac'])->format('Y-m-d\TH:i:s') : null,
            "sexo" => '', // El formulario no tiene este campo, puedes añadir un valor por defecto o agregarlo
            "idRegion" => 1, // Fijo según Postman/código anterior
            "controlCupoCredito" => 0, // Fijo según Postman/código anterior
            "regimen" => $data['regimen'] ?? '', // Según formulario
            "emailFacturacionElectronica" => $data['email'] ?? '', // Usar el mismo email principal por ahora
            "agenteRetenedor" => ($data['agenteRetenedor'] ?? false) ? 'S' : 'N', // Mapeo de boolean a S/N
            "autoretenedor" => ($data['autoretenedor'] ?? false) ? 'S' : 'N', // Mapeo de boolean a S/N
            "naturalezaJuridica" => $data['naturalezaJuridica'] ?? 'N', // Según formulario, default N
            "permitirTerceroDuplicado" => false, // Fijo según Postman
            // Mapear fecha de expedición al formato YYYY-MM-DDTHH:i:s
            "fechaExpedicionCedula" => isset($data['fecha_expedicion']) ? \Illuminate\Support\Carbon::parse($data['fecha_expedicion'])->format('Y-m-d\TH:i:s') : null,
            "fechaFinalMetrica" => now()->timezone('UTC')->format('Y-m-d\TH:i:s.v\Z'),
            "usuarioResponsable" => 'YEMINUS', // Fijo según código anterior
            "diasEntrega" => 0, // Fijo según Postman/código anterior
            "facturarAlcantarillado" => 'S', // Fijo según Postman/código anterior
            // Campos adicionales de la API que no están en el formulario actual y se envían como null o vacío:
            "codigoGS1" => null,
            "digitoChequeo" => null,
            "barrio" => $data['barrio'] ?? '', // Ya mapeado arriba, asegurar que esté aquí si es necesario doblemente
            "telefono2" => '', // No en formulario
            "autoretenedor" => ($data['autoretenedor'] ?? false) ? 'S' : 'N', // Ya mapeado arriba
            "tipoNit" => $data['tipoNit'] ?? '', // Ya mapeado arriba
            "descripcionTipoNit" => '', // No se obtiene del formulario
            "clasificacion" => $data['clasificacion'] ?? '', // Ya mapeado arriba
            "formaPago" => null, // No en formulario
            "descripcionSector" => null, // No se obtiene del formulario
            "descripcionClasifTercero" => '', // No se obtiene del formulario
            "descripcionUnidadesNegocio" => null, // No se obtiene del formulario
            "descripcionFormaPago" => null, // No se obtiene del formulario
            "descripcionVendedor" => null, // No se obtiene del formulario
            "descripcionZona" => '', // Podría obtenerse del municipio/departamento de residencia, pero la API espera string
            "afiliacion" => null, // No en formulario
            "fechaAfiliacion" => null, // No en formulario
            "matricula" => null, // No en formulario
            "fechaMatricula" => null, // No en formulario
            "fechaModificacion" => null, // API debería manejar esto
            "usuarioModificacion" => null, // API debería manejar esto
            "usuarioCreacion" => 'YEMINUS', // Fijo según código anterior
            "fechaUltimaCompra" => null, // No en formulario
            "hobby" => null, // No en formulario
            "patron" => null, // No en formulario
            "fechaReactivar" => null, // No en formulario
            "fechaInactivo" => null, // No en formulario
            "observacionesInactivo" => null, // No en formulario
            "fechaCualificacion" => null, // No en formulario
            "informacionCertificadoCalidad" => null, // No en formulario
            "estado" => 'A', // Asumiendo que siempre se crea activo
            "paginaWeb" => null, // No en formulario
            "cupoCredito" => null, // No en formulario
            "mensajeAlerta" => null, // No en formulario
            "ocupacion" => null, // No en formulario
            "descripcionCampana" => null, // No se obtiene del formulario
            "regimen" => $data['regimen'] ?? '', // Ya mapeado arriba
            "descripcionActividadEconomica" => null, // No se obtiene del formulario
            "centroDeCosto" => null, // No en formulario
            "naturalezaJuridica" => $data['naturalezaJuridica'] ?? 'N', // Ya mapeado arriba
            "usuarioResponsable" => 'YEMINUS', // Ya mapeado arriba
            "agenteRetenedor" => ($data['agenteRetenedor'] ?? false) ? 'S' : 'N', // Ya mapeado arriba

        ];

        Log::info('Valor de codigoCiudad antes de enviar a la API:', [
            'codigoCiudad' => $data['codigoCiudad'],
            'municipioResidencia' => $municipioResidencia
        ]);

        try {
            // Obtener la instancia del servicio directamente del contenedor
            $tercerosApiService = app(TercerosApiService::class);

            // Llamar al método crearTercero del servicio usando la instancia obtenida
            $respuestaApi = $tercerosApiService->crearTercero($datosApi);

            // Manejar la respuesta de la API
           if (isset($respuestaApi['infoOperacion']['esExitosa']) && $respuestaApi['infoOperacion']['esExitosa'] === true) {
                    Notification::make()
                        ->title('Cliente creado exitosamente en Yeminus')
                        ->success()
                        ->send();
                        

                    // 👇 Redirección inteligente según lo elegido en el modal
                    $tipoDoc = $this->tipoDocumento ?: ($data['ID_Identificacion_Cliente'] ?? '13');
                    $doc     = $data['nit'] ?? $this->cedula;

                    ////////////////////////////////////////

                    // ── 1) Reconsultar tercero y preparar sesión como cuando ya existía ──
                    /** @var \App\Repositories\Interfaces\TercerosRepositoryInterface $apiRepository */
                    $apiRepository = app(\App\Repositories\Interfaces\TercerosRepositoryInterface::class);

                    // $tipoDoc llega como "13", "31", etc. Conviértelo a letra si tu UI la requiere:
                    $tipoDocNumero = (string) ($this->tipoDocumento ?: ($data['ID_Identificacion_Cliente'] ?? '13'));
                    $tipoDocLetra  = match ($tipoDocNumero) {
                        '12' => 'TI',
                        '22' => 'CE',
                        '41' => 'PA',
                        '11' => 'RC',
                        '31' => 'NIT',
                        default => 'CC', // 13
                    };

                    $doc = (string) ($data['nit'] ?? $this->cedula);

                    // Pequeño retry por eventualidad (hasta 3 intentos)
                    $tercero = null;
                    for ($i = 0; $i < 3; $i++) {
                        try {
                            $tercero = $apiRepository->buscarPorCedula($doc, $tipoDocNumero);
                            if ($tercero) break;
                            usleep(200000); // 200ms
                        } catch (\Throwable $e) {
                            \Log::warning('Reintento buscarPorCedula tras crear tercero', [
                                'intento' => $i + 1,
                                'doc' => $doc,
                                'tipoDoc' => $tipoDocNumero,
                                'error' => $e->getMessage(),
                            ]);
                            usleep(200000);
                        }
                    }

                    // Setear las MISMAS claves de sesión que usas en ListGestionClientes
                    if (in_array($this->tipoBusqueda, ['convenios', 'agentes'], true)) {
                        session(['convenio_buscado_data' => $tercero]);
                        session(['convenio_buscado_tipo_documento' => $tipoDocLetra]);
                    } else {
                        session(['cliente_buscado_data' => $tercero]);
                        session(['cliente_buscado_tipo_documento' => $tipoDocLetra]);
                    }


                    ///////////////////////////////




                    switch ($this->tipoBusqueda) {
                        case 'agentes':
                            return $this->redirect(
                                GestionClienteResource::getUrl('gestion-agentes', [
                                    'cedula'        => $doc,
                                    'tipoDocumento' => $tipoDoc,
                                ])
                            );

                        case 'convenios':
                            return $this->redirect(
                                GestionClienteResource::getUrl('gestion-convenios', [
                                    'cedula'        => $doc,
                                    'tipoDocumento' => $tipoDoc,
                                ])
                            );

                        case 'plataforma':
                        default:
                            // Vuelve al flujo de creación que usas para plataforma
                            return $this->redirect(
                                GestionClienteResource::getUrl('create')
                            );
                    }
                } else {
                // Construir mensaje de error detallado
                $errorMessage = $respuestaApi['mensaje'] ?? 'Error desconocido al crear cliente en Yeminus';
                if (isset($respuestaApi['infoOperacion']['listaErrores']) && is_array($respuestaApi['infoOperacion']['listaErrores'])) {
                    $errorMessage .= '. Errores: ' . implode('; ', $respuestaApi['infoOperacion']['listaErrores']);
                }
                 if (isset($respuestaApi['datos']['mensaje'])) {
                     $errorMessage .= '. Mensaje datos: ' . $respuestaApi['datos']['mensaje'];
                 }

                Log::error('Error al crear cliente en Yeminus:', ['respuesta' => $respuestaApi, 'datos_enviados' => $datosApi]);

                Notification::make()
                    ->title('Error al crear cliente')
                    ->body($errorMessage)
                    ->danger()
                    ->send();
            }

        } catch (Exception $e) {
            Log::error('Excepción al llamar al servicio TercerosApiService:', ['exception' => $e]);
            Notification::make()
                ->title('Error en el sistema')
                ->body('Ocurrió un error inesperado al intentar crear el cliente.')
                ->danger()
                ->send();
        } finally {
            // Restablecer el estado de creación a false al finalizar, independientemente del resultado
            $this->isCreating = false;
        }
    }
    
    public function render(): \Illuminate\Contracts\View\View
    {
        return parent::render();
    }

    

    


    protected function mutateFormDataBeforeCreate(array $data): array
{
    // Forzar propietario del registro al usuario autenticado (evita spoofing)
    $data['user_id'] = auth()->id();

    // Si traen user_id desde el form, lo ignoramos igualmente
    // (ya lo acabamos de sobreescribir)

    // Mantén tu lógica con detalles si la necesitas (sin hardcodear ID_tipo_credito)
    if (isset($data['detallesCliente']) && is_array($data['detallesCliente'])) {
        foreach ($data['detallesCliente'] as $key => $detalle) {
            // conservar tal cual; sin mutaciones forzadas
        }
    }

    \Illuminate\Support\Facades\Log::info('CreateClienteModal → propietario asignado', [
        'user_id' => $data['user_id'] ?? 'N/A',
        'ID_tipo_credito' => $data['ID_tipo_credito'] ?? 'N/A',
    ]);

    return $data;
}

}
