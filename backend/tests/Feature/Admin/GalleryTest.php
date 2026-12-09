<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Gallery;
use App\Models\Photo;
use App\Models\Project;
use App\Models\Record;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private Project $project;

    private User $nuno;

    private User $marcelo;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs($this->admin());
        $this->nuno = $this->technician(['name' => 'Nuno']);
        $this->marcelo = $this->technician(['name' => 'Marcelo']);
        $this->project = $this->saoVicente([$this->nuno, $this->marcelo]);
    }

    /** Registo com N fotografias já enviadas (ficheiro JPEG real no disco). */
    private function recordWithPhotos(User $user, string $code, string $createdAt, int $photos = 1, array $attrs = []): Record
    {
        $record = Record::create([
            'uuid' => (string) Str::uuid7(), 'project_id' => $this->project->id, 'user_id' => $user->id, 'code' => $code,
            'form_version_id' => $this->project->current_form_version_id, 'client_created_at' => $createdAt,
        ] + $attrs);

        for ($i = 0; $i < $photos; $i++) {
            $uuid = (string) Str::uuid7();
            $key = Photo::storageKeyFor($this->project, $record, $uuid);
            $img = imagecreatetruecolor(1200, 900);
            ob_start();
            imagejpeg($img);
            Storage::disk('local')->put($key, ob_get_clean());
            Photo::create([
                'uuid' => $uuid, 'project_id' => $this->project->id, 'record_id' => $record->id, 'user_id' => $user->id,
                'storage_key' => $key, 'position' => $i, 'uploaded_at' => now(), 'mime_type' => 'image/jpeg',
            ]);
        }

        return $record;
    }

    private function codes($component): array
    {
        return collect($component->instance()->photos()->items())->pluck('code')->all();
    }

    public function test_lists_every_uploaded_photo_captioned_with_its_record_code(): void
    {
        $this->recordWithPhotos($this->nuno, 'SV-2026-000001', '2026-10-06 09:00:00', photos: 2);
        $this->recordWithPhotos($this->marcelo, 'SV-2026-000002', '2026-10-06 10:00:00');
        $deleted = $this->recordWithPhotos($this->marcelo, 'SV-2026-000003', '2026-10-06 11:00:00');
        $deleted->delete();
        Photo::create(['uuid' => (string) Str::uuid7(), 'project_id' => $this->project->id, 'record_id' => $deleted->id,
            'user_id' => $this->nuno->id, 'position' => 1]); // ainda sem ficheiro

        $page = Livewire::test(Gallery::class)
            ->assertOk()
            ->assertDontSeeHtml('SV-2026-000001') // primeiro os cartões dos projetos
            ->call('openProject', $this->project->uuid)
            ->assertSee($this->project->name)
            ->assertSee('3 fotografias')
            ->assertSee('2 registos')
            ->assertSeeHtml('SV-2026-000001');

        // a mesma legenda aparece em todas as fotos do mesmo registo
        $this->assertSame(['SV-2026-000002', 'SV-2026-000001', 'SV-2026-000001'], $this->codes($page));
    }

    public function test_filters_and_sorting(): void
    {
        $this->recordWithPhotos($this->nuno, 'SV-2026-000001', '2026-10-05 09:00:00');
        $this->recordWithPhotos($this->marcelo, 'SV-2026-000002', '2026-10-06 10:00:00');
        $this->recordWithPhotos($this->marcelo, 'SV-2026-000010', '2026-10-07 10:00:00');

        $page = Livewire::test(Gallery::class);
        $this->assertSame(['SV-2026-000010', 'SV-2026-000002', 'SV-2026-000001'], $this->codes($page));

        $page->set('sort', 'codigo');
        $this->assertSame(['SV-2026-000001', 'SV-2026-000002', 'SV-2026-000010'], $this->codes($page));

        $page->set('technician', $this->marcelo->uuid);
        $this->assertSame(['SV-2026-000002', 'SV-2026-000010'], $this->codes($page));

        $page->set('from', '2026-10-07');
        $this->assertSame(['SV-2026-000010'], $this->codes($page));

        $page->call('clearFilters')->set('code', '2026-0000');
        $this->assertSame(['SV-2026-000010', 'SV-2026-000002', 'SV-2026-000001'], $this->codes($page));
        $page->set('code', '0002');
        $this->assertSame(['SV-2026-000002'], $this->codes($page));

        $page->set('project', $this->saoVicente([], ['name' => 'Outro'])->uuid)->assertSee('Nenhuma fotografia com estes filtros');
    }

    public function test_project_cards_use_the_latest_photo_or_the_logo_and_skip_drafts(): void
    {
        $this->recordWithPhotos($this->nuno, 'SV-2026-000001', '2026-10-05 09:00:00');
        $this->recordWithPhotos($this->nuno, 'SV-2026-000002', '2026-10-07 09:00:00', photos: 2);
        $latest = Photo::whereHas('record', fn ($q) => $q->where('code', 'SV-2026-000002'))->orderBy('position')->first();

        $empty = $this->saoVicente([], ['name' => 'Projeto sem fotos']);
        $empty->update(['status' => 'active']);
        $draft = $this->saoVicente([], ['name' => 'Projeto em rascunho']);
        $draft->update(['status' => 'draft']);
        $archived = $this->saoVicente([], ['name' => 'Projeto arquivado']);
        $archived->forceFill(['status' => 'completed', 'archived_at' => now()])->save();

        $page = Livewire::test(Gallery::class);
        $cards = collect($page->instance()->projectCards())->keyBy('name');

        $this->assertFalse($cards->has('Projeto em rascunho'));
        $this->assertSame('Projeto arquivado', $cards->keys()->last()); // arquivados no fim

        $sv = $cards[$this->project->name];
        $this->assertSame([3, 2, '07/10/2026'], [$sv['photos'], $sv['records'], $sv['last']]);
        $this->assertContains($sv['cover'], Photo::where('record_id', $latest->record_id)->get()->map->stableUrl(thumb: true)->all());

        $this->assertNull($cards['Projeto sem fotos']['cover']);
        $page->assertSee('Projeto sem fotos')->assertSee('Ainda sem fotografias')->assertSeeHtml('images/geotrack-mark.svg')
            ->assertDontSee('Projeto em rascunho');

        $page->call('openProject', $this->project->uuid)->assertSee('SV-2026-000002')
            ->call('backToProjects')->assertSet('project', '')->assertSee('Projeto sem fotos');
    }

    public function test_thumbnail_is_created_once_and_served_small(): void
    {
        $this->recordWithPhotos($this->nuno, 'SV-2026-000001', '2026-10-06 09:00:00');
        $photo = Photo::firstOrFail();

        $this->get($photo->stableUrl(thumb: true))->assertOk();

        $photo->refresh();
        $this->assertNotNull($photo->thumb_key);
        [$w, $h] = getimagesizefromstring(Storage::disk('local')->get($photo->thumb_key));
        $this->assertSame([480, 360], [$w, $h]);

        // o original continua intacto
        [$w] = getimagesizefromstring(Storage::disk('local')->get($photo->storage_key));
        $this->assertSame(1200, $w);
    }
}
