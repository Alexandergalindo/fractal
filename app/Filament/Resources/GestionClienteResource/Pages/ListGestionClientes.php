<?php

namespace App\Filament\Resources\GestionClienteResource\Pages;

use App\Filament\Resources\GestionClienteResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Redirect;
use App\Repositories\Interfaces\TercerosRepositoryInterface;
use Filament\Notifications\Notification;
use Exception;
use App\Models\Cliente;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\GestionClienteResource\Widgets\GestionClienteStats;

use Filament\Forms\Components\Hidden;


class ListGestionClientes extends ListRecords
{
    protected static string $resource = GestionClienteResource::class;

      // Agrega el listener para que se refresque el componente al recibir el evento
     protected $listeners = ['echo:gestion-clientes,.ClienteUpdated' => '$refresh'];

   protected function getHeaderActions(): array
{
    return [
        Action::make('buscarPorCedula')
            ->label('Referenciar')
            ->modalHeading('Buscar Cliente por Cédula')
            ->form([
                // Visible solo si NO es asesor_agente
                Select::make('tipo_busqueda')
                    ->label('Tipo de Búsqueda')
                    ->required()
                    ->options([
                        'plataforma' => 'Plataforma',
                        'convenios'  => 'Convenios',
                        'agentes'    => 'Agentes',
                    ])
                    ->visible(fn () => ! auth()->user()?->hasRole('asesor_agente')),

                // Para asesor_agente, forzamos el valor "agentes"
                Hidden::make('tipo_busqueda')
                    ->default('agentes')
                    ->visible(fn () => auth()->user()?->hasRole('asesor_agente')),

                Select::make('id_tipo_documento')
                    ->label('Tipo de Documento')
                    ->required()
                    ->options(\App\Models\TipoDocumento::pluck('desc_identificacion', 'ID_Identificacion_Tributaria')->toArray())
                    ->searchable()
                    ->preload(),

                TextInput::make('cedula')
                    ->label('Cédula')
                    ->required()
                    ->numeric()
                    ->minLength(5)
                    ->maxLength(15),
            ])
            ->action(function (array $data) {
                try {
                    // Enforzar "agentes" para el rol asesor_agente
                    $esAgente = auth()->user()?->hasRole('asesor_agente');
                    if ($esAgente) {
                        $data['tipo_busqueda'] = 'agentes';
                    }

                    /** @var TercerosRepositoryInterface $apiRepository */
                    $apiRepository = app(TercerosRepositoryInterface::class);

                    $tipoDoc = $data['id_tipo_documento'] ?? 'CC';
                    $codigoTipoDoc = match ($tipoDoc) {
                        'CC' => '13', // Cédula de Ciudadanía
                        'TI' => '12', // Tarjeta de Identidad
                        'CE' => '22', // Cédula de Extranjería
                        'PA' => '41', // Pasaporte
                        'RC' => '11', // Registro Civil
                        'NIT' => '31', // NIT
                        default => '13',
                    };

                    Log::info('ListGestionClientes - Modal Action Data:', [
                        'tipo_documento' => $data['id_tipo_documento'] ?? null,
                        'cedula' => $data['cedula'] ?? null,
                        'codigo_tipo_doc' => $codigoTipoDoc,
                        'tipo_busqueda' => $data['tipo_busqueda'] ?? null,
                        'rol_asesor_agente' => $esAgente,
                    ]);

                    $tercero = $apiRepository->buscarPorCedula($data['cedula'], $codigoTipoDoc);

                    Log::info('Resultado buscarPorCedula en modal:', ['tercero' => $tercero]);

                    // Seguridad extra: si llega "convenios" para asesor_agente, deniega
                    if ($esAgente && ($data['tipo_busqueda'] ?? null) !== 'agentes') {
                        Notification::make()
                            ->title('No autorizado')
                            ->danger()
                            ->send();
                        return;
                    }

                    if (in_array($data['tipo_busqueda'], ['convenios', 'agentes'])) {
                        if ($tercero) {
                            $url = $data['tipo_busqueda'] === 'agentes'
                                ? '/admin/gestion-clientes/gestion-agentes?cedula=' . $data['cedula'] . '&tipoDocumento=' . $codigoTipoDoc
                                : '/admin/gestion-clientes/gestion-convenios?cedula=' . $data['cedula'] . '&tipoDocumento=' . $codigoTipoDoc;

                            session(['convenio_buscado_data' => $tercero]);
                            session(['convenio_buscado_tipo_documento' => $tipoDoc]);

                            return Redirect::to($url);
                        } else {
                            Notification::make()
                                ->title('No se encontró al Cliente')
                                ->warning()
                                ->send();

                            return Redirect::to(GestionClienteResource::getUrl('create-cliente-modal', [
                                'cedula' => $data['cedula'],
                                'tipoDocumento' => $codigoTipoDoc,
                                'tipoBusqueda'  => $data['tipo_busqueda'] ?? 'plataforma',
                            ]));
                        }
                    }

                    // Búsqueda "plataforma" (tu lógica existente)
                    if ($tercero) {
                        session(['cliente_buscado_data' => $tercero]);
                        session(['cliente_buscado_tipo_documento' => $tipoDoc]);

                        Notification::make()
                            ->title('Cliente encontrado, EXITOSAMENTE')
                            ->success()
                            ->send();

                        return Redirect::to(GestionClienteResource::getUrl('create'));
                    } else {
                        Notification::make()
                            ->title('No se encontraron datos para esta cédula')
                            ->warning()
                            ->send();

                        return Redirect::to(GestionClienteResource::getUrl('create-cliente-modal', [
                            'cedula' => $data['cedula'],
                            'tipoDocumento' => $codigoTipoDoc,
                        ]));
                    }
                } catch (Exception $e) {
                    Notification::make()
                        ->title('Error al consultar los datos')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    Log::error('Error al consultar datos de terceros desde modal', [
                        'exception' => $e,
                        'message' => $e->getMessage(),
                        'cedula' => $data['cedula'] ?? 'N/A',
                    ]);
                }
            }),
    ];
}


    protected function getTableQuery(): Builder
    {
        return parent::getTableQuery()->with(['tipoCredito', 'tipoDocumento']);
    }

    protected function getTableActions(): array
    {
        return [
            \Filament\Tables\Actions\EditAction::make()
                ->url(fn ($record) => $this->getEditUrlByTipoCredito($record)),
        ];
    }



    protected function getHeaderWidgets(): array
{
    return [
        GestionClienteStats::class,
        // GestionClienteTrend7d::class,
        // GestionClientePorOrigen::class,
    ];
}

    protected function getEditUrlByTipoCredito($record)
    {
        switch ($record->ID_tipo_credito ?? $record->id_tipo_credito ?? null) {
            case 1:
                return \App\Filament\Resources\GestionClienteResource::getUrl('edit-modal', ['record' => $record->id_cliente ?? $record->id]);
            case 2:
                return \App\Filament\Resources\GestionClienteResource::getUrl('edit-convenio', ['record' => $record->id_cliente ?? $record->id]);
            case 3:
                return \App\Filament\Resources\GestionClienteResource::getUrl('edit-agente', ['record' => $record->id_cliente ?? $record->id]);
            default:
                return \App\Filament\Resources\GestionClienteResource::getUrl('edit-modal', ['record' => $record->id_cliente ?? $record->id]);
        }
    }



}
