<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectBudgetResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_returns_successful_response(): void
    {
        $this->get('/')->assertSuccessful();
    }

    public function test_buildcost_routes_require_authentication(): void
    {
        $this->getJson('/api/projects')->assertUnauthorized();
        $this->postJson('/api/projects')->assertUnauthorized();
    }

    public function test_authenticated_user_can_manage_projects(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $project = $this->postJson('/api/projects', [
            'code' => 'PRJ-001',
            'name' => 'Remodelación de oficinas',
            'start_date' => '2026-12-01',
            'end_date' => '2027-03-31',
            'total_budget' => 85000,
        ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'PRJ-001')
            ->assertJsonPath('data.status', 'PLANNING')
            ->assertJsonPath('data.total_budget', 85000)
            ->json('data.id');

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonPath('data.0.id', $project);

        $this->getJson("/api/projects/{$project}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Remodelación de oficinas');

        $this->patchJson("/api/projects/{$project}", [
            'status' => 'ACTIVE',
            'total_budget' => 90000,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'ACTIVE')
            ->assertJsonPath('data.total_budget', 90000);

        $this->deleteJson("/api/projects/{$project}")->assertNoContent();
        $this->assertDatabaseMissing('projects', ['id' => $project]);
    }

    public function test_project_validation_rejects_duplicate_codes_and_invalid_dates(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Project::create([
            'code' => 'PRJ-001',
            'name' => 'Existing project',
            'start_date' => '2026-12-01',
        ]);

        $this->postJson('/api/projects', [
            'code' => 'PRJ-001',
            'name' => 'Duplicate project',
            'start_date' => '2026-12-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->postJson('/api/projects', [
            'name' => 'Invalid dates',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-09',
        ])->assertUnprocessable()->assertJsonValidationErrors('end_date');
    }

    public function test_budget_items_are_validated_scoped_and_deleted_with_their_project(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $project = Project::create([
            'code' => 'PRJ-001',
            'name' => 'Office renovation',
            'start_date' => '2026-12-01',
        ]);
        $otherProject = Project::create([
            'code' => 'PRJ-002',
            'name' => 'Warehouse',
            'start_date' => '2026-12-01',
        ]);

        $itemId = $this->postJson("/api/projects/{$project->id}/budget-items", [
            'code' => 'MAT-001',
            'name' => 'Construction materials',
            'allocated_amount' => 1250.50,
        ])
            ->assertCreated()
            ->assertJsonPath('data.allocated_amount', 1250.5)
            ->json('data.id');

        $this->getJson("/api/projects/{$project->id}/budget-items")
            ->assertOk()
            ->assertJsonPath('data.0.id', $itemId);

        $this->patchJson("/api/projects/{$project->id}/budget-items/{$itemId}", [
            'allocated_amount' => 1500,
        ])
            ->assertOk()
            ->assertJsonPath('data.allocated_amount', 1500);

        $this->getJson("/api/projects/{$otherProject->id}/budget-items/{$itemId}")
            ->assertNotFound();

        $this->postJson("/api/projects/{$project->id}/budget-items", [
            'code' => 'MAT-001',
            'name' => 'Duplicate item code',
            'allocated_amount' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->deleteJson("/api/projects/{$project->id}")->assertNoContent();
        $this->assertDatabaseMissing('budget_items', ['id' => $itemId]);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('projects', ['id' => $otherProject->id]);
    }

    public function test_registration_login_and_logout_issue_and_revoke_tokens(): void
    {
        $this->postJson('/api/register', [
            'name' => 'BuildCost User',
            'email' => 'buildcost@example.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])
            ->assertCreated()
            ->assertJsonPath('user.email', 'buildcost@example.test')
            ->assertJsonStructure(['user', 'token']);

        $user = User::where('email', 'buildcost@example.test')->firstOrFail();
        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'strong-password',
        ])
            ->assertOk()
            ->assertJsonStructure(['user', 'token'])
            ->json('token');

        $this->withToken($token)->getJson('/api/user')->assertOk();
        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Sesión cerrada correctamente.');

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_demo_seeder_can_run_repeatedly(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('projects', 2);
        $this->assertDatabaseCount('budget_items', 5);
        $this->assertDatabaseHas('users', ['email' => 'demo@buildcost.test']);
        $this->assertDatabaseHas('projects', ['code' => 'BC-2026-001']);
        $this->assertDatabaseHas('budget_items', ['code' => 'MAT-001']);
    }
}
