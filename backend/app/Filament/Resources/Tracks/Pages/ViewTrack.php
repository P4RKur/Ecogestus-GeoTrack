<?php

namespace App\Filament\Resources\Tracks\Pages;

use App\Filament\Resources\Tracks\TrackResource;
use App\Models\Track;
use Filament\Resources\Pages\ViewRecord;

class ViewTrack extends ViewRecord
{
    protected static string $resource = TrackResource::class;

    public function getTitle(): string
    {
        /** @var Track $t */
        $t = $this->record;

        return 'Percurso de '.$t->user->name.' · '.$t->started_at->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i');
    }
}
