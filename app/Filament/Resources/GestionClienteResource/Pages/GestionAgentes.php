<?php

namespace App\Filament\Resources\GestionClienteResource\Pages;

use App\Filament\Resources\GestionClienteResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Forms\Form;
use Filament\Forms;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use App\Models\ZDepartamentos;
use App\Models\ZMunicipios;
use App\Models\ZMarca;
use App\Models\ZModelo;
use App\Models\ZGarantia;
use App\Models\ZPago;
use App\Models\ZPlataformaCredito;
use App\Models\ZComision;
use App\Models\InfTrab;
use App\Models\ZPdvAgenteDistritec;
use Filament\Notifications\Notification;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Exception;
use Illuminate\Support\Facades\Log;
use App\Models\TipoDocumento;
use Illuminate\Support\Facades\Redirect;
use \Livewire\Livewire;
use Illuminate\Support\Carbon;
use App\Services\TercerosApiService;
use Filament\Forms\Components\HasOne;

class GestionAgentes extends CreateRecord
{
    protected static string $resource = GestionClienteResource::class;

    // Anular el método authorizeAccess para permitir el acceso directo a esta página
    protected function authorizeAccess(): void
    {
        // Aquí puedes poner tu lógica de permisos específica para esta página si la necesitas.
        // Por ahora, simplemente no lanzamos una excepción para permitir el acceso.
        // Si usas Spatie, podrías comprobar un permiso específico aquí:
        // if (! auth()->user()->can('acceder gestion agentes')) {
        //     abort(403);
        // }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                 Hidden::make('user_id')
                ->dehydrated(true)
                ->default(fn () => auth()->id()),
                Wizard::make([
                    Step::make('Datos del Cliente')
                        ->schema([
                            Select::make('ID_Identificacion_Cliente')
                                ->label('Tipo de Documento')
                                ->required()
                                ->options(\App\Models\TipoDocumento::pluck('desc_identificacion', 'ID_Identificacion_Tributaria'))
                                ->searchable()
                                ->preload()
                                ->dehydrateStateUsing(fn ($state) => (int) $state),
                            TextInput::make('cedula')
                                ->extraAttributes(['class' => 'text-lg font-bold'])
                                ->label('Cédula')
                                ->required()
                                ->numeric()
                                ->minLength(5)
                                ->maxLength(15)
                                ->validationMessages([
                                    'max_length' => 'Máximo 15 dígitos permitidos.',
                                    'min_length' => 'Mínimo 5 dígitos permitidos.',
                                ])
                                ->live()
                                ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                                    \Log::info('AFTER STATE UPDATED cedula', ['state' => $state]);
                                    if ($state) {
                                        $notification = Notification::make()
                                            ->title('Cargando datos...')
                                            ->persistent();
                                        $notification->send();
                                        try {
                                            $apiService = app(\App\Services\TercerosApiService::class);
                                            $codigoTipoDoc = \App\Filament\Resources\GestionClienteResource::mapTipoDocumentoToCodigo($get('ID_Identificacion_Cliente') ?? 'CC');
                                            \Log::info('Consultando API', ['cedula' => $state, 'codigoTipoDoc' => $codigoTipoDoc]);
                                            $tercero = $apiService->buscarPorCedula($state, $codigoTipoDoc);
                                            \Log::info('Respuesta de la API', ['tercero' => $tercero]);
                                            if ($tercero) {
                                                // Llenar datos personales
                                                \Log::info('Mapeando datos personales', [
                                                    'nombre1' => $tercero['nombre1'] ?? null,
                                                    'nombre2' => $tercero['nombre2'] ?? null,
                                                    'apellido1' => $tercero['apellido1'] ?? null,
                                                    'apellido2' => $tercero['apellido2'] ?? null,
                                                ]);
                                                $set('clientesNombreCompleto.Primer_nombre_cliente', isset($tercero['nombre1']) ? (string) $tercero['nombre1'] : '');
                                                $set('clientesNombreCompleto.Segundo_nombre_cliente', isset($tercero['nombre2']) ? (string) $tercero['nombre2'] : '');
                                                $set('clientesNombreCompleto.Primer_apellido_cliente', isset($tercero['apellido1']) ? (string) $tercero['apellido1'] : '');
                                                $set('clientesNombreCompleto.Segundo_apellido_cliente', isset($tercero['apellido2']) ? (string) $tercero['apellido2'] : '');
                                                // Llenar datos de contacto
                                                \Log::info('Mapeando datos de contacto', [
                                                    'correo' => $tercero['email'] ?? null,
                                                    'celular' => $tercero['celular'] ?? null,
                                                    'telefono1' => $tercero['telefono1'] ?? null,
                                                    'direccion' => $tercero['direccion'] ?? null,
                                                ]);
                                                $set('clientesContacto.correo', $tercero['email'] ?? '');
                                                $set('clientesContacto.tel', $tercero['celular'] ?? '');
                                                $set('clientesContacto.tel_alternativo', $tercero['telefono1'] ?? '');
                                                $set('clientesContacto.direccion', $tercero['direccion'] ?? '');
                                                // Departamento y municipio residencia
                                                $idDepartamentoResidencia = null;
                                                $nombreDepartamentoApi = $tercero['descripcionZona'] ?? null;
                                                if ($nombreDepartamentoApi) {
                                                    $departamento = \App\Models\ZDepartamentos::where('name_departamento', $nombreDepartamentoApi)->first();
                                                    if ($departamento) {
                                                        $idDepartamentoResidencia = $departamento->id;
                                                    }
                                                }
                                                \Log::info('Departamento residencia', ['nombre' => $nombreDepartamentoApi, 'id' => $idDepartamentoResidencia]);
                                                $set('clientesContacto.residencia_id_departamento', $idDepartamentoResidencia);
                                                $set('clientesContacto.residencia_id_municipio', $tercero['codigoCiudad'] ?? null);
                                                // Fecha de expedición
                                                $fechaExpedicionFormatted = null;
                                                $fechaExpedicionApi = $tercero['fechaExpedicionCedula'] ?? null;
                                                if ($fechaExpedicionApi) {
                                                    try {
                                                        $fecha = new \DateTime($fechaExpedicionApi);
                                                        $fechaExpedicionFormatted = $fecha->format('Y-m-d');
                                                    } catch (\Exception $e) {
                                                        \Log::error('Error parseando fecha de expedición', ['fecha_api' => $fechaExpedicionApi, 'error' => $e->getMessage()]);
                                                    }
                                                }
                                                \Log::info('Fecha expedición', ['api' => $fechaExpedicionApi, 'formateada' => $fechaExpedicionFormatted]);
                                                $set('clientesContacto.fecha_expedicion', $fechaExpedicionFormatted);
                                                // Empresa y teléfono empresa
                                                $set('clientesContacto.empresa_labor', $tercero['nombreComercial'] ?? '');
                                                $set('clientesContacto.tel_empresa', $tercero['telefono_empresa'] ?? '');
                                                // Es independiente (si tienes lógica para esto)
                                                $set('clientesContacto.es_independiente', false);
                                                \Log::info('Formulario después de set', [
                                                    'clientesNombreCompleto' => $get('clientesNombreCompleto'),
                                                    'clientesContacto' => $get('clientesContacto'),
                                                ]);
                                                Notification::make()
                                                    ->title('Cliente encontrado, datos cargados')
                                                    ->success()
                                                    ->send();
                                            } else {
                                                Notification::make()
                                                    ->title('No se encontraron datos para esta cédula')
                                                    ->warning()
                                                    ->seconds(3)
                                                    ->send();
                                            }
                                        } catch (Exception $e) {
                                            Notification::make()
                                                ->title('Error al consultar los datos')
                                                ->body($e->getMessage())
                                                ->danger()
                                                ->seconds(5)
                                                ->send();
                                            \Log::error('Error al consultar los datos del cliente', [
                                                'exception' => $e,
                                                'message' => $e->getMessage()
                                            ]);
                                        }
                                    }
                                }),
                            
                            Grid::make(2)->schema([
                                Select::make('id_departamento')
                                    ->label('Departamento Expedicion Documento')
                                    ->required()
                                    ->options(\App\Models\ZDepartamentos::all()->pluck('name_departamento', 'id'))
                                    ->searchable()
                                    ->preload()
                                    ->reactive()
                                    ->afterStateUpdated(function (Set $set, $state) {
                                        $set('id_municipio', null);
                                    }),
                                Select::make('id_municipio')
                                    ->label('Municipio Expedicion Documento')
                                    ->required()
                                    ->options(function (Get $get) {
                                        $departamentoId = $get('id_departamento');
                                        if ($departamentoId) {
                                            return \App\Models\ZMunicipios::where('departamento_id', $departamentoId)->pluck('name_municipio', 'id');
                                        }
                                        return [];
                                    })
                                    ->searchable()
                                    ->preload(),
                            ]),
                        
                            DatePicker::make('fecha_nac')->label('Fecha de Nacimiento')->format('Y-m-d')->displayFormat('d/m/Y')->required(),
                        
                            Section::make('Nombre Completo')
                                ->relationship('clientesNombreCompleto')
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('Primer_nombre_cliente')->label('Primer Nombre')->required()->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Segundo_nombre_cliente')->label('Segundo Nombre')->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                    ]),
                                    Grid::make(2)->schema([
                                        TextInput::make('Primer_apellido_cliente')->label('Primer Apellido')->required()->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Segundo_apellido_cliente')->label('Segundo Apellido')->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                    ]),
                                ]),

                            Section::make('Datos Personales')
                                ->relationship('clientesContacto')
                                ->schema([
                                    Grid::make(2)->schema([
                                        DatePicker::make('fecha_expedicion')
                                            ->label('Fecha de expedición')
                                            ->hint('En que fecha saco la cedula?')
                                            ->hintColor('info')
                                            ->hintIcon('phosphor-push-pin-bold')
                                            ->format('Y-m-d')
                                            ->displayFormat('d/m/Y')
                                            ->nullable()
                                            ->rules(['before_or_equal:today']),
                                        TextInput::make('correo')
                                            ->label('Correo')
                                            ->required()
                                            ->email()
                                            ->maxLength(100)
                                            ->hint('Utilice un correo verdadero')
                                            ->regex('/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,4}$/')
                                            ->validationMessages([
                                                'email' => 'Formato de correo inválido.',
                                                'max' => 'Máximo 100 caracteres.',
                                                'regex' => 'Caracteres no permitidos.',
                                            ]),
                                    ]),
                                    Grid::make(2)->schema([
                                        TextInput::make('tel')
                                            ->label('Teléfono')
                                            ->required()
                                            ->numeric()
                                            ->maxLength(10)
                                            ->mask('9999999999')
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()'])
                                            ->validationMessages([
                                                'max_length' => 'Máximo 10 dígitos permitidos.',
                                            ]),
                                        TextInput::make('tel_alternativo')
                                            ->label('Teléfono Alternativo')
                                            ->tel()
                                            ->maxLength(20)
                                            ->nullable()
                                            ->required(),
                                    ]),
                                    Grid::make(2)->schema([
                                        Select::make('residencia_id_departamento')
                                            ->label('Departamento Residencia')
                                            ->required()
                                            ->options(\App\Models\ZDepartamentos::all()->pluck('name_departamento', 'id'))
                                            ->searchable()
                                            ->preload()
                                            ->distinct()
                                            ->required()
                                            ->reactive()
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                $set('residencia_id_municipio', null);
                                            }),
    
                                        Select::make('residencia_id_municipio')
                                            ->label('Municipio Residencia')
                                            ->required()
                                            ->options(function (Get $get) {
                                                $departamentoId = $get('residencia_id_departamento');
                                                if ($departamentoId) {
                                                    return \App\Models\ZMunicipios::where('departamento_id', $departamentoId)->pluck('name_municipio', 'id');
                                                }
                                                return [];
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->distinct()
                                            ->required(),
                                    ]),
                                    Grid::make(2)->schema([
                                        TextInput::make('direccion')->label('Dirección')->required()->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                    ]),
                                    Grid::make(2)->schema([
                                        TextInput::make('empresa_labor')
                                            ->label('Empresa en la que labora')
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()'])
                                            ->live(onBlur: true)
                                            ->dehydrated(true)
                                            ->disabled(fn (Get $get) => $get('es_independiente')),
                                        TextInput::make('tel_empresa')
                                            ->label('Teléfono de Empresa')
                                            ->numeric()
                                            ->maxLength(10)
                                            ->mask('9999999999')
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()'])
                                            ->validationMessages([
                                                'max_length' => 'Máximo 10 dígitos permitidos.',
                                            ])
                                            ->live(onBlur: true)
                                            ->dehydrated(true)
                                            ->disabled(fn (Get $get): bool => (bool) $get('es_independiente')),
                                        Checkbox::make('es_independiente')
                                            ->label('¿Es independiente?')
                                            ->reactive()
                                            ->dehydrated(true),
                                    ]),
                                ])
                                ->columns(2),
                        ]),

                    Step::make('Referencia 1')
                        ->schema([
                            Repeater::make('referenciasPersonales1')
                                ->relationship()
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('Primer_Nombre_rf1')->label('Primer Nombre')->required()->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Segundo_Nombre_rf1')->label('Segundo Nombre')->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Primer_Apellido_rf1')->label('Primer Apellido')->required()->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Segundo_Apellido_rf1')->label('Segundo Apellido')->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Celular_rf1')
                                            ->label('Celular')
                                            ->required()
                                            ->numeric()
                                            ->maxLength(10)
                                            ->mask('9999999999')
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()'])
                                            ->validationMessages([
                                                'max_length' => 'Máximo 10 dígitos permitidos.',
                                            ]),
                                    ]),
                                    Grid::make(2)->schema([
                                        Select::make('Parentesco_rf1')
                                            ->label('Parentesco')
                                            ->default(26)
                                            ->disabled()
                                            ->dehydrated(),
                                        Select::make('idtiempo_conocerlonum')
                                            ->label('Tiempo de Conocerlo')
                                            ->default(21)
                                            ->disabled()
                                            ->dehydrated(),
                                        Select::make('idtiempoconocerlo')
                                            ->label('Tiempo de Conocerlo')
                                            ->default(5)
                                            ->disabled()
                                            ->dehydrated(),
                                    ]),
                                ])
                                ->maxItems(1)
                                ->disableItemCreation()
                                ->disableItemDeletion(),
                        ]),

                    Step::make('Referencia 2')
                        ->schema([
                            Repeater::make('referenciasPersonales2')
                                ->relationship()
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('Primer_Nombre_rf2')->label('Primer Nombre')->required()->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Segundo_Nombre_rf2')->label('Segundo Nombre')->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Primer_Apellido_rf2')->label('Primer Apellido')->required()->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Segundo_Apellido_rf2')->label('Segundo Apellido')->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        TextInput::make('Celular_rf2')
                                            ->label('Celular')
                                            ->required()
                                            ->numeric()
                                            ->maxLength(10)
                                            ->mask('9999999999')
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()'])
                                            ->validationMessages([
                                                'max_length' => 'Máximo 10 dígitos permitidos.',
                                            ]),
                                    ]),
                                    Grid::make(2)->schema([
                                        Select::make('Parentesco_rf2')
                                            ->label('Parentesco')
                                            ->default(26)
                                            ->disabled()
                                            ->dehydrated(),
                                        Select::make('idtiempo_conocerlonum')
                                            ->label('Tiempo de Conocerlo')
                                            ->default(21)
                                            ->disabled()
                                            ->dehydrated(),
                                        Select::make('idtiempoconocerlo')
                                            ->label('Tiempo de Conocerlo')
                                            ->default(5)
                                            ->disabled()
                                            ->dehydrated(),
                                    ]),
                                ])
                                ->maxItems(1)
                                ->disableItemCreation()
                                ->disableItemDeletion(),
                        ]),

                    Step::make('Datos del Equipo')
                        ->schema([
                            Section::make('Dispositivos Comprados')
                                ->schema([
                                    Repeater::make('dispositivosComprados')
                                        ->relationship()
                                        ->schema([
                                            Grid::make(2)->schema([
                                                Select::make('id_marca')
                                                    ->label('Marca del Dispositivo')
                                                    ->required()
                                                    ->options(ZMarca::all()->pluck('name_marca', 'idmarca'))
                                                    ->searchable()
                                                    ->preload()
                                                    ->default(15)
                                                    ->disabled(),
                                                Select::make('idmodelo')
                                                    ->label('Modelo del Dispositivo')
                                                    ->required()
                                                    ->options(ZModelo::all()->pluck('name_modelo', 'idmodelo'))
                                                    ->searchable()
                                                    ->preload()
                                                    ->default(85)
                                                    ->disabled(),
                                            ]),
                                            Grid::make(2)->schema([
                                                Select::make('idgarantia')
                                                    ->label('Garantía')
                                                    ->required()
                                                    ->options(ZGarantia::all()->pluck('garantia', 'idgarantia'))
                                                    ->searchable()
                                                    ->preload()
                                                    ->default(3)
                                                    ->disabled(),
                                                TextInput::make('imei')
                                                    ->label('IMEI')
                                                    ->required()
                                                    ->maxLength(15)
                                                    ->validationMessages([
                                                        'max_length' => 'Máximo 15 caracteres permitidos.',
                                                    ])
                                                    ->extraAttributes(['class' => 'text-lg font-bold'])
                                                    ->extraInputAttributes([
                                                        'maxlength' => '15',
                                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                                    ]),
                                            ]),
                                            Grid::make(2)->schema([
                                                TextInput::make('nombre_producto')
                                                    ->label('Nombre del producto')
                                                    ->required()
                                                    ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                            ]),
                                        ]),
                                ]),
                            Forms\Components\Select::make('idplataforma')
                                ->hidden()
                                ->dehydrated(),
                            Forms\Components\Select::make('idcomision')
                                ->hidden()
                                ->dehydrated(),
                            Forms\Components\TextInput::make('idsede')
                                ->hidden()
                                ->dehydrated(),
                            Hidden::make('id_tipo_credito')
                                ->default(3),
                            Forms\Components\TextInput::make('verificacion_tipo_credito')
                                ->label('Valor 
                                creID_Tipo_credito (Verificación)')
                                ->disabled()
                                ->dehydrated(false)
                                ->hidden(),
                        ]),
                     Step::make('Detalles Cliente')
                        ->schema([
                            Repeater::make('detallesCliente')
                                ->relationship()
                                ->afterStateHydrated(function ($state) { \Illuminate\Support\Facades\Log::info('Hydrating detallesCliente repeater', ['state' => $state]); })
                                ->schema([
                                    Grid::make(1)->schema([
                                        Select::make('ID_PDV_agente')
                                            ->label('Punto de Venta')
                                            ->options(ZPdvAgenteDistritec::pluck('PDV_agente', 'ID_PDV_agente'))
                                            
                                            
                                            ->dehydrated()
                                            ->extraAttributes(['class' => 'text-lg font-bold']),
                                    ]),
                                ])
                                ->maxItems(1)
                                ->disableItemCreation()
                                ->disableItemDeletion(),
                        ])
                ])
                ->columnSpanFull()
            ]);
    }

    public function mount(): void
    {
        parent::mount();

        $datosApi = session('convenio_buscado_data', null);
        $tipoDocumentoSesion = request()->query('tipoDocumento', null);

        // Log para ver los datos de la API recuperados en mount
        \Illuminate\Support\Facades\Log::info('GestionAgentes mount - datosApi from session', ['datosApi' => $datosApi, 'tipoDocumentoSesion' => $tipoDocumentoSesion]);

        $formData = $this->form->getRawState() ?? [];

        // Eliminar inicialización manual de clientesNombreCompleto y clientesContacto
        // Filament's Section::relationship() handles this automatically
        if (!isset($formData['referenciasPersonales1']) || !is_array($formData['referenciasPersonales1']) || count($formData['referenciasPersonales1']) === 0) {
            $formData['referenciasPersonales1'] = [[
                'Parentesco_rf1' => 26,
                'idtiempo_conocerlonum' => 21,
                'idtiempoconocerlo' => 5,
            ]];
        }
        if (!isset($formData['referenciasPersonales2']) || !is_array($formData['referenciasPersonales2']) || count($formData['referenciasPersonales2']) === 0) {
            $formData['referenciasPersonales2'] = [[
                'Parentesco_rf2' => 26,
                'idtiempo_conocerlonum' => 21,
                'idtiempoconocerlo' => 5,
            ]];
        }
        if (!isset($formData['detallesCliente']) || !is_array($formData['detallesCliente']) || count($formData['detallesCliente']) === 0) {
            $formData['detallesCliente'] = [[
                'idplataforma' => null,
                'idcomision' => null,
                'codigo_asesor' => null,
                'ID_PDV_agente' => null,
                'ID_Asesor' => null,
                'idsede' => null,
            ]];
        }
        if (!isset($formData['dispositivosComprados']) || !is_array($formData['dispositivosComprados']) || count($formData['dispositivosComprados']) === 0) {
            $formData['dispositivosComprados'] = [[
                'id_marca' => 15,
                'idmodelo' => 85,
                'idgarantia' => 3,
                'imei' => '',
                'nombre_producto' => '',
            ]];
        }
        if (isset($formData['id_tipo_credito'])) {
            $formData['verificacion_tipo_credito'] = $formData['id_tipo_credito'];
        }

        // --- SIEMPRE llenar los datos del formulario con los datos de la API si existen ---
        if ($datosApi && is_array($datosApi)) {
            // Mapear y asignar datos de clientesNombreCompleto directamente en formData
            $formData['clientesNombreCompleto'] = [
                'Primer_nombre_cliente' => isset($datosApi['nombre1']) ? (string) $datosApi['nombre1'] : '',
                'Segundo_nombre_cliente' => isset($datosApi['nombre2']) ? (string) $datosApi['nombre2'] : '',
                'Primer_apellido_cliente' => isset($datosApi['apellido1']) ? (string) $datosApi['apellido1'] : '',
                'Segundo_apellido_cliente' => isset($datosApi['apellido2']) ? (string) $datosApi['apellido2'] : '',
            ];
            
            // Mapear y asignar datos de clientesContacto directamente en formData
            $idDepartamentoResidencia = null;
            $nombreDepartamentoApi = $datosApi['descripcionZona'] ?? null;
            if ($nombreDepartamentoApi) {
                $departamento = \App\Models\ZDepartamentos::where('name_departamento', $nombreDepartamentoApi)->first();
                if ($departamento) {
                    $idDepartamentoResidencia = $departamento->id;
                }
            }
            $fechaExpedicionFormatted = null;
            $fechaExpedicionApi = $datosApi['fechaExpedicionCedula'] ?? null;
            if ($fechaExpedicionApi) {
                try {
                    $fecha = new \DateTime($fechaExpedicionApi);
                    $fechaExpedicionFormatted = $fecha->format('Y-m-d');
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Error parseando fecha de expedición de API', ['fecha_api' => $fechaExpedicionApi, 'error' => $e->getMessage()]);
                }
            }
            $formData['clientesContacto'] = [
                'fecha_expedicion' => $fechaExpedicionFormatted,
                'correo' => $datosApi['email'] ?? '',
                'tel' => $datosApi['celular'] ?? '',
                'tel_alternativo' => $datosApi['telefono1'] ?? '',
                'residencia_id_departamento' => $idDepartamentoResidencia,
                'residencia_id_municipio' => $datosApi['codigoCiudad'] ?? null,
                'direccion' => $datosApi['direccion'] ?? '',
                'es_independiente' => isset($datosApi['esIndependiente']) ? (bool) $datosApi['esIndependiente'] : false,
                'empresa_labor' => $datosApi['empresaLabora'] ?? '',
                'tel_empresa' => $datosApi['telefonoEmpresa'] ?? '',
            ];

            $formData['cedula'] = $datosApi['nit'] ?? ($datosApi['codigoInterno'] ?? null);
            if ($tipoDocumentoSesion !== null && is_numeric($tipoDocumentoSesion)) {
                $formData['ID_Identificacion_Cliente'] = (int) $tipoDocumentoSesion;
            } else {
                $formData['ID_Identificacion_Cliente'] = (int) \App\Filament\Resources\GestionClienteResource::mapTipoDocumentoToCodigo(
                    \App\Filament\Resources\GestionClienteResource::mapDescripcionToTipoDocumento($datosApi['descTipoIdentificacionTrib'] ?? null)
                ) ?? 13;
            }
            $formData['fecha_nac'] = $datosApi['fechaNacimiento'] ? \Illuminate\Support\Carbon::parse($datosApi['fechaNacimiento'])->format('Y-m-d') : null;

            // Rellenar id_departamento y id_municipio del formulario principal
            $departamentoPrincipalId = \App\Filament\Resources\GestionClienteResource::getDepartamentoIdPorNombre($datosApi['descripcionZona'] ?? null);
            $municipioPrincipalId = \App\Filament\Resources\GestionClienteResource::getMunicipioIdPorNombre($datosApi['descripcionCiudad'] ?? null);
            $formData['id_departamento'] = $departamentoPrincipalId;
            $formData['id_municipio'] = $municipioPrincipalId;
            \Illuminate\Support\Facades\Log::info('GestionAgentes Mount - id_departamento set to:', ['value' => $formData['id_departamento']]);
            \Illuminate\Support\Facades\Log::info('GestionAgentes Mount - id_municipio set to:', ['value' => $formData['id_municipio']]);

            if (isset($formData['detallesCliente']) && is_array($formData['detallesCliente'])) {
                $detallesClienteKey = array_key_first($formData['detallesCliente']);
                if ($detallesClienteKey !== null) {
                    $nombrePlataformaApi = $datosApi['plataformaApi'] ?? null;
                    $idPlataformaApi = null;
                    if ($nombrePlataformaApi) {
                        $plataforma = \App\Models\ZPlataformaCredito::where('plataforma', $nombrePlataformaApi)->first();
                        if ($plataforma) {
                            $idPlataformaApi = $plataforma->idplataforma;
                        }
                    }
                    $formData['detallesCliente'][$detallesClienteKey]['idplataforma'] = $idPlataformaApi;
                    $formData['detallesCliente'][$detallesClienteKey]['codigo_asesor'] = $datosApi['codigoAsesor'] ?? null;
                    if ($formData['detallesCliente'][$detallesClienteKey]['codigo_asesor'] !== null) {
                        $this->form->getComponent('detallesCliente')
                            ->getContainer()
                            ->getState()[0]
                            ->getComponent('codigo_asesor')
                            ->callAfterStateHydrated();
                    }
                    $formData['detallesCliente'][$detallesClienteKey]['ID_PDV_agente'] = $datosApi['idpdvAgente'] ?? null;
                }
            }
            
            // Log para ver formData justo antes de fill
            \Illuminate\Support\Facades\Log::info('GestionAgentes mount - formData before fill', ['formData' => $formData]);
            $this->form->fill($formData);

            // Eliminar logs de estado de componentes después de fill y rellenado explícito de componentes, ya no son necesarios.
            Notification::make()
                ->title('Cliente encontrado')
                ->success()
                ->send();
        } else {
            // Si NO hay datos de la API, asegurar que los repeaters se inicializan con un solo elemento [0] vacío
            // Para clientesNombreCompleto (HasOne) y clientesContacto (HasOne) ya no se inicializan aquí para precarga.
        }
    }

    private function mapCodigoToTipoDocumento($codigo)
    {
        return match($codigo) {
            '13' => 'CC',
            '12' => 'TI',
            '22' => 'CE',
            '41' => 'PA',
            '11' => 'RC',
            '31' => 'NIT',
            default => 'CC',
        };
    }

    public function getTitle(): string
    {
        return 'Crear Gestión de Plataforma';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Asegurarse de que el ID_tipo_credito sea 1 para agentes
        $data['ID_tipo_credito'] = 1;

        // Asegurar que ID_Identificacion_Cliente se guarde como entero
        if (isset($data['ID_Identificacion_Cliente']) && is_string($data['ID_Identificacion_Cliente'])) {
            $data['ID_Identificacion_Cliente'] = (int) $data['ID_Identificacion_Cliente'];
        }

        // Manejar los datos de clientesNombreCompleto y clientesContacto que vienen como HasOne
        // Si los campos relacionados están presentes, Filament los procesará automáticamente
        // si la relación se define con ->relationship() en la Section.
        // No es necesario mutarlos aquí para la creación principal del Cliente.

        // Se asegura que `detallesCliente` tenga el idplataforma de Credito
        if (isset($data['detallesCliente']) && is_array($data['detallesCliente'])) {
            foreach ($data['detallesCliente'] as $key => $detalle) {
                // Asegurarse de que ID_Tipo_credito sea 1 para detallesCliente
                $data['detallesCliente'][$key]['id_tipo_credito'] = 1;

                // Añadir log para verificar idplataforma
                \Illuminate\Support\Facades\Log::info('mutateFormDataBeforeCreate - detallesCliente idplataforma', ['idplataforma' => $detalle['idplataforma'] ?? null]);

                // Manejar otros campos si es necesario
            }
        }

        // Manejar `ID_PDV_agente` dentro de `detallesCliente` si no está configurado
        if (!isset($data['ID_PDV_agente']) && isset($data['detallesCliente'][0]['ID_PDV_agente'])) {
            $data['ID_PDV_agente'] = $data['detallesCliente'][0]['ID_PDV_agente'];
        }

        // Eliminar 'clientesNombreCompleto' y 'clientesContacto' del array principal de datos
        // para que no intenten ser guardados directamente en el modelo Cliente.
        // Estos serán manejados explícitamente en afterCreate().
        unset($data['clientesNombreCompleto']);
        unset($data['clientesContacto']);

        return $data;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
         // Asegurarse de que los datos de detallesCliente incluyan el id_tipo_credito si existen
         if (isset($data['detallesCliente']) && is_array($data['detallesCliente'])) {
             foreach ($data['detallesCliente'] as $key => $detalle) {
                 $data['detallesCliente'][$key]['id_tipo_credito'] = 3;
             }
         }
        return $data;
    }

    protected function afterCreate(): void
    {
        // Recuperar los datos del formulario
        $data = $this->form->getState();
        $cliente = $this->getRecord(); // El registro de Cliente recién creado

        // Datos de clientesNombreCompleto
        $nombreCompletoData = $data['clientesNombreCompleto'] ?? [];
        if (!empty($nombreCompletoData)) {
            $clienteNombreCompleto = $cliente->clientesNombreCompleto()->create($nombreCompletoData);
            // Actualizar el cliente principal con el ID_Cliente_Nombre
            $cliente->ID_Cliente_Nombre = $clienteNombreCompleto->ID_Cliente_Nombre;
            \Illuminate\Support\Facades\Log::info('DEBUG: ID_Cliente_Nombre de ClientesNombreCompleto antes de guardar en Cliente', ['ID_Cliente_Nombre' => $clienteNombreCompleto->ID_Cliente_Nombre, 'Cliente ID' => $cliente->id_cliente]);
            $cliente->save();
            \Illuminate\Support\Facades\Log::info('Registro ClientesNombreCompleto creado y Cliente actualizado en afterCreate.', ['data' => $nombreCompletoData, 'ID_Cliente_Nombre_saved' => $cliente->ID_Cliente_Nombre]);
        }

        // Datos de clientesContacto
        $contactoData = $data['clientesContacto'] ?? [];
        if (!empty($contactoData)) {
            $cliente->clientesContacto()->create($contactoData);
            \Illuminate\Support\Facades\Log::info('Registro ClientesContacto creado en afterCreate.', ['data' => $contactoData]);
        }

        \Illuminate\Support\Facades\Log::info('AfterCreate de GestionAgentes ejecutado.');
    }

    protected function afterSave(): void
    {
        $record = $this->record;
        if (!$record) return;

        $contacto = $record->clientesContacto()->first();
        if ($contacto) {
            \Log::info('GestionAgentes afterSave - Datos laborales recogidos', [
                'empresa_labor' => $contacto->empresa_labor,
                'tel_empresa' => $contacto->tel_empresa,
                'es_independiente' => $contacto->es_independiente,
            ]);
            $trabajo = $record->trabajo;
            if ($trabajo) {
                $trabajo->update([
                    'empresa_labor' => $contacto->empresa_labor,
                    'num_empresa' => $contacto->tel_empresa,
                    'es_independiente' => $contacto->es_independiente,
                ]);
            } else {
                \App\Models\ClienteTrabajo::create([
                    'id_cliente' => $record->id_cliente,
                    'empresa_labor' => $contacto->empresa_labor,
                    'num_empresa' => $contacto->tel_empresa,
                    'es_independiente' => $contacto->es_independiente,
                ]);
            }
        }
    }
} 