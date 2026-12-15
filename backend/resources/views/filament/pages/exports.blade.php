@php
    $recent = $this->getRecentExports();
    $older = $this->getOlderExports();
    $tz = config('geotrack.display_timezone');
    $pending = $recent->contains(fn ($e) => $e->isPending());
@endphp

<x-filament-panels::page>
    <x-filament::section>
        <div class="geo-export-intro">
            <div>
                <p class="geo-export-intro-title">Exportar registos para Excel, CSV ou GeoJSON</p>
                <p class="geo-export-intro-text">
                    O ficheiro é preparado em segundo plano: pode continuar a trabalhar e recebe um aviso no sino quando
                    estiver pronto. Fica disponível para descarregar durante {{ \App\Models\DataExport::KEEP_DAYS }} dias.
                    Com vários projetos, cada linha indica o projeto de origem (<code>project_id</code> e <code>project_name</code>).
                </p>
            </div>
            {{ $this->exportAction }}
        </div>
    </x-filament::section>

    <div @if ($pending) wire:poll.5s @endif>
        <x-filament::section heading="Exportações recentes">
            @if ($recent->isEmpty() && $older->isEmpty())
                <p class="geo-muted">Ainda não houve exportações.</p>
            @else
                <div class="geo-export-list">
                    @foreach ($recent as $e)
                        <div class="geo-export-row">
                            <div class="geo-export-file">
                                <span class="geo-export-format">{{ strtoupper($e->format) }}</span>
                                <div>
                                    <strong>{{ $e->label }}</strong>
                                    <small>
                                        {{ $e->created_at->timezone($tz)->format('d/m/Y H:i') }} · {{ $e->user?->name ?? '—' }}
                                        @if ($e->records !== null) · {{ number_format($e->records, 0, ',', '.') }} {{ $e->countUnit() }} @endif
                                        @if ($e->status === \App\Models\DataExport::READY && $e->expires_at)
                                            · até {{ $e->expires_at->timezone($tz)->format('d/m') }}
                                        @endif
                                    </small>
                                    @if ($e->status === \App\Models\DataExport::FAILED && $e->error)
                                        <small class="geo-export-error">{{ $e->error }}</small>
                                    @endif
                                </div>
                            </div>
                            <div class="geo-export-actions">
                                <x-filament::badge :color="$e->statusColor()">{{ $e->statusLabel() }}</x-filament::badge>
                                @if ($e->isDownloadable())
                                    <x-filament::button tag="a" :href="$e->downloadUrl()" size="sm" icon="heroicon-o-arrow-down-tray">
                                        Descarregar
                                    </x-filament::button>
                                @elseif ($e->isPending())
                                    <x-filament::loading-indicator class="h-5 w-5 text-gray-400" />
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @foreach ($older as $log)
                        <div class="geo-export-row">
                            <div class="geo-export-file">
                                <span class="geo-export-format">{{ strtoupper($log->changes['format'] ?? '') }}</span>
                                <div>
                                    <strong>
                                        {{ $log->project?->name ?? '—' }}
                                        @if (($log->changes['projects'] ?? 1) > 1)
                                            <span class="geo-muted">(+{{ $log->changes['projects'] - 1 }} projetos)</span>
                                        @endif
                                    </strong>
                                    <small>
                                        {{ $log->created_at->timezone($tz)->format('d/m/Y H:i') }} · {{ $log->user?->name ?? '—' }}
                                        · {{ number_format($log->changes['records'] ?? 0, 0, ',', '.') }} registos
                                    </small>
                                </div>
                            </div>
                            <div class="geo-export-actions">
                                <x-filament::badge color="gray">Descarregado na altura</x-filament::badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
