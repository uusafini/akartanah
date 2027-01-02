<?php

namespace App\Filament\Resources\QuickReplies\Pages;

use App\Filament\Resources\QuickReplies\QuickReplyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateQuickReply extends CreateRecord
{
    protected static string $resource = QuickReplyResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
