<?php

namespace Tests\Feature;

use App\Models\PrintJob;
use App\Models\User;
use Laravel\Passport\Passport;
use Tests\TestCase;

class PrintJobApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        PrintJob::query()->delete();
    }

    protected function tearDown(): void
    {
        PrintJob::query()->delete();

        parent::tearDown();
    }

    public function test_it_rejects_unauthenticated_requests(): void
    {
        $this->getJson('/api/v1/print-jobs')->assertUnauthorized();
        $this->postJson('/api/v1/print-jobs', [])->assertUnauthorized();
        $this->getJson('/api/v1/print-jobs/not-found')->assertUnauthorized();
        $this->putJson('/api/v1/print-jobs/not-found', [])->assertUnauthorized();
        $this->patchJson('/api/v1/print-jobs/not-found', [])->assertUnauthorized();
        $this->deleteJson('/api/v1/print-jobs/not-found')->assertUnauthorized();
    }

    public function test_it_rejects_write_actions_for_a_read_only_scope(): void
    {
        Passport::actingAs(User::factory()->make(), ['print-jobs:read']);

        $this->getJson('/api/v1/print-jobs')->assertOk();
        $this->postJson('/api/v1/print-jobs', [])->assertForbidden();
    }

    public function test_it_creates_and_shows_a_print_job(): void
    {
        Passport::actingAs(User::factory()->make(['id' => 501]), ['print-jobs:read', 'print-jobs:write']);

        $response = $this->postJson('/api/v1/print-jobs', [
            'name' => 'Engranaje principal',
            'description' => 'Pieza de reemplazo para el prototipo.',
            'model_filename' => 'engranaje.stl',
            'material' => 'pla',
            'color' => 'negro',
            'quantity' => 2,
            'priority' => 'high',
            'estimated_minutes' => 180,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Engranaje principal')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.quantity', 2)
            ->assertJsonPath('data.created_by', 501)
            ->assertJsonPath('data.updated_by', 501);

        $id = $response->json('data.id');

        $this->getJson("/api/v1/print-jobs/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.material', 'pla');
    }

    public function test_it_validates_creation_data(): void
    {
        Passport::actingAs(User::factory()->make(), ['print-jobs:read', 'print-jobs:write']);

        $this->postJson('/api/v1/print-jobs', [
            'name' => '',
            'model_filename' => 'documento.pdf',
            'material' => 'wood',
            'quantity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'model_filename',
                'material',
                'quantity',
            ]);
    }

    public function test_it_filters_and_paginates_print_jobs(): void
    {
        Passport::actingAs(User::factory()->make(), ['print-jobs:read', 'print-jobs:write']);

        PrintJob::create([
            'name' => 'Soporte PLA',
            'model_filename' => 'soporte.stl',
            'material' => 'pla',
            'status' => 'pending',
        ]);

        PrintJob::create([
            'name' => 'Carcasa de resina',
            'model_filename' => 'carcasa.3mf',
            'material' => 'resin',
            'status' => 'completed',
        ]);

        $this->getJson('/api/v1/print-jobs?status=pending&material=pla&search=Soporte&per_page=10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Soporte PLA')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_factory_creates_valid_mongodb_documents(): void
    {
        $jobs = PrintJob::factory()->count(3)->create();

        $this->assertCount(3, $jobs);
        $this->assertSame(3, PrintJob::query()->count());
        $this->assertContains($jobs->first()->material, ['pla', 'abs', 'petg', 'tpu', 'resin']);
    }

    public function test_it_updates_lifecycle_dates_and_deletes_a_print_job(): void
    {
        Passport::actingAs(User::factory()->make(['id' => 502]), ['print-jobs:read', 'print-jobs:write']);

        $printJob = PrintJob::create([
            'name' => 'Hélice',
            'model_filename' => 'helice.obj',
            'material' => 'petg',
        ]);

        $this->patchJson("/api/v1/print-jobs/{$printJob->id}", [
            'status' => 'printing',
        ])->assertOk()
            ->assertJsonPath('data.status', 'printing')
            ->assertJsonPath('data.updated_by', 502)
            ->assertJsonPath('data.started_at', fn ($value): bool => is_string($value));

        $this->patchJson("/api/v1/print-jobs/{$printJob->id}", [
            'status' => 'completed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.completed_at', fn ($value): bool => is_string($value));

        $this->deleteJson("/api/v1/print-jobs/{$printJob->id}")
            ->assertNoContent();

        $this->getJson("/api/v1/print-jobs/{$printJob->id}")
            ->assertNotFound();
    }
}
