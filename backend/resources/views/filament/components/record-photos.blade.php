@php
    /** @var \App\Models\Record $record */
    $record = $getRecord();
    $photos = $record->photos()->get();
@endphp

@if ($photos->isEmpty())
    <p style="font-size:.875rem;opacity:.7">Sem fotografias.</p>
@else
    <div x-data="{ open: null }"
         style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.75rem">
        @foreach ($photos as $photo)
            @php $url = $photo->temporaryUrl(); @endphp
            <figure style="margin:0;overflow:hidden;border-radius:.5rem;border:1px solid rgba(127,127,127,.25)">
                @if ($url)
                    <button type="button" style="display:block;width:100%;padding:0;border:0;background:none;cursor:zoom-in"
                            x-on:click="open = @js($url)">
                        <img src="{{ $url }}" alt="Fotografia {{ $loop->iteration }}" loading="lazy"
                             style="display:block;width:100%;aspect-ratio:3/4;object-fit:cover">
                    </button>
                @else
                    <div style="display:flex;aspect-ratio:3/4;align-items:center;justify-content:center;padding:.75rem;text-align:center;font-size:.75rem;opacity:.7;background:rgba(127,127,127,.08)">
                        Ainda não recebida do telemóvel
                    </div>
                @endif
                <figcaption style="padding:.25rem .5rem;font-size:.75rem;opacity:.7">
                    {{ $photo->is_primary ? 'Principal · ' : '' }}{{ $photo->captured_at?->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i') }}
                </figcaption>
            </figure>
        @endforeach

        <template x-if="open">
            <div x-on:click="open = null" x-on:keydown.escape.window="open = null"
                 style="position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(0,0,0,.88);cursor:zoom-out">
                <img :src="open" alt="Fotografia ampliada" style="max-width:100%;max-height:100%;border-radius:.25rem">
            </div>
        </template>
    </div>
@endif
