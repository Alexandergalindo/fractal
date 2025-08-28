<?php

namespace App\Filament\Resources;

use Filament\Notifications\Actions\Action;
use Illuminate\Support\Facades\Log;
use App\Filament\Resources\GestionClienteResource\Pages;
use App\Filament\Resources\GestionClienteResource\RelationManagers;
use App\Models\GestionCliente;
use App\Models\Cliente;
use App\Services\TercerosApiService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use App\Models\ReferenciaPersonal1;
use App\Models\ZParentescoPersonal;
use App\Models\ZDepartamentos;
use App\Models\ZMunicipios;
use App\Models\ZTiempoConocerloNum;
use App\Models\ZTiempoConocerlo;
use Filament\Forms\Components\Repeater;
use App\Models\ZMarca;
use App\Models\ZModelo;
use App\Models\ZGarantia;
use App\Models\ZPago;
use App\Models\ZPlataformaCredito;
use App\Models\ZComision;
use App\Models\InfTrab;
use App\Models\ZPdvAgenteDistritec;
use App\Models\ClientesContacto;
use App\Models\CanalVentafd;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\HasOne;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Exception;
use Illuminate\Support\Facades\Redirect;
use Livewire\Livewire;
use App\Models\TipoDocumento;
use App\Models\TipoCredito;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Carbon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\IconColumn\IconColumnSize;
use App\Models\Imagenes;
use Illuminate\Support\Facades\Storage;
use App\Http\Livewire\ClienteDocumentacion;

use Illuminate\Database\Eloquent\Model;

use App\Filament\Resources\GestionClienteResource\Widgets\GestionClienteStats;


use App\Models\Asesor;
use App\Models\AaPrin;
use App\Models\SocioDistritec;
use App\Models\Sede;

use Filament\Forms\Components\FileUpload;
use Illuminate\Filesystem\Filesystem;
use Filament\Tables\Columns\TextColumn;

Use App\Models\Zcuotas;


class GestionClienteResource extends Resource
{
    protected static ?string $model = \App\Models\Cliente::class;
    protected static ?string $label = 'Gestión de Cliente';
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

////////////////////////////////////





protected static function canAll(string $permission): bool
{
    $u = auth()->user();
    if (! $u) return false;

    // super_admin viene de Filament Shield (por defecto: super_admin)
    $super = config('filament-shield.super_admin.name', 'super_admin');

    // admin / super_admin pasan siempre; el resto necesita el permiso
    return $u->hasAnyRole([$super, 'admin']) || $u->can($permission);
}

public static function shouldRegisterNavigation(): bool
{
    return static::canAll('view_any_gestion_clientes');
}

public static function canViewAny(): bool
{
    return static::canAll('view_any_gestion_clientes');
}

public static function canCreate(): bool
{
    return static::canAll('create_gestion_clientes');
}

// Estas usan la Policy para chequear dueño vs admin/super
public static function canView(Model $record): bool
{
    return auth()->user()->can('view', $record);
}

public static function canEdit(Model $record): bool
{
    return auth()->user()->can('update', $record);
}

public static function canDelete(Model $record): bool
{
    return auth()->user()->can('delete', $record);
}

public static function canDeleteAny(): bool
{
    $u = auth()->user();
    $super = config('filament-shield.super_admin.name', 'super_admin');
    return $u?->hasAnyRole([$super, 'admin']) ?? false;
}



