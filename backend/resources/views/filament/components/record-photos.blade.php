@php
    /** @var \App\Models\Record $record */
    $record = $getRecord();
    $photos = $record->photos()->get()->each->setRelation('record', $record);
    $tz = config('geotrack.display_timezone');
@endphp

@if ($photos->isEmpty())
    <p style="font-size:.875rem;opacity:.7">Sem fotografias.</p>
@else
    <div x-data="{ open: null }"
         style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.75rem">
        @foreach ($photos as $photo)
            @php
                $url = $photo->temporaryUrl();
                $code = $photo->code($record->code);
            @endphp
            <figure style="margin:0;overflow:hidden;border-radius:.5rem;border:1px solid rgba(127,127,127,.25)">
                @if ($url)
                    <button type="button" style="display:block;width:100%;padding:0;border:0;background:none;cursor:zoom-in"
                            x-on:click="open = @js(['url' => $url, 'code' => $code, 'download' => $photo->stableUrl(download: true)])">
                        <img src="{{ $url }}" alt="Fotografia {{ $code }}" loading="lazy"
                             style="display:block;width:100%;aspect-ratio:3/4;object-fit:cover">
                    </button>
                @else
                    <div style="display:flex;aspect-ratio:3/4;align-items:center;justify-content:center;padding:.75rem;text-align:center;font-size:.75rem;opacity:.7;background:rgba(127,127,127,.08)">
                        Ainda não recebida do telemóvel
                    </div>
                @endif
                <figcaption style="padding:.3rem .5rem;display:flex;flex-direction:column;gap:.1rem">
                    <span style="font-size:.8125rem;font-weight:600;font-variant-numeric:tabular-nums">{{ $code }}</span>
                    <span style="font-size:.75rem;opacity:.7">{{ $photo->is_primary ? 'Principal · ' : '' }}{{ $photo->captured_at?->timezone($tz)->format('d/m/Y H:i') }}</span>
                </figcaption>
            </figure>
        @endforeach

        <template x-if="open">
            <div x-on:click.self="open = null" x-on:keydown.escape.window="open = null"
                 style="position:fixed;inset:0;z-index:60;display:flex;flex-direction:column;gap:.75rem;align-items:center;justify-content:center;padding:1rem;background:rgba(0,0,0,.88);color:#fff">
                <img :src="open.url" :alt="'Fotografia ' + open.code" x-on:click="open = null" style="max-width:100%;max-height:calc(100% - 5rem);border-radius:.25rem;cursor:zoom-out">
                <div style="display:flex;gap:1rem;align-items:center">
                    <span x-text="open.code" style="font-weight:700;font-variant-numeric:tabular-nums"></span>
                    <a :href="open.download" style="color:#fff;font-weight:600;font-size:.875rem;background:#0D806B;padding:.4rem .85rem;border-radius:.5rem;text-decoration:none">Descarregar</a>
                </div>
            </div>
        </template>
    </div>
@endif
