<x-filament-widgets::widget>
    <x-filament::section heading="Estado da operação" description="O que precisa de atenção agora" class="geo-status">
        <div class="geo-status-summary">
            <span @class(['geo-status-ring', 'geo-status-ring-ok' => $ok])>
                <x-filament::icon :icon="$ok ? 'heroicon-o-check' : 'heroicon-o-bell-alert'" class="size-6" />
            </span>
            <div>
                <b class="geo-display">{{ $summary }}</b>
                <p>{{ $ok ? 'Sem conflitos, rascunhos ou envios em atraso.' : 'Reveja os pontos assinalados abaixo.' }}</p>
            </div>
        </div>

        <ul class="geo-status-list">
            @foreach ($items as $item)
                <li>
                    <span>
                        <i @class(['geo-dot', 'geo-dot-' . $item['tone'] => $item['count'] > 0])></i>
                        {{ $item['label'] }}
                    </span>
                    @if ($item['count'] === 0)
                        <b class="geo-status-ok">Em dia</b>
                    @elseif ($item['url'])
                        <a href="{{ $item['url'] }}" class="geo-status-link">{{ number_format($item['count'], 0, ',', ' ') }} · Rever</a>
                    @else
                        <b>{{ number_format($item['count'], 0, ',', ' ') }}</b>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
