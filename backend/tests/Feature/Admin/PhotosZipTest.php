<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Exports;
use App\Filament\Pages\Gallery;
use App\Models\DataExport;
use App\Models\Photo;
use App\Models\Project;
use App\Models\Record;
use App\Models\User;
use App\Services\Export\ZipWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;
use ZipArchive;

class PhotosZipTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private User $admin;

    private User $nuno;

    private Project $sv;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = $this->admin();
        $this->actingAs($this->admin);
        $this->nuno = $this->technician(['name' => 'Nuno']);
        $this->sv = $this->saoVicente([$this->nuno]);
    }

    /** Registo com N fotografias enviadas; o conteúdo de cada ficheiro é o seu código, para conferir no ZIP. */
    private function recordWithPhotos(Project $project, string $code, int $photos = 1, bool $stored = true): Record
    {
        $record = Record::create([
            'uuid' => (string) Str::uuid7(), 'project_id' => $project->id, 'user_id' => $this->nuno->id, 'code' => $code,
            'form_version_id' => $project->current_form_version_id, 'client_created_at' => '2026-10-06 09:00:00',
            'latitude' => 38.5714, 'longitude' => -7.9135,
        ]);

        for ($i = 1; $i <= $photos; $i++) {
            $uuid = (string) Str::uuid7();
            $key = Photo::storageKeyFor($project, $record, $uuid);
            if ($stored) {
                Storage::disk('local')->put($key, "foto {$code}-{$i}");
            }
            Photo::create([
                'uuid' => $uuid, 'project_id' => $project->id, 'record_id' => $record->id, 'user_id' => $this->nuno->id,
                'storage_key' => $key, 'position' => $i, 'uploaded_at' => now(), 'mime_type' => 'image/jpeg',
                'captured_at' => "2026-10-06 09:0{$i}:00",
            ])->forceFill(['number' => $i])->save();
        }

        return $record;
    }

    /** @return array{names: list<string>, zip: ZipArchive} */
    private function openZip(DataExport $export): array
    {
        $this->assertSame(DataExport::READY, $export->status);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($export->path)));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }

        return ['names' => $names, 'zip' => $zip];
    }

    public function test_project_photos_zip_has_every_photo_in_one_folder_plus_csv(): void
    {
        $this->recordWithPhotos($this->sv, 'SV-2026-000001', photos: 2);
        $this->recordWithPhotos($this->sv, 'SV-2026-000002');
        $this->recordWithPhotos($this->sv, 'SV-2026-000003')->delete(); // apagado: fica de fora

        Livewire::test(Gallery::class)
            ->assertActionVisible('downloadAllPhotos')
            ->assertActionHidden('downloadProjectPhotos')
            ->call('openProject', $this->sv->uuid)
            ->assertActionHidden('downloadAllPhotos')
            ->callAction('downloadProjectPhotos')
            ->assertNotified('ZIP das fotografias adicionado à fila');

        $export = DataExport::sole(); // fila "sync" nos testes: o worker já correu
        $this->assertSame(3, $export->records);
        $this->assertStringStartsWith('geotrack-fotografias-sao-vicente', $export->file_name);
        ['names' => $names, 'zip' => $zip] = $this->openZip($export);

        $this->assertSame(['SV-2026-000001-1.jpg', 'SV-2026-000001-2.jpg', 'SV-2026-000002-1.jpg', 'fotografias.csv'], $names);
        $this->assertSame('foto SV-2026-000001-2', $zip->getFromName('SV-2026-000001-2.jpg'));

        $csv = $zip->getFromName('fotografias.csv');
        $this->assertStringStartsWith("\u{FEFF}ficheiro;fotografia;registo;projeto;tecnico;data_hora;latitude;longitude;no_zip", $csv);
        $this->assertStringContainsString('SV-2026-000001-2.jpg;SV-2026-000001-2;SV-2026-000001;', $csv);
        $this->assertStringContainsString(';Nuno;"06/10/2026 10:02";38,5714;-7,9135;Sim', $csv); // hora de Lisboa
        $zip->close();

        // aparece em Exportações e no sino, contado em fotografias
        Livewire::test(Exports::class)->assertSee('3 fotografias')->assertSee('Descarregar');
        $this->assertStringContainsString('3 fotografias (ZIP)', $this->admin->notifications()->first()->data['body']);
        $this->get($export->downloadUrl())->assertOk()->assertDownload($export->file_name);
    }

    public function test_all_projects_zip_and_missing_files_are_listed_in_the_csv(): void
    {
        $other = $this->saoVicente([$this->nuno], ['name' => 'Montemor', 'code_prefix' => 'MN']);
        $this->recordWithPhotos($this->sv, 'SV-2026-000001');
        $this->recordWithPhotos($other, 'MN-2026-000001');
        $this->recordWithPhotos($other, 'MN-2026-000002', stored: false); // ficheiro em falta no armazenamento

        Livewire::test(Gallery::class)->callAction('downloadAllPhotos');

        $export = DataExport::sole();
        $this->assertSame('Fotografias · todos os projetos', $export->label);
        $this->assertSame(2, $export->records);
        ['names' => $names, 'zip' => $zip] = $this->openZip($export);

        $this->assertSame(['MN-2026-000001-1.jpg', 'SV-2026-000001-1.jpg', 'fotografias.csv'], $names);
        $this->assertStringContainsString('MN-2026-000002-1.jpg;MN-2026-000002-1;MN-2026-000002;Montemor;', $zip->getFromName('fotografias.csv'));
        $this->assertStringContainsString('Não (ficheiro em falta no armazenamento)', $zip->getFromName('fotografias.csv'));
        $zip->close();
    }

    public function test_zip64_archives_open_in_standard_readers(): void
    {
        // ZIP64 só entra acima de 4 GB / 65 535 ficheiros; aqui força-se desde o início para o confirmar
        $path = tempnam(sys_get_temp_dir(), 'gtt');
        $writer = new ZipWriter($path, zip64From: 0);
        $writer->addFromString('a.jpg', 'primeira');
        $writer->addFromString('b.jpg', str_repeat('x', 70000));
        $writer->close();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CHECKCONS));
        $this->assertSame(2, $zip->numFiles);
        $this->assertSame('primeira', $zip->getFromName('a.jpg'));
        $this->assertSame(70000, strlen($zip->getFromName('b.jpg')));
        $zip->close();
        @unlink($path);
    }
}
