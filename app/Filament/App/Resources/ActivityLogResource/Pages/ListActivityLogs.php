<?php

namespace App\Filament\App\Resources\ActivityLogResource\Pages;

use App\Filament\App\Resources\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;
}
