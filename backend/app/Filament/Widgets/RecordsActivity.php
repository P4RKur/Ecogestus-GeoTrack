<?php

namespace App\Filament\Widgets;

use App\Models\Record;
use Carbon\CarbonPeriod;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** "Atividade de registos" do Figma: registos por dia de recolha (hora de Portugal), últimos 7 ou 30 dias. */
class RecordsActivity extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 2];

    protected ?string $heading = 'Atividade de registos';

    protected ?string $maxHeight = '260px';

    public ?string $filter = '7';

    protected function getFilters(): ?array
    {
        return ['7' => 'Últimos 7 dias', '30' => 'Últimos 30 dias'];
    }

    public function getDescription(): ?string
    {
        return 'Registos recolhidos por dia, em todos os projetos';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $tz = config('geotrack.display_timezone');
        $days = $this->filter === '30' ? 30 : 7;
        $from = now($tz)->subDays($days - 1)->startOfDay();

        $counts = Record::query()
            ->where('client_created_at', '>=', $from)
            ->selectRaw('date(client_created_at at time zone ?) as day, count(*) as total', [$tz])
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $data = [];
        foreach (CarbonPeriod::create($from, now($tz)->startOfDay()) as $day) {
            $labels[] = $days === 7
                ? ucfirst($day->locale('pt')->isoFormat('ddd'))
                : $day->format('d/m');
            $data[] = (int) ($counts[$day->toDateString()] ?? 0);
        }

        return [
            'datasets' => [[
                'label' => 'Registos',
                'data' => $data,
                'fill' => 'start',
                'tension' => 0.4,
                'borderWidth' => 2.5,
                'pointRadius' => 0,
                'pointHoverRadius' => 5,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(23, 37, 33, 0.06)' }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false } },
                },
                elements: { line: { backgroundColor: 'rgba(13, 128, 107, 0.12)' } },
            }
        JS);
    }
}
