<?php

namespace App\Services\Export;

use App\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** O que exportar (pontos 21–22 do caderno de requisitos). */
final class ExportRequest
{
    public const FORMATS = ['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV (.csv)', 'geojson' => 'GeoJSON (.geojson)'];

    /**
     * @param  Collection<int, Project>  $projects
     * @param  bool  $labels  true: texto legível ("Via pública", "Sim"); false: códigos internos ("via_publica", 1)
     */
    public function __construct(
        public readonly Collection $projects,
        public readonly string $format = 'xlsx',
        public readonly ?Carbon $from = null,
        public readonly ?Carbon $until = null,
        public readonly ?int $userId = null,
        public readonly bool $labels = true,
    ) {
        if (! array_key_exists($format, self::FORMATS)) {
            throw new \InvalidArgumentException("Formato desconhecido: {$format}");
        }
    }

    public function isMultiProject(): bool
    {
        return $this->projects->count() > 1;
    }

    public function fileName(): string
    {
        $base = $this->isMultiProject()
            ? 'geotrack-'.$this->projects->count().'-projetos'
            : 'geotrack-'.str($this->projects->first()->name)->ascii()->slug();

        return $base.'-'.now()->format('Ymd-Hi').'.'.$this->format;
    }
}
