<?php

namespace Tests\Feature;

use App\Exceptions\ProjectRuleException;
use App\Models\Record;
use App\Services\Records\RecordEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class RecordEditorTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function recordWithConflict(): array
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]]);

        $record = Record::firstOrFail();
        $admin = $this->admin();
        app(RecordEditor::class)->updateAnswers($record, ['localidade' => 'Admin'] + $record->form_data, $admin);

        // tÃ©cnico, offline, ainda na versÃ£o 1
        $this->postJson('/api/v1/sync/push', ['records' => [
            array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'TÃ©cnico']]),
        ]])->assertJsonPath('results.0.status', 'conflict');

        return [$record->fresh(), $admin];
    }

    public function test_admin_edit_bumps_version_and_keeps_history(): void
    {
        [$record] = $this->recordWithConflict();

        $this->assertSame(2, $record->version);
        $this->assertSame('Admin', $record->form_data['localidade']);
        $this->assertSame(1, $record->revisions()->where('kind', 'update')->where('version', 1)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'record.updated_by_admin']);
    }

    public function test_accepting_conflict_applies_the_proposal(): void
    {
        [$record, $admin] = $this->recordWithConflict();
        $conflict = $record->pendingConflicts()->firstOrFail();

        app(RecordEditor::class)->resolveConflict($conflict, true, $admin);
        $record->refresh();

        $this->assertSame('TÃ©cnico', $record->form_data['localidade']);
        $this->assertSame(3, $record->version);
        $this->assertFalse($record->has_conflict);
        $this->assertSame('accepted', $conflict->fresh()->resolution);
    }

    public function test_rejecting_conflict_keeps_current_data(): void
    {
        [$record, $admin] = $this->recordWithConflict();

        app(RecordEditor::class)->resolveConflict($record->pendingConflicts()->firstOrFail(), false, $admin);
        $record->refresh();

        $this->assertSame('Admin', $record->form_data['localidade']);
        $this->assertSame(2, $record->version);
        $this->assertFalse($record->has_conflict);
    }

    public function test_admin_edit_over_a_newer_version_is_refused_and_keeps_the_technicians_data(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]]);
        $record = Record::firstOrFail();
        $admin = $this->admin();

        // o admin abre "Editar respostas" na versÃ£o 1; entretanto o tÃ©cnico sincroniza a versÃ£o 2
        $openedAt = $record->version;
        $this->postJson('/api/v1/sync/push', ['records' => [
            array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'TÃ©cnico']]),
        ]])->assertJsonPath('results.0.status', 'updated');

        try {
            app(RecordEditor::class)->updateAnswers($record->fresh(), ['localidade' => 'Admin'] + $record->form_data, $admin, $openedAt);
            $this->fail('A gravaÃ§Ã£o sobre uma versÃ£o antiga devia ser recusada.');
        } catch (ProjectRuleException) {
        }

        $this->assertSame('TÃ©cnico', $record->fresh()->form_data['localidade']);
        $this->assertSame(2, $record->fresh()->version);
    }

    public function test_invalid_admin_answers_are_refused(): void
    {
        [$record, $admin] = $this->recordWithConflict();

        $this->expectException(ProjectRuleException::class);
        app(RecordEditor::class)->updateAnswers($record, ['tipo_local' => 'horeca'] + $record->form_data, $admin);
    }
}