    public static function form(Form $form): Form
    {
        return $form
            ->schema([

         // Campo oculto: por si acaso (pero lo reforzamos en mutate), capturar el user_id del usuario que crea el cliente
            Hidden::make('user_id')
                ->dehydrated(true)
                ->default(fn () => auth()->id()),

                Wizard::make([
                    Step::make('Datos del Cliente')
                        ->schema([
                             Select::make('ID_Canal_venta')
                                ->label('Canal de Venta')
                                ->required() 
                                ->options(\App\Models\CanalVentafd::pluck('canal', 'ID_Canal_venta'))
                                ->searchable()
                                ->preload(),
                            Select::make('ID_Identificacion_Cliente')
                                ->label('Tipo de Documento')
                                ->required()
                                ->options(\App\Models\TipoDocumento::pluck('desc_identificacion', 'ID_Identificacion_Tributaria'))
                                ->searchable()
                                ->disabled()    
                                ->dehydrated() 
                                ->preload(),
                            // Campo editable: la cédula puede ser modificada por el usuario
                            TextInput::make('cedula')
                                ->extraAttributes(['class' => 'text-lg font-bold'])
                                ->label('Cédula')
                                ->required()
                                ->numeric()
                                ->readOnly()
                                ->minLength(5)
                                ->maxLength(15)
                                ->validationMessages([
                                    'max_length' => 'Máximo 15 dígitos permitidos.',
                                    'min_length' => 'Mínimo 5 dígitos permitidos.',
                                ])
                                ->live()
                                ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()'])
                                ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                                    if ($state) {
                                        $notification = Notification::make()
                                            ->title('Cargando datos...')
                                            ->persistent();
                                            
                                        $notification->send();

                                        try {
                                            $apiService = app(TercerosApiService::class);
                                            $tipoDoc = $get('ID_Identificacion_Cliente') ?? 'CC';
                                            $codigoTipoDoc = self::mapTipoDocumentoToCodigo($tipoDoc);
                                            $tercero = $apiService->buscarPorCedula($state, $codigoTipoDoc);

                                            Log::info('API Response:', ['response' => $tercero]);

                                            if ($tercero && isset($tercero['datos']['nits'][0])) {
                                                $terceroData = $tercero['datos']['nits'][0];
                                                Log::info('Extracted Tercero Data:', ['data' => $terceroData]);

                                                // Set the document type from API response
                                                $tipoDocumentoId = \App\Models\TipoDocumento::where('desc_identificacion', $terceroData['descTipoIdentificacionTrib'] ?? null)->value('ID_Identificacion_Tributaria');
                                                $set('ID_Identificacion_Cliente', $tipoDocumentoId);
                                                Log::info('Setting ID_Identificacion_Cliente:', ['value' => $tipoDocumentoId]);

                                                // Set the cedula
                                                $set('cedula', $terceroData['nit'] ?? null);
                                                Log::info('Setting cedula:', ['value' => $terceroData['nit'] ?? null]);

                                                // Rellenar campos del formulario con los datos de la API
                                                $municipioId = self::getMunicipioIdPorCodigo($terceroData['codigoCiudad'] ?? null);
                                                $departamentoId = self::getDepartamentoIdPorCodigoCiudad($terceroData['codigoCiudad'] ?? null);
                                                $fechaNacimiento = $terceroData['fechaNacimiento'] ? Carbon::parse($terceroData['fechaNacimiento'])->toDateString() : null;

                                                Log::info('Departamento data from API and ID:', ['name' => ($terceroData['descripcionZona'] ?? null), 'id' => $departamentoId]);
                                                Log::info('Municipio data from API and ID:', ['name' => ($terceroData['descripcionCiudad'] ?? null), 'id' => $municipioId]);
                                                Log::info('Fecha Nacimiento:', ['value' => $fechaNacimiento]);

                                                $set('id_departamento', $departamentoId);
                                                $set('id_municipio', $municipioId);
                                                $set('fecha_nac', $fechaNacimiento);

                                                // No longer setting repeater data here directly for HasOne relationships
                                                // Filament's relationship() method on Section/Fieldset handles it
                                                // We keep the logs for debugging purposes though

                                                Notification::make()
                                                    ->title('Cliente encontrado EXITOSAMENTE')
                                                    ->success()
                                                    ->send();

                                                session()->put('convenio_buscado_data', $terceroData);
                                                session()->put('busqueda_tipo_documento', $tipoDoc);

                                                // No redirigir aquí para mantener los datos en el formulario actual
                                                // return Redirect::to(route('filament.resources.gestion-clientes.gestion-convenios', [
                                                //     'cedula' => $state,
                                                //     'tipoDocumento' => $codigoTipoDoc
                                                // ]));
                                            } else {
                                                Notification::make()
                                                    ->title('Cliente no encontrado en la API.')
                                                    ->warning()
                                                    ->send();
                                                Log::info('Cliente no encontrado en la API para cédula:', ['cedula' => $state]);
                                            }
                                        } catch (Exception $e) {
                                            Log::error('Error al buscar cliente en la API: ' . $e->getMessage(), ['exception' => $e]);
                                            Notification::make()
                                                ->title('Error al buscar cliente')
                                                ->body('Hubo un problema al intentar buscar los datos del cliente. Intente de nuevo.')
                                                ->danger()
                                                ->send();
                                        }
                                    }
                                }),
                            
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
                            
                            DatePicker::make('fecha_nac')->label('Fecha de Nacimiento')->format('Y-m-d')->displayFormat('d/m/Y')->required(),
                        
                            Section::make('Nombre Completo')
                                ->relationship('clientesNombreCompleto')
                                ->schema([
                                    Grid::make(2)->schema([
                                        // Campo deshabilitado: se llena desde la API
                                        TextInput::make('Primer_nombre_cliente')
                                            ->label('Primer Nombre')
                                            ->maxLength(255)
                                            ->required()
                                            ->readOnly(),
                                        // Campo deshabilitado: se llena desde la API
                                        TextInput::make('Segundo_nombre_cliente')
                                            ->label('Segundo Nombre')
                                            ->maxLength(255)
                                            ->readOnly()
                                            ->nullable(),
                                            //->disabled(),
                                        // Campo deshabilitado: se llena desde la API
                                        TextInput::make('Primer_apellido_cliente')
                                            ->label('Primer Apellido')
                                            ->maxLength(255)
                                            ->required()
                                            ->readOnly(),
                                        // Campo deshabilitado: se llena desde la API
                                        TextInput::make('Segundo_apellido_cliente')
                                            ->label('Segundo Apellido')
                                            ->maxLength(255)
                                            ->nullable()
                                            ->readOnly(),
                                    ])->columns(2),
                                ])->columns(1),

                            Section::make('Información de Contacto')
                                ->relationship('clientesContacto')
                                ->schema([
                                    Grid::make(2)->schema([
                                        // Campo editable: fecha de expedición
                                        DatePicker::make('fecha_expedicion')
                                            ->label('Fecha de Expedición')
                                            ->format('Y-m-d')
                                            ->displayFormat('d/m/Y')
                                            ->required()
                                            ->maxDate(Carbon::yesterday())   // solo fechas anteriores a hoy
                                            ->rule('before:today'),          // valida también en servidor
                                        // Campo deshabilitado: se llena desde la API
                                        TextInput::make('correo')
                                            ->label('Correo')
                                            ->email()
                                            ->maxLength(255)
                                            ->required()
                                            ->readOnly(),
                                        // Campo deshabilitado: se llena desde la API
                                        TextInput::make('tel')
                                            ->label('Teléfono')
                                            ->tel()
                                            ->maxLength(20)
                                            ->readOnly()
                                            ->required()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (Set $set, $state, Get $get) {
                                                $telAlternativo = $get('tel_alternativo');
                                                $telefonoEmpresa = $get('telefono_empresa');
                                                
                                                if ($state && $telAlternativo && $state === $telAlternativo) {
                                                    Notification::make()
                                                        ->title('Error de validación')
                                                        ->body('El teléfono principal no puede ser igual al teléfono alternativo.')
                                                        ->danger()
                                                        ->send();
                                                    $set('tel', '');
                                                }
                                                
                                                if ($state && $telefonoEmpresa && $state === $telefonoEmpresa) {
                                                    Notification::make()
                                                        ->title('Error de validación')
                                                        ->body('El teléfono principal no puede ser igual al teléfono de la empresa.')
                                                        ->danger()
                                                        ->send();
                                                    $set('tel', '');
                                                }
                                            }),
                                      TextInput::make('tel_alternativo')
                                        ->label('Teléfono Alternativo')
                                        ->tel()                    // teclado numérico en móviles (no valida por sí solo)
                                        ->required()
                                        ->minLength(10)            // exactamente 10
                                        ->maxLength(10)
                                       
                                        ->validationAttribute('teléfono alternativo')
                                        ->helperText('Debe tener exactamente 10 dígitos.')
                                        // Frontend: forzar solo dígitos y cortar a 10
                                        ->extraInputAttributes([
                                            'inputmode' => 'numeric',
                                            'pattern'   => '\d{10}',
                                            'oninput'   => "this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)",
                                        ])
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Set $set, $state, Get $get) {
                                            $tel             = $get('tel');                // teléfono principal
                                            $telefonoEmpresa = $get('telefono_empresa');   // teléfono empresa

                                            // Si por alguna razón llega con no-dígitos o longitud incorrecta tras blur, limpia y avisa
                                            if (! preg_match('/^\d{10}$/', (string) $state)) {
                                                Notification::make()
                                                    ->title('Formato inválido')
                                                    ->body('El teléfono alternativo debe tener exactamente 10 dígitos numéricos.')
                                                    ->warning()
                                                    ->send();
                                                $set('tel_alternativo', '');
                                                return;
                                            }

                                            if ($state && $tel && $state === $tel) {
                                                Notification::make()
                                                    ->title('Error de validación')
                                                    ->body('El teléfono alternativo no puede ser igual al teléfono principal.')
                                                    ->danger()
                                                    ->send();
                                                $set('tel_alternativo', '');
                                                return;
                                            }

                                            if ($state && $telefonoEmpresa && $state === $telefonoEmpresa) {
                                                Notification::make()
                                                    ->title('Error de validación')
                                                    ->body('El teléfono alternativo no puede ser igual al teléfono de la empresa.')
                                                    ->danger()
                                                    ->send();
                                                $set('tel_alternativo', '');
                                                return;
                                            }
                                        }),

                                            //->disabled(),
                                        // Campo deshabilitado: se llena desde la API
                                        Select::make('residencia_id_departamento')
                                            ->label('Departamento Residencia')
                                            ->options(ZDepartamentos::pluck('name_departamento', 'id'))
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set) => $set('residencia_id_municipio', null))
                                            ->required()
                                            ->disabled()     // no editable en UI
                                            ->dehydrated(),  // se envía y guarda aunque esté disabled
                                           
                                        // Campo deshabilitado: se llena desde la API
                                        Select::make('residencia_id_municipio')
                                            ->label('Ciudad Residencia')
                                            ->options(function (Get $get) {
                                                $departamentoId = $get('residencia_id_departamento');
                                                if ($departamentoId) {
                                                    return ZMunicipios::where('departamento_id', $departamentoId)->pluck('name_municipio', 'id');
                                                }
                                                return [];
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->required()
                                            ->disabled()     // no editable en UI
                                            ->dehydrated(),  // se envía y guarda aunque esté disabled
                                        // Campo deshabilitado: se llena desde la API
                                        TextInput::make('direccion')
                                            ->label('Dirección')
                                            ->maxLength(255)
                                            ->required()
                                            ->readOnly(),
                                        // Campo editable: empresa
                                        TextInput::make('empresa')
                                            ->label('Empresa')
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->dehydrated(true)
                                            ->disabled(fn (Get $get) => (bool) $get('es_independiente'))
                                            ->helperText(fn (Get $get) => $get('es_independiente') ? 'INDEPENDIENTE' : null),
                                        // Campo editable: teléfono empresa
                                         TextInput::make('telefono_empresa')
                                            ->label('Teléfono Empresa')
                                            ->tel()                       // teclado numérico en móviles (no valida por sí solo)
                                            ->minLength(10)               // exactamente 10 si se ingresa algo
                                            ->maxLength(10)
                                          
                                            ->validationAttribute('teléfono de la empresa')
                                            ->helperText('Si se ingresa, debe tener exactamente 10 dígitos.')
                                            // Frontend: solo dígitos y cortar a 10
                                            ->extraInputAttributes([
                                                'inputmode' => 'numeric',
                                                'pattern'   => '\d{10}',
                                                'oninput'   => "this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)",
                                            ])
                                            ->live(onBlur: true)
                                            ->dehydrated(true)                    // se guarda aunque esté disabled
                                            ->disabled(fn (Get $get) => (bool) $get('es_independiente'))
                                            ->afterStateUpdated(function (Set $set, $state, Get $get) {
                                                // Si está vacío (no requerido), no validar igualdad ni formato
                                                if ($state === null || $state === '') {
                                                    return;
                                                }

                                                // Validación de formato (servidor ya lo hace; esto es feedback inmediato)
                                                if (! preg_match('/^\d{10}$/', (string) $state)) {
                                                    Notification::make()
                                                        ->title('Formato inválido')
                                                        ->body('El teléfono de la empresa debe tener exactamente 10 dígitos numéricos.')
                                                        ->warning()
                                                        ->send();
                                                    $set('telefono_empresa', '');
                                                    return;
                                                }

                                                $tel            = $get('tel');              // teléfono principal
                                                $telAlternativo = $get('tel_alternativo');  // teléfono alternativo

                                                if ($tel && $state === $tel) {
                                                    Notification::make()
                                                        ->title('Error de validación')
                                                        ->body('El teléfono de la empresa no puede ser igual al teléfono principal.')
                                                        ->danger()
                                                        ->send();
                                                    $set('telefono_empresa', '');
                                                    return;
                                                }

                                                if ($telAlternativo && $state === $telAlternativo) {
                                                    Notification::make()
                                                        ->title('Error de validación')
                                                        ->body('El teléfono de la empresa no puede ser igual al teléfono alternativo.')
                                                        ->danger()
                                                        ->send();
                                                    $set('telefono_empresa', '');
                                                    return;
                                                }
                                            }),


                                        // Campo deshabilitado: se llena desde la API
                                        Checkbox::make('es_independiente')
                                            ->label('Es Independiente')
                                            ->reactive(),
                                           
                                    ])->columns(2),
                                ])//->collapsed(false)
                                 ->columns(1),

                            Hidden::make('ID_Tipo_credito')
                                ->default(1),

                                Hidden::make('fecha_registro')
                                ->default(now()->toDateString()),
                
                                Hidden::make('hora')
                                ->default(now()->format('H:i:s')),
                        ]),
                    
                    

