<x-filament-panels::page>
    <x-filament::section>
        <div style="display:flex;flex-wrap:wrap;gap:1.5rem;align-items:center;justify-content:space-between">
            <div style="max-width:40rem">
                <p style="font-weight:600">Exportar registos para Excel, CSV ou GeoJSON</p>
                <p style="font-size:.875rem;opacity:.75;margin-top:.25rem">
                    Para exportar um só projeto, também pode usar o botão <strong>Exportar</strong> na página do projeto.
                    Aqui pode escolher vários projetos ou todos — nesse caso cada linha indica o projeto de origem
                    (<code>project_id</code> e <code>project_name</code>).
                </p>
            </div>
            {{ $this->exportAction }}
        </div>
    </x-filament::section>

    <x-filament::section heading="Exportações recentes">
        @php $recent = $this->getRecentExports(); @endphp
        @if ($recent->isEmpty())
            <p style="font-size:.875rem;opacity:.7">Ainda não houve exportações.</p>
        @else
            <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                <thead>
                    <tr style="text-align:left;opacity:.7">
                        <th style="padding:.4rem .5rem">Data</th>
                        <th style="padding:.4rem .5rem">Quem</th>
                        <th style="padding:.4rem .5rem">Projeto</th>
                        <th style="padding:.4rem .5rem">Formato</th>
                        <th style="padding:.4rem .5rem;text-align:right">Registos</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recent as $log)
                        <tr style="border-top:1px solid rgba(127,127,127,.2)">
                            <td style="padding:.4rem .5rem">{{ $log->created_at->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i') }}</td>
                            <td style="padding:.4rem .5rem">{{ $log->user?->name ?? '—' }}</td>
                            <td style="padding:.4rem .5rem">
                                {{ $log->project?->name ?? '—' }}
                                @if (($log->changes['projects'] ?? 1) > 1)
                                    <span style="opacity:.7">(+{{ $log->changes['projects'] - 1 }} projetos)</span>
                                @endif
                            </td>
                            <td style="padding:.4rem .5rem;text-transform:uppercase">{{ $log->changes['format'] ?? '' }}</td>
                            <td style="padding:.4rem .5rem;text-align:right">{{ number_format($log->changes['records'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-panels::page>
