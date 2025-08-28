<?php

namespace App\Filament\Resources\ClienteResource\Pages;

use App\Filament\Resources\ClienteResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListClientes extends ListRecords
{
    protected static string $resource = ClienteResource::class;

     // Agrega el listener para que se refresque el componente al recibir el evento
     protected $listeners = ['echo:cliente,.ClienteUpdated' => '$refresh'];

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

          
        ];
    }
}
