<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Chat & AI": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class ChatAi extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Chat & AI';

    protected static ?string $clusterBreadcrumb = 'Chat & AI';

    protected static string|\UnitEnum|null $navigationGroup = 'Konten & layanan';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'chat-ai';
}
