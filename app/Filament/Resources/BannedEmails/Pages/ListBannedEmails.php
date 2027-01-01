<?php

namespace App\Filament\Resources\BannedEmails\Pages;

use App\Filament\Resources\BannedEmails\BannedEmailResource;
use Filament\Resources\Pages\ListRecords;

class ListBannedEmails extends ListRecords
{
    protected static string $resource = BannedEmailResource::class;
}