                        Step::make('Referencia 1')
                        ->schema([
                            Repeater::make('referenciasPersonales1')
                            ->relationship()
                            ->schema([
                                Grid::make(2)->schema([
                                        Forms\Components\TextInput::make('Primer_Nombre_rf1')
                                            ->label('Primer Nombre')
                                            ->required()
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        Forms\Components\TextInput::make('Segundo_Nombre_rf1')
                                            ->label('Segundo Nombre')
                                            ->nullable()
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                ]),
                                Grid::make(2)->schema([
                                        Forms\Components\TextInput::make('Primer_Apellido_rf1')
                                            ->label('Primer Apellido')
                                            ->required()
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        Forms\Components\TextInput::make('Segundo_Apellido_rf1')
                                            ->label('Segundo Apellido')
                                            ->nullable()
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                ]),
                                Grid::make(2)->schema([
                                  Forms\Components\TextInput::make('Celular_rf1')
                                        ->label('Celular')
                                        ->required()
                                        ->minLength(10)                     // exactamente 10
                                        ->maxLength(10)
                                        ->rule('regex:/^\d{10}$/')          // valida servidor: solo 10 dígitos
                                        ->validationAttribute('celular de la referencia 1')
                                        ->validationMessages([
                                            'required' => 'El celular de la referencia 1 es obligatorio.',
                                            'min'      => 'Debe tener exactamente 10 dígitos.',
                                            'max'      => 'Debe tener exactamente 10 dígitos.',
                                            'regex'    => 'Solo se permiten números (10 dígitos).',
                                        ])
                                        // Frontend: forzar dígitos y recortar a 10
                                        ->extraInputAttributes([
                                            'inputmode' => 'numeric',
                                            'pattern'   => '\d{10}',
                                            'oninput'   => "this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)",
                                        ])
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Set $set, $state, Get $get) {
                                            // Normalizar a solo dígitos
                                            $clean = $state ? preg_replace('/\D+/', '', (string) $state) : null;

                                            // Validar formato inmediatamente (10 dígitos)
                                            if (! $clean || strlen($clean) !== 10) {
                                                Notification::make()
                                                    ->title('Formato inválido')
                                                    ->body('El celular de la referencia 1 debe tener exactamente 10 dígitos.')
                                                    ->warning()
                                                    ->send();
                                                $set('Celular_rf1', '');
                                                $set('../../rf1_cel_clean', null);
                                                return;
                                            }

                                            // Guardar versión normalizada en buffer global para Referencia 2
                                            $set('../../rf1_cel_clean', $clean);

                                            // Traer teléfonos del cliente y normalizarlos
                                            $tel             = $get('../../clientesContacto.tel');
                                            $telAlternativo  = $get('../../clientesContacto.tel_alternativo');
                                            $telefonoEmpresa = $get('../../clientesContacto.telefono_empresa');

                                            $telClean            = $tel             ? preg_replace('/\D+/', '', (string) $tel) : null;
                                            $telAlternativoClean = $telAlternativo  ? preg_replace('/\D+/', '', (string) $telAlternativo) : null;
                                            $telefonoEmpresaClean= $telefonoEmpresa ? preg_replace('/\D+/', '', (string) $telefonoEmpresa) : null;

                                            // Validar que NO sea igual a ningún teléfono del cliente (comparación sobre dígitos)
                                            if ($telClean && $clean === $telClean) {
                                                Notification::make()
                                                    ->title('Error de validación')
                                                    ->body('El celular de la referencia 1 no puede ser igual al teléfono principal del cliente.')
                                                    ->danger()
                                                    ->send();
                                                $set('Celular_rf1', '');
                                                $set('../../rf1_cel_clean', null);
                                                return;
                                            }

                                            if ($telAlternativoClean && $clean === $telAlternativoClean) {
                                                Notification::make()
                                                    ->title('Error de validación')
                                                    ->body('El celular de la referencia 1 no puede ser igual al teléfono alternativo del cliente.')
                                                    ->danger()
                                                    ->send();
                                                $set('Celular_rf1', '');
                                                $set('../../rf1_cel_clean', null);
                                                return;
                                            }

                                            if ($telefonoEmpresaClean && $clean === $telefonoEmpresaClean) {
                                                Notification::make()
                                                    ->title('Error de validación')
                                                    ->body('El celular de la referencia 1 no puede ser igual al teléfono de la empresa del cliente.')
                                                    ->danger()
                                                    ->send();
                                                $set('Celular_rf1', '');
                                                $set('../../rf1_cel_clean', null);
                                                return;
                                            }
                                        }),

                                    Select::make('Parentesco_rf1')
                                        ->label('Parentesco')
                                        ->required()
                                        ->visible(function (Get $get) {
                                            $detallesClienteState = $get('../detallesCliente');
                                            $tipoCredito = $detallesClienteState[0]['id_tipo_credito'] ?? null;
                                            return $tipoCredito !== 3;
                                        })
                                            ->options(ZParentescoPersonal::all()->pluck('parentesco', 'idparentesco')),
                                ]),
                                Grid::make(2)->schema([
                                    // ✅ Checkbox controlador
                                    Checkbox::make('toda_la_vida')
                                        ->label('Toda la vida')
                                        ->reactive()
                                        ->columnSpan(2)
                                        ->visible(function (Get $get) {
                                            $detallesClienteState = $get('../detallesCliente');
                                            $tipoCredito = $detallesClienteState[0]['id_tipo_credito'] ?? null;
                                            return $tipoCredito !== 3;
                                        })
                                        ->afterStateUpdated(function (bool $state, Set $set) {
                                            if ($state) {
                                                // 1) Dejar en null el numérico
                                                $set('idtiempo_conocerlonum', null);

                                                // 2) Seleccionar automáticamente "toda la vida" en el otro select
                                                $idTodaLaVida = ZTiempoConocerlo::whereRaw('LOWER(tiempo) = ?', ['toda la vida'])
                                                    ->value('idtiempoconocerlo');

                                                if ($idTodaLaVida) {
                                                    $set('idtiempoconocerlo', $idTodaLaVida);
                                                }
                                            }
                                        }),

                                    Select::make('idtiempo_conocerlonum')
                                        ->label('Tiempo de Conocerlo')
                                        ->required(fn (Get $get) => ! (bool) $get('toda_la_vida')) // 👈 obligatorio solo si NO está deshabilitado
                                        ->visible(function (Get $get) {
                                            $detallesClienteState = $get('../detallesCliente');
                                            $tipoCredito = $detallesClienteState[0]['id_tipo_credito'] ?? null;
                                            return $tipoCredito !== 3;
                                        })
                                        ->options(ZTiempoConocerloNum::all()->pluck('numeros', 'idtiempo_conocerlonum'))
                                        ->disabled(fn (Get $get) => (bool) $get('toda_la_vida')) // 👈 se deshabilita si marcaron el checkbox
                                        ->dehydrated(),                                       // 👈 se guarda aunque esté deshabilitado (guardará null)

                                    Select::make('idtiempoconocerlo')
                                        ->label('Tiempo de Conocerlo')
                                        ->required() // (opcional: puedes hacerla condicional también si gustas)
                                        ->visible(function (Get $get) {
                                            $detallesClienteState = $get('../detallesCliente');
                                            $tipoCredito = $detallesClienteState[0]['id_tipo_credito'] ?? null;
                                            return $tipoCredito !== 3;
                                        })
                                        ->options(ZTiempoConocerlo::all()->pluck('tiempo', 'idtiempoconocerlo'))
                                        ->afterStateHydrated(function ($state, Set $set, Get $get) {
                                            if ($get('toda_la_vida')) {
                                                $idTodaLaVida = ZTiempoConocerlo::whereRaw('LOWER(tiempo) = ?', ['toda la vida'])
                                                    ->value('idtiempoconocerlo');
                                                if ($idTodaLaVida) {
                                                    $set('idtiempoconocerlo', $idTodaLaVida);
                                                }
                                            }
                                        })
                                        ->disabled(fn (Get $get) => (bool) $get('toda_la_vida'))
                                        ->dehydrated(),
                                ]),

                            ])
                            ->maxItems(1)
                            ->minItems(1)
                            ->deletable(false)   // 👈 oculta el botón de eliminar
                            ->addable(false)     // 👈 opcional: oculta el botón de agregar
                            ->reorderable(false) // 👈 opcional: oculta el handle de arrastrar
                            ->cloneable(false), // 👈 opcional: oculta clonar
                        ]),

                        Step::make('Referencia 2')
                        ->schema([
                            Repeater::make('referenciasPersonales2')
                       ->relationship()
                       ->schema([
                        Grid::make(2)->schema([
                                        Forms\Components\TextInput::make('Primer_Nombre_rf2')
                                            ->label('Primer Nombre')
                                            ->required()
                        ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        Forms\Components\TextInput::make('Segundo_Nombre_rf2')
                                            ->label('Segundo Nombre')
                                            ->nullable()
                        ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                        ]),
                        Grid::make(2)->schema([
                                        Forms\Components\TextInput::make('Primer_Apellido_rf2')
                                            ->label('Primer Apellido')
                                            ->required()
                        ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                        Forms\Components\TextInput::make('Segundo_Apellido_rf2')
                                            ->label('Segundo Apellido')
                                            ->nullable()
                        ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                        ]),
                        Grid::make(2)->schema([
                      Forms\Components\TextInput::make('Celular_rf2')
                        ->label('Celular')
                        ->required()
                        ->minLength(10)                 // exactamente 10
                        ->maxLength(10)
                        ->rule('regex:/^\d{10}$/')      // servidor: solo 10 dígitos
                        ->validationAttribute('celular de la referencia 2')
                        ->validationMessages([
                            'required' => 'El celular de la referencia 2 es obligatorio.',
                            'min'      => 'Debe tener exactamente 10 dígitos.',
                            'max'      => 'Debe tener exactamente 10 dígitos.',
                            'regex'    => 'Solo se permiten números (10 dígitos).',
                        ])
                        // Frontend: forzar dígitos y cortar a 10
                        ->extraInputAttributes([
                            'inputmode' => 'numeric',
                            'pattern'   => '\d{10}',
                            'oninput'   => "this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)",
                        ])
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Set $set, $state, Get $get) {
                            if (!$state) {
                                return;
                            }

                            // Obtener todos los datos del formulario para debug
                            \Illuminate\Support\Facades\Log::info('Todos los datos del formulario (rf2):', $get());

                            // Normalizar a solo dígitos
                            $stateClean = preg_replace('/\D+/', '', (string) $state);

                            // Validación inmediata de formato
                            if (! $stateClean || strlen($stateClean) !== 10) {
                                Notification::make()
                                    ->title('Formato inválido')
                                    ->body('El celular de la referencia 2 debe tener exactamente 10 dígitos numéricos.')
                                    ->warning()
                                    ->send();
                                $set('Celular_rf2', '');
                                return;
                            }

                            // Teléfonos del cliente (normalizados)
                            $tel             = $get('../../clientesContacto.tel');
                            $telAlternativo  = $get('../../clientesContacto.tel_alternativo');
                            $telefonoEmpresa = $get('../../clientesContacto.telefono_empresa');

                            $telClean             = $tel             ? preg_replace('/\D+/', '', (string) $tel) : null;
                            $telAlternativoClean  = $telAlternativo  ? preg_replace('/\D+/', '', (string) $telAlternativo) : null;
                            $telefonoEmpresaClean = $telefonoEmpresa ? preg_replace('/\D+/', '', (string) $telefonoEmpresa) : null;

                            // Celular de la referencia 1 (varias rutas + buffer global)
                            $celularRf1 = $get('../../referenciasPersonales1.0.Celular_rf1')
                                ?? $get('../../referenciasPersonales1.Celular_rf1')
                                ?? $get('../referenciasPersonales1.0.Celular_rf1')
                                ?? $get('../referenciasPersonales1.Celular_rf1')
                                ?? $get('../../rf1_cel_clean');

                            $celularRf1Clean = $celularRf1 !== null ? preg_replace('/\D+/', '', (string) $celularRf1) : null;

                            // Logs de comparación
                            \Illuminate\Support\Facades\Log::info('Validación Celular_rf2 - Valores obtenidos', [
                                'state'                  => $state,
                                'stateClean'             => $stateClean,
                                'tel'                    => $tel,
                                'telClean'               => $telClean,
                                'telAlternativo'         => $telAlternativo,
                                'telAlternativoClean'    => $telAlternativoClean,
                                'telefonoEmpresa'        => $telefonoEmpresa,
                                'telefonoEmpresaClean'   => $telefonoEmpresaClean,
                                'celularRf1'             => $celularRf1,
                                'celularRf1Clean'        => $celularRf1Clean,
                                'comparacion_rf1'        => ($stateClean && $celularRf1Clean && $stateClean === $celularRf1Clean) ? 'IGUAL' : 'DIFERENTE',
                            ]);

                            // Validar contra teléfonos del cliente
                            if ($telClean && $stateClean === $telClean) {
                                Notification::make()
                                    ->title('Error de validación')
                                    ->body('El celular de la referencia 2 no puede ser igual al teléfono principal del cliente.')
                                    ->danger()
                                    ->send();
                                $set('Celular_rf2', '');
                                return;
                            }

                            if ($telAlternativoClean && $stateClean === $telAlternativoClean) {
                                Notification::make()
                                    ->title('Error de validación')
                                    ->body('El celular de la referencia 2 no puede ser igual al teléfono alternativo del cliente.')
                                    ->danger()
                                    ->send();
                                $set('Celular_rf2', '');
                                return;
                            }

                            if ($telefonoEmpresaClean && $stateClean === $telefonoEmpresaClean) {
                                Notification::make()
                                    ->title('Error de validación')
                                    ->body('El celular de la referencia 2 no puede ser igual al teléfono de la empresa del cliente.')
                                    ->danger()
                                    ->send();
                                $set('Celular_rf2', '');
                                return;
                            }

                            // Validar contra celular de la referencia 1
                            if ($celularRf1Clean && $stateClean === $celularRf1Clean) {
                                \Illuminate\Support\Facades\Log::info('DUPLICADO DETECTADO: Celular_rf2 igual a Celular_rf1', [
                                    'celular_rf2'       => $state,
                                    'celular_rf2_clean' => $stateClean,
                                    'celular_rf1'       => $celularRf1,
                                    'celular_rf1_clean' => $celularRf1Clean,
                                ]);

                                Notification::make()
                                    ->title('Error de validación')
                                    ->body('El celular de la referencia 2 no puede ser igual al celular de la referencia 1.')
                                    ->danger()
                                    ->send();
                                $set('Celular_rf2', '');
                                return;
                            }
                        }),
                         Select::make('Parentesco_rf2')
                         ->label('Parentesco')
                         ->required()
                         ->visible(function (Get $get) {
                             $detallesClienteState = $get('../detallesCliente');
                             $tipoCredito = $detallesClienteState[0]['id_tipo_credito'] ?? null;
                             return $tipoCredito !== 3;
                         })
                                            ->options(ZParentescoPersonal::all()->pluck('parentesco', 'idparentesco')),
                         ]),
                       Grid::make(2)->schema([
                        // ✅ Controlador: "Toda la vida"
                        Checkbox::make('toda_la_vida')
                            ->label('Toda la vida')
                            ->reactive()
                            ->columnSpan(2)
                            ->visible(function (Get $get) {
                                $detalles = $get('../detallesCliente');
                                $tipo     = $detalles[0]['id_tipo_credito'] ?? null;
                                return $tipo !== 3;
                            })
                            ->afterStateUpdated(function (bool $state, Set $set) {
                                if ($state) {
                                    // 1) Limpiar el numérico
                                    $set('idtiempo_conocerlonum', null);

                                    // 2) Autoseleccionar "toda la vida" en el otro select
                                    $idTodaLaVida = \App\Models\ZTiempoConocerlo::whereRaw('LOWER(tiempo) = ?', ['toda la vida'])
                                        ->value('idtiempoconocerlo');

                                    if ($idTodaLaVida) {
                                        $set('idtiempoconocerlo', $idTodaLaVida);
                                    }
                                }
                            }),

                        // Select numérico
                        Select::make('idtiempo_conocerlonum')
                            ->label('Tiempo de Conocerlo')
                            ->required(fn (Get $get) => ! (bool) $get('toda_la_vida'))   // no obligatorio si está deshabilitado
                            ->visible(function (Get $get) {
                                $detalles = $get('../detallesCliente');
                                $tipo     = $detalles[0]['id_tipo_credito'] ?? null;
                                return $tipo !== 3;
                            })
                            ->options(\App\Models\ZTiempoConocerloNum::all()->pluck('numeros', 'idtiempo_conocerlonum'))
                            ->disabled(fn (Get $get) => (bool) $get('toda_la_vida'))     // se deshabilita con el checkbox
                            ->dehydrated(),                                              // guarda (null si está deshabilitado)

                        // Select de texto
                        Select::make('idtiempoconocerlo')
                            ->label('Tiempo de Conocerlo')
                            ->required(fn (Get $get) => ! (bool) $get('toda_la_vida'))   // no obligatorio si está deshabilitado
                            ->visible(function (Get $get) {
                                $detalles = $get('../detallesCliente');
                                $tipo     = $detalles[0]['id_tipo_credito'] ?? null;
                                return $tipo !== 3;
                            })
                            ->options(\App\Models\ZTiempoConocerlo::all()->pluck('tiempo', 'idtiempoconocerlo'))
                            // Si al hidratar ya estaba marcado, autoselecciona "toda la vida"
                            ->afterStateHydrated(function ($state, Set $set, Get $get) {
                                if ($get('toda_la_vida')) {
                                    $idTodaLaVida = \App\Models\ZTiempoConocerlo::whereRaw('LOWER(tiempo) = ?', ['toda la vida'])
                                        ->value('idtiempoconocerlo');
                                    if ($idTodaLaVida) {
                                        $set('idtiempoconocerlo', $idTodaLaVida);
                                    }
                                }
                            })
                            ->disabled(fn (Get $get) => (bool) $get('toda_la_vida'))     // se deshabilita con el checkbox
                            ->dehydrated(),
                    ]),
                            ])
                           ->disableItemCreation()
                           ->disableItemDeletion()
                           ->maxItems(1)
                           ->minItems(1)
                            ->deletable(false)   // 👈 oculta el botón de eliminar
                            ->addable(false)     // 👈 opcional: oculta el botón de agregar
                            ->reorderable(false) // 👈 opcional: oculta el handle de arrastrar
                            ->cloneable(false), // 👈 opcional: oculta clonar
                       ]),

                       
                     

                      Step::make('Detalles Cliente')
    ->schema([
        Repeater::make('detallesCliente')
            ->relationship()
            ->afterStateHydrated(function ($state) {
                \Illuminate\Support\Facades\Log::info('Hydrating detallesCliente repeater', ['state' => $state]);
            })
            ->schema([
                Grid::make(2)->schema([
                    Select::make('idplataforma')
                        ->label('Plataforma')
                        ->required()
                        ->options(\App\Models\ZPlataformaCredito::whereIn('plataforma', [
                            'PAYJOY',
                            'CELYA',
                            'CREDIMINUTO',
                            'KREDIYA',
                            'BRILLA',
                            'ALOCREDIT',
                            'ALCANOS',
                            'METROGAS',
                            'GASES DEL ORIENTE',
                            'VANTI',
                        ])->pluck('plataforma', 'idplataforma'))
                        ->searchable()
                        ->preload()
                        ->extraAttributes(['class' => 'text-lg font-bold']),

                    Select::make('idcomision')
                        ->label('Comisión')
                        ->required()
                        ->options(ZComision::all()->pluck('comision', 'id'))
                        ->searchable()
                        ->preload()
                        ->extraAttributes(['class' => 'text-lg font-bold']),

                    // ====== CÓDIGO ASESOR (AUTO con rol socio o con asesores→aa_prin→inf_trab) ======
                    Select::make('codigo_asesor')
                        ->label('Código Asesor')
                        ->options(InfTrab::pluck('Codigo_vendedor', 'Codigo_vendedor')) // catálogo completo (aunque el campo estará disabled)
                        ->searchable()
                        ->reactive()
                        ->required()
                        ->disabled()     
                        ->dehydrated()

                        // DEFAULT: si el registro no trae valor, resolver por rol
                        ->default(function ($record) {
                            if ($record?->codigo_asesor) {
                                return $record->codigo_asesor;
                            }

                            $cedula = auth()->user()?->cedula;
                            if (! $cedula) return null;

                            // Rol SOCIO: tomar de socios_distritec
                            if (auth()->user()?->hasRole('socio')) {
                                $socio = SocioDistritec::where('Cedula', $cedula)->first();
                                return $socio?->soc_cod_vendedor;
                            }

                            // Resto de roles: asesores → aa_prin (ID_Estado != 3) → inf_trab
                            $asesor = Asesor::where('Cedula', $cedula)->first();
                            if (! $asesor) return null;

                            $aaPrin = AaPrin::where('ID_Asesor', $asesor->ID_Asesor)
                                ->where('ID_Estado', '!=', 3)
                                ->orderByDesc('ID_Inf_trab')
                                ->first();

                            if (! $aaPrin) return null;

                            $infTrab = InfTrab::find($aaPrin->ID_Inf_trab);
                            return $infTrab?->Codigo_vendedor;
                        })

                        // No editable en UI, pero se guarda
                       
                        ->dehydrated()

                        ->afterStateHydrated(function ($state, callable $set, $record) {
                            $cedula = auth()->user()?->cedula;

                            // ===== ROL SOCIO =====
                            if (auth()->user()?->hasRole('socio')) {
                                $socio = $cedula ? SocioDistritec::where('Cedula', $cedula)->first() : null;

                                if ($socio) {
                                    // Código vendedor desde socios_distritec
                                    if (blank($state)) {
                                        $set('codigo_asesor', $socio->soc_cod_vendedor);
                                    }

                                    // Nombre asesor = nombre del socio
                                    $set('nombre_asesor', $socio->Socio ?? '');

                                    // Guardar ID_Socio para poblar sedes
                                    $set('ID_Socio', $socio->ID_Socio);

                                    // No seteamos idsede automáticamente; el usuario elegirá una sede abajo
                                } else {
                                    Log::warning('SocioDistritec no encontrado por cédula para rol socio', ['cedula' => $cedula]);
                                }

                                // No ejecutar la rama de asesores
                                return;
                            }

                            // ===== ROL NO SOCIO (flujo original) =====
                            if ($state === null || $state === '') {
                                if ($cedula) {
                                    $asesor = Asesor::where('Cedula', $cedula)->first();

                                    if ($asesor) {
                                        $aaPrin = AaPrin::where('ID_Asesor', $asesor->ID_Asesor)
                                            ->where('ID_Estado', '!=', 3)
                                            ->orderByDesc('ID_Inf_trab')
                                            ->with(['sede'])
                                            ->first();

                                        if ($aaPrin) {
                                            $infTrab = InfTrab::find($aaPrin->ID_Inf_trab);
                                            if ($infTrab) {
                                                $set('codigo_asesor', $infTrab->Codigo_vendedor);
                                                // Dependientes
                                                $set('ID_Asesor', $aaPrin->ID_Asesor);
                                                $set('idsede', $aaPrin->ID_Sede);
                                                $set('nombre_asesor', $asesor->Nombre ?? '');
                                                $set('nombre_sede', $aaPrin->sede->Name_Sede ?? '');
                                            }
                                        }
                                    }
                                }
                            }

                            // Tu lógica original si ya hay estado
                            if ($state !== null && $state !== '') {
                                Log::info('AfterStateHydrated triggered for codigo_asesor', [
                                    'state' => $state,
                                    'record_id' => $record?->id
                                ]);
                                $infTrab = InfTrab::where('Codigo_vendedor', $state)
                                    ->with('aaPrin.asesor', 'aaPrin.sede')
                                    ->first();
                                if ($infTrab && $infTrab->aaPrin) {
                                    Log::info('InfTrab found and has aaPrin', ['InfTrab_id' => $infTrab->id]);
                                    $set('ID_Asesor', $infTrab->aaPrin->ID_Asesor);
                                    $set('idsede', $infTrab->aaPrin->ID_Sede);
                                    $set('nombre_asesor', $infTrab->aaPrin->asesor->Nombre ?? '');
                                    $set('nombre_sede', $infTrab->aaPrin->sede->Name_Sede ?? '');
                                } else {
                                    Log::warning('InfTrab not found or missing aaPrin for codigo_asesor', ['state' => $state]);
                                    $set('ID_Asesor', null);
                                    $set('idsede', null);
                                    $set('nombre_asesor', '');
                                    $set('nombre_sede', '');
                                }
                            }
                        })

                        // Se conserva (por si lo habilitas en el futuro)
                        ->afterStateUpdated(function ($state, callable $set) {
                            $infTrab = InfTrab::where('Codigo_vendedor', $state)
                                ->with('aaPrin.asesor', 'aaPrin.sede')
                                ->first();
                            if ($infTrab && $infTrab->aaPrin) {
                                $set('ID_Asesor', $infTrab->aaPrin->ID_Asesor);
                                $set('idsede', $infTrab->aaPrin->ID_Sede);
                                $set('nombre_asesor', $infTrab->aaPrin->asesor->Nombre ?? 'N/A');
                                $set('nombre_sede', $infTrab->aaPrin->sede->Name_Sede ?? 'N/A');
                            } else {
                                $set('ID_Asesor', null);
                                $set('idsede', null);
                                $set('nombre_asesor', '');
                                $set('nombre_sede', '');
                            }
                        })
                        ->extraAttributes(['class' => 'text-lg font-bold']),
                    // ====== FIN CÓDIGO ASESOR ======

                    // ====== SELECT DE SEDES (solo SOCIO) ======
                    Select::make('idsede_select')
                        ->label('Sede')
                        ->options(function (Get $get) {
                            $idSocio = $get('ID_Socio'); // se setea arriba para el rol socio
                            if (! $idSocio) return [];

                            return Sede::where('ID_Socio', $idSocio)
                                ->orderBy('Name_Sede')
                                ->pluck('Name_Sede', 'ID_Sede')
                                ->toArray();
                        })
                        ->visible(fn () => auth()->user()?->hasRole('socio')) // solo para SOCIO
                        ->required(fn () => auth()->user()?->hasRole('socio'))
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set) {
                            if ($state) {
                                $sede = Sede::find($state);
                                $set('idsede', $state); // guardamos en el hidden original
                                $set('nombre_sede', $sede?->Name_Sede ?? '');
                            } else {
                                $set('idsede', null);
                                $set('nombre_sede', '');
                            }
                        })
                        ->extraAttributes(['class' => 'text-lg font-bold']),
                    // ====== FIN SELECT DE SEDES ======

                    Forms\Components\TextInput::make('nombre_asesor')
                        ->label('Nombre Asesor')
                        ->disabled()
                        ->dehydrated(false)
                        ->extraAttributes(['class' => 'text-lg font-bold']),

                    Forms\Components\TextInput::make('nombre_sede')
                        ->label('Sede')
                        ->disabled()
                        ->dehydrated()
                        ->extraAttributes(['class' => 'text-lg font-bold']),

                     Hidden::make('ID_Asesor')->dehydrated(true),
                    Hidden::make('idsede')->dehydrated(true),
                    Hidden::make('ID_Socio')->dehydrated(false),

                    Select::make('id_tipo_credito')
                        ->label('Origen')
                        ->relationship('tipoCredito', 'Tipo')
                        ->disabled()
                        ->dehydrated(false),
                ]),
            ])
            ->disableItemCreation()
            ->disableItemDeletion(),
            ]),


                        Step::make('Datos del Equipo')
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
                                            ->reactive()
                                            ->afterStateUpdated(function (Set $set) {
                                                $set('idmodelo', null);
                                            })
                                            ->extraAttributes(['class' => 'text-lg font-bold']),
                                        Select::make('idmodelo')
                                            ->label('Modelo del Dispositivo')
                                            ->required()
                                            ->options(function (Get $get) {
                                                $marcaId = $get('id_marca');
                                                if ($marcaId) {
                                                    return ZModelo::where('idmarca', $marcaId)
                                                        ->whereNotNull('name_modelo')
                                                        ->pluck('name_modelo', 'idmodelo');
                                                }
                                                return [];
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->extraAttributes(['class' => 'text-lg font-bold']),
                                        Select::make('idgarantia')
                                            ->label('Garantía')
                                            ->required()
                                            ->options(ZGarantia::all()->pluck('garantia', 'idgarantia'))
                                            ->searchable()
                                            ->preload()
                                            ->extraAttributes(['class' => 'text-lg font-bold']),
                                        Forms\Components\TextInput::make('imei')
                                            ->label('IMEI')
                                            ->required()
                                            ->maxLength(15)
                                            ->validationMessages(['max_length' => 'Máximo 15 dígitos permitidos.'])
                                            ->extraAttributes(['class' => 'text-lg font-bold'])
                                            ->extraInputAttributes([
                                                'maxlength' => '15',
                                                'onInput' => 'this.value = this.value.toUpperCase()',
                                            ]),
                                        Forms\Components\TextInput::make('nombre_producto')
                                            ->label('Nombre del producto')
                                            ->required()
                                            ->disabled()
                                            ->default('N/A')
                                            ->dehydrated(false)
                                            ->extraInputAttributes(['onInput' => 'this.value = this.value.toUpperCase()']),
                                    ]),
                                ])  ->deletable(false)   // 👈 oculta el botón de eliminar
                                    ->addable(false)     // 👈 opcional: oculta el botón de agregar
                                    ->reorderable(false) // 👈 opcional: oculta el handle de arrastrar
                                    ->cloneable(false), // 👈 opcional: oculta clonar

                            Repeater::make('dispositivosPago')
                                ->relationship()
                                ->schema([
                                    Grid::make(2)->schema([
                                        DatePicker::make('fecha_pc')
                                            ->label('Fecha Primer Cuota')
                                            ->required()
                                            ->displayFormat('d/m/Y')
                                            ->native(false)
                                            ->format('Y-m-d')
                                            ->minDate(now()),
                                        Select::make('idpago')
                                            ->label('Periodo de Pago')
                                            ->required()
                                            ->options(ZPago::all()->pluck('periodo_pago', 'idpago'))
                                            ->searchable()
                                            ->preload()
                                            ->extraAttributes(['class' => 'text-lg font-bold']),
                                      TextInput::make('cuota_inicial')
                                            ->label('Cuota inicial')
                                            ->required()
                                            ->prefix('$') // símbolo de pesos solo visual
                                            // Mostrar con puntos al cargar/editar
                                            ->formatStateUsing(function ($state) {
                                                if ($state === null || $state === '') {
                                                    return $state;
                                                }
                                                $digits = preg_replace('/\D+/', '', (string) $state);
                                                return $digits === '' ? '' : number_format((int) $digits, 0, ',', '.');
                                            })
                                            // Guardar como entero (sin separadores)
                                            ->dehydrateStateUsing(function (string $state): int {
                                                $cleanedState = preg_replace('/[^0-9]/', '', $state);
                                                $intValue = (int) $cleanedState;
                                                Log::info('Dehydrating cuota_inicial', [
                                                    'original_state' => $state,
                                                    'cleaned_state'  => $cleanedState,
                                                    'int_value'      => $intValue,
                                                ]);
                                                return $intValue;
                                            })
                                            // Validación en servidor (Laravel) usando el valor limpio
                                            ->rules([
                                                'required',
                                               
                                            ])
                                            ->validationAttribute('cuota inicial')
                                            // Frontend: permitir solo dígitos y formatear con puntos al escribir
                                            ->extraInputAttributes([
                                                'inputmode' => 'numeric',
                                                'oninput'   => "
                                                    const digits = this.value.replace(/[^0-9]/g,'');
                                                    this.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                                ",
                                            ]),

                                            
                                            Forms\Components\TextInput::make('num_cuotas')
                                            ->numeric()
                                            ->extraAttributes(['class' => 'text-lg font-bold']),

                                        //Select::make('idcuotas')
                                            //->label('Número de Cuotas')
                                            //->required()
                                           // ->options(Zcuotas::all()->pluck('num_cuotas', 'idcuotas'))
                                            //->searchable(),
                                          


                                       
                                        TextInput::make('valor_cuotas')
                                            ->label('Valor de cuotas')
                                            ->required()
                                            ->prefix('$') // símbolo de pesos solo visual
                                            // Mostrar con puntos al cargar/editar
                                            ->formatStateUsing(function ($state) {
                                                if ($state === null || $state === '') {
                                                    return $state;
                                                }
                                                $digits = preg_replace('/\D+/', '', (string) $state);
                                                return $digits === '' ? '' : number_format((int) $digits, 0, ',', '.');
                                            })
                                            // Guardar como entero (sin puntos)
                                            ->dehydrateStateUsing(function (string $state): int {
                                                $cleanedState = preg_replace('/[^0-9]/', '', $state);
                                                $intValue = (int) $cleanedState;
                                                Log::info('Dehydrating valor_cuotas', [
                                                    'original_state' => $state,
                                                    'cleaned_state'  => $cleanedState,
                                                    'int_value'      => $intValue,
                                                ]);
                                                return $intValue;
                                            })
                                            // Validación en servidor (Laravel) con el valor limpio
                                            ->rules([
                                                'required',
                                               
                                            ])
                                            ->validationAttribute('valor de cuotas')
                                            // Frontend: permitir solo dígitos y formatear con puntos
                                            ->extraInputAttributes([
                                                'inputmode' => 'numeric',
                                                'oninput'   => "
                                                    const digits = this.value.replace(/[^0-9]/g,'');
                                                    this.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                                ",
                                            ]),
                                                                            ]),
                                ])  ->deletable(false)   // 👈 oculta el botón de eliminar
                                    ->addable(false)     // 👈 opcional: oculta el botón de agregar
                                    ->reorderable(false) // 👈 opcional: oculta el handle de arrastrar
                                    ->cloneable(false), // 👈 opcional: oculta clonar

                            Select::make('ID_PDV_agente')
                                ->label('Punto de Venta')
                                ->options(ZPdvAgenteDistritec::pluck('PDV_agente', 'ID_PDV_agente'))
                                ->default(116)
                                ->disabled()
                                ->dehydrateStateUsing(fn ($state) => null)
                                ->extraAttributes(['class' => 'text-lg font-bold']),
                       ]),

                      
                        
                        ])
                ->columnSpanFull(),
                ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id_cliente')
                    ->label('ID Cliente')
                    ->sortable(),

                Tables\Columns\TextColumn::make('CanalVentafd.canal')
                    ->label('Canal de venta')
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->hidden(false)
                    ->getStateUsing(function ($record) {
                        $tipoVenId = $record->ID_Canal_venta;
                        $canalfd = \App\Models\CanalVentafd::find($tipoVenId);
                        
                        \Illuminate\Support\Facades\Log::info('Debug canal Direct Find - ID Cliente: ' . $record->id_cliente . ', ID_Identificacion_Cliente: ' . ($tipoVenId ?? 'NULL') . ', TipoDocumento Direct Find Object: ' . json_encode($canalfd));

                        if ($canalfd) {
                            return $canalfd->canal ?? 'N/A';
                        } else {
                            $canalRelacion = $record->CanalVentafd;
                            \Illuminate\Support\Facades\Log::info('Debug canal Relation - ID Cliente: ' . $record->id_cliente . ', TipoDocumento Relation Object: ' . json_encode($canalRelacion));
                            return 'N/A';
                        }
                    }),
    
                Tables\Columns\TextColumn::make('tipoDocumento.desc_identificacion')
                    ->label('Tipo Documento')
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->hidden(false)
                    ->getStateUsing(function ($record) {
                        $tipoDocId = $record->ID_Identificacion_Cliente;
                        $tipoDocumentoEncontrado = \App\Models\TipoDocumento::find($tipoDocId);
                        
                        \Illuminate\Support\Facades\Log::info('Debug Tipo Documento Direct Find - ID Cliente: ' . $record->id_cliente . ', ID_Identificacion_Cliente: ' . ($tipoDocId ?? 'NULL') . ', TipoDocumento Direct Find Object: ' . json_encode($tipoDocumentoEncontrado));

                        if ($tipoDocumentoEncontrado) {
                            return $tipoDocumentoEncontrado->desc_identificacion ?? 'N/A';
                        } else {
                            $tipoDocumentoRelacion = $record->tipoDocumento;
                            \Illuminate\Support\Facades\Log::info('Debug Tipo Documento Relation - ID Cliente: ' . $record->id_cliente . ', TipoDocumento Relation Object: ' . json_encode($tipoDocumentoRelacion));
                            return 'N/A';
                        }
                    }),
    
                Tables\Columns\TextColumn::make('tipoCredito.Tipo')
                    ->label('Tipo de Crédito')
                    ->sortable()
                    ->searchable(),
    
                Tables\Columns\TextColumn::make('gestion.gestorDistritec.Nombre_gestor')
                    ->label('Nombre Auxiliar')
                    ->sortable()
                    ->searchable(),
    
                Tables\Columns\TextColumn::make('fecha_registro')
                    ->label('Fecha Registro')
                    ->date(),
                    IconColumn::make('chat')
                    ->getStateUsing(fn ($record) => true)
                    ->icon('heroicon-o-chat-bubble-left')
                    ->color('blue')
                    ->action(
                        Tables\Actions\Action::make('chat')
                            ->modalContent(fn (Cliente $record) => view('filament.chat-modal', [
                                'clientId' => $record->id_cliente,
                            ]))
                            ->modalHeading(' ')
                            ->modalWidth('sm')
                            // 1️⃣ Asegúrate de que esté activado (por defecto es true):
                            ->modalCloseButton(true)
                            // 2️⃣ Oculta los botones de footer (si no los quieres):
                            ->modalSubmitAction(false)
                            ->modalCancelAction(false)
                            ->stickyModalHeader()
                            ->stickyModalFooter()
                    )
                    ->tooltip('Abrir chat')
                    ->alignCenter()
                    ->size(IconColumnSize::Large)
                    ->extraAttributes(fn (Cliente $record) => [
                        'class'   => '!text-blue-500 hover:!text-blue-700 cursor-pointer',
                        'style'   => 'min-width: 2.5rem;',
                        // Al hacer click llamas a tu helper global que dispara el Livewire modal persistente:
                      'data-client-id'=> $record->id_cliente,  
                    ])
                    ->sortable(false), // Deshabilitar ordenamiento

    
                Tables\Columns\TextColumn::make('hora')
                    ->label('Hora'),
    
                Tables\Columns\TextColumn::make('cedula')
                    ->label('Cédula')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->hidden(false)
                    ->getStateUsing(function ($record): ?string {
                        $cedula = $record->cedula;
                        \Illuminate\Support\Facades\Log::info('Debug Cedula - ID Cliente: ' . $record->id_cliente . ', Cedula: ' . ($cedula ?? 'NULL'));
                        return $cedula;
                    }),

               // Tables\Columns\TextColumn::make('token.token')
                   // ->label('Token')
                   // ->sortable()
                  //  ->searchable(),


                    
           TextColumn::make('token.authentication_token')
                ->label('Estado Token')
                ->formatStateUsing(fn ($state) => match ($state) {
                    1 => 'Pendiente',
                    2 => 'Confirmado',
                    3 => 'Enviado SMS',
                    4 => 'Enviado Email',
                    5 => 'Enviado WhatsApp',
                    default => 'Sin generar',
                })
                ->sortable(),

            IconColumn::make('ver_token')
                ->label('Gestionar Token')              // sin texto
                ->getStateUsing(fn ($record) => true)
                ->icon('heroicon-o-key') // icono de llave
                ->color('primary')
                ->tooltip('Gestionar Token')
                ->url(fn (Cliente $record) => GestionClienteResource::getUrl(
                    'token',
                    ['record' => $record->getKey()],
                ))
                ->openUrlInNewTab(false)
                ->alignCenter()
                ->size('lg'),
    
                Tables\Columns\BadgeColumn::make('persona.estado')
                    ->label('Estado Crédito')
                    ->colors([
                        'success' => 'aprobado',
                        'danger' => 'no aprobado',
                    ])
                    ->formatStateUsing(fn (string $state) => strtoupper($state)),
    
                Tables\Columns\TextColumn::make('persona.comentarios')
                    ->label('Comentarios'),


          IconColumn::make('documentacion')
            ->label('Documentación')
            ->getStateUsing(fn (Cliente $record) => true)
            ->icon('heroicon-o-document-text')
            ->color('success')
            ->tooltip('Ver/Editar Documentos')
            ->alignCenter()
            ->size(IconColumnSize::Large)
            ->sortable(false)
            ->action(
                Tables\Actions\Action::make('documentacion')
                    ->modalHeading('Documentación Cliente')
                    ->modalWidth('7xl')
                    ->modalContent(fn (Cliente $record) => view(
                        'filament.modals.documentation-modal-wrapper',
                        [
                            'cliente'  => $record,
                            'imagenes' => Imagenes::firstOrNew(['id_cliente' => $record->id_cliente]),
                        ]
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalCloseButton(true)
                    ->stickyModalHeader()
            ),




            ])
            ->actions([])
            ->headerActions([
                 // Tables\Actions\CreateAction::make('create_modal_cliente')
                 //    ->label('Crear Cliente')
                 //    ->modal(Pages\CreateClienteModal::class)
                 //    ->modalSubmitActionLabel('Crear Cliente')
                 //    ->modalHeading('Crear Nuevo Cliente'),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGestionClientes::route('/'),
            'create' => Pages\CreateGestionCliente::route('/create'),
            'gestion-convenios' => Pages\GestionConvenios::route('/gestion-convenios'),
            'gestion-agentes' => Pages\GestionAgentes::route('/gestion-agentes'),
            'create-cliente-modal' => Pages\CreateClienteModal::route('/create-cliente-modal'),
             // Nuevas páginas:
              // Aquí registras tus páginas personalizadas:
            'firma'  =>  Pages\FirmaGestionCliente::route('/{record}/firma'),
            'token'  =>  Pages\TokenGestionCliente::route('/{record}/token'),
            
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Log::info('clientesNombreCompleto:', $data['clientesNombreCompleto'] ?? []);
        if (!empty($data['clientesNombreCompleto']) && count($data['clientesNombreCompleto']) > 1) {
            $data['clientesNombreCompleto'] = [$data['clientesNombreCompleto'][0]];
        }
        return $data;
    }

    public static function getDepartamentoIdPorNombre($nombre)
    {
        Log::info('getDepartamentoIdPorNombre - Input Name:', ['name' => $nombre]);
        $id = ZDepartamentos::where('name_departamento', $nombre)->value('id');
        Log::info('getDepartamentoIdPorNombre - Result ID:', ['id' => $id]);
        return $id;
    }

    public static function getMunicipioIdPorNombre($nombre)
    {
        Log::info('getMunicipioIdPorNombre - Input Name:', ['name' => $nombre]);
        $id = ZMunicipios::where('name_municipio', $nombre)->value('id');
        Log::info('getMunicipioIdPorNombre - Result ID:', ['id' => $id]);
        return $id;
    }

    public static function mapDescripcionToTipoDocumento($descripcion)
    {
        return match (strtoupper($descripcion)) {
            'CÉDULA DE CIUDADANÍA' => 'CC',
            'TARJETA DE IDENTIDAD' => 'TI',
            'CÉDULA DE EXTRANJERÍA' => 'CE',
            'PASAPORTE' => 'PA',
            'REGISTRO CIVIL' => 'RC',
            'NIT' => 'NIT',
            default => null,
        };
    }

    public static function mapTipoDocumentoToCodigo($tipo)
    {
        return match ($tipo) {
            'CC' => '13',
            'TI' => '12',
            'CE' => '22',
            'PA' => '41',
            'RC' => '11',
            'NIT' => '31',
            default => '13',
        };
    }

    public static function getEloquentQuery(): Builder
    {
        $u     = auth()->user();
        $super = config('filament-shield.super_admin.name', 'super_admin');

        return parent::getEloquentQuery()
            // Solo el dueño ve sus registros; admin/super ven todo
            ->when(! $u?->hasAnyRole([$super, 'admin']), function (Builder $q) use ($u) {
                $q->where('user_id', $u->id);
            })
            ->with([
                'token',
                'gestion.gestorDistritec',
                'gestion.estadoCredito',
                'clientesNombreCompleto',
                'clientesContacto',   // (el método en el modelo es camelCase)
                'tipoDocumento',
            ]);
    }

    protected static function afterCreate(\App\Models\Cliente $record, array $data): void
    {
        // Recuperar los datos del formulario para clientesNombreCompleto
        $nombreCompletoData = $data['clientesNombreCompleto'] ?? [];
        if (!empty($nombreCompletoData)) {
            // Si es un Repeater, $nombreCompletoData será un array de arrays. Tomamos el primer elemento.
            $nombreCompletoData = is_array($nombreCompletoData[0]) ? $nombreCompletoData[0] : $nombreCompletoData;

            $clienteNombreCompleto = $record->clientesNombreCompleto()->create($nombreCompletoData);
            
            // Actualizar el cliente principal con el ID_Cliente_Nombre
            $record->ID_Cliente_Nombre = $clienteNombreCompleto->ID_Cliente_Nombre;
            $record->save();
            \Illuminate\Support\Facades\Log::info('Registro ClientesNombreCompleto creado y Cliente actualizado en afterCreate (GestionClienteResource).', ['data' => $nombreCompletoData, 'ID_Cliente_Nombre_saved' => $record->ID_Cliente_Nombre]);
        }

        // Los datos de clientesContacto se manejan por Filament con ->relationship() si se usa Section, 
        // pero si se necesita lógica adicional después de la creación, se manejaría aquí también.
        // Dado que el problema es solo con clientesNombreCompleto, nos enfocamos en eso por ahora.

        \Illuminate\Support\Facades\Log::info('AfterCreate de GestionClienteResource ejecutado.');
    }

    public static function getMunicipioIdPorCodigo($codigo)
    {
        return \App\Models\ZMunicipios::where('codigo_api', $codigo)->value('id');
    }




public static function getWidgets(): array
{
    return []; // nada aquí
}



    public static function getDepartamentoIdPorCodigoCiudad($codigoCiudad)
    {
        // Ejemplo: "8001" => "08" (los dos primeros dígitos)
        $codigoDepartamento = substr($codigoCiudad, 0, 2);
        return \App\Models\ZDepartamentos::where('codigo_api', $codigoDepartamento)->value('id');
    }
}