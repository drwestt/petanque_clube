<?php

namespace App\Filament\App\Resources\AncienMemberResource\Pages;

use App\Filament\App\Resources\AncienMemberResource;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\View\View;

class ManageAncienMembers extends ManageRecords
{
    protected static string $resource = AncienMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getHeader(): ?View
    {
        return view('filament.app.resources.ancien-member.header');
    }
}
