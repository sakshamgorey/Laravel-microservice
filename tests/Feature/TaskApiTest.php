<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a user and generate an API token for authentication
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    /** @test */
    public function it_can_create_a_task()
    {
        $taskData = [
            'title' => 'Test Task',
            'description' => 'This is a test task description',
            'status' => 'pending'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->postJson('/api/tasks', $taskData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'data' => [
                        'id',
                        'title',
                        'description',
                        'status',
                        'created_at',
                        'updated_at'
                    ]
                ])
                ->assertJson([
                    'data' => [
                        'title' => 'Test Task',
                        'description' => 'This is a test task description',
                        'status' => 'pending'
                    ]
                ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Test Task',
            'description' => 'This is a test task description',
            'status' => 'pending'
        ]);
    }

    /** @test */
    public function it_can_create_a_task_with_minimal_data()
    {
        $taskData = [
            'title' => 'Minimal Task'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->postJson('/api/tasks', $taskData);

        $response->assertStatus(201)
                ->assertJson([
                    'data' => [
                        'title' => 'Minimal Task',
                        'description' => null,
                        'status' => 'pending'
                    ]
                ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_task()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->postJson('/api/tasks', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['title']);
    }

    /** @test */
    public function it_can_update_a_task()
    {
        $task = Task::create([
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'pending'
        ]);

        $updateData = [
            'title' => 'Updated Task',
            'description' => 'Updated description',
            'status' => 'in_progress'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'data' => [
                        'id' => $task->id,
                        'title' => 'Updated Task',
                        'description' => 'Updated description',
                        'status' => 'in_progress'
                    ]
                ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Task',
            'description' => 'Updated description',
            'status' => 'in_progress'
        ]);
    }

    /** @test */
    public function it_can_partially_update_a_task()
    {
        $task = Task::create([
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'pending'
        ]);

        $updateData = [
            'title' => 'Updated Title Only'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'data' => [
                        'id' => $task->id,
                        'title' => 'Updated Title Only',
                        'description' => 'Original description',
                        'status' => 'pending'
                    ]
                ]);
    }

    /** @test */
    public function it_returns_404_when_updating_nonexistent_task()
    {
        $updateData = [
            'title' => 'Updated Task'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/tasks/999', $updateData);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_delete_a_task()
    {
        $task = Task::create([
            'title' => 'Task to Delete',
            'description' => 'This task will be deleted',
            'status' => 'pending'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
                ->assertJson(['message' => 'Task deleted successfully']);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    /** @test */
    public function it_returns_404_when_deleting_nonexistent_task()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->deleteJson('/api/tasks/999');

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_task_status()
    {
        $task = Task::create([
            'title' => 'Status Update Task',
            'description' => 'Testing status update',
            'status' => 'pending'
        ]);

        $statusData = [
            'status' => 'completed'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->patchJson("/api/tasks/{$task->id}/status", $statusData);

        $response->assertStatus(200)
                ->assertJson([
                    'data' => [
                        'id' => $task->id,
                        'title' => 'Status Update Task',
                        'description' => 'Testing status update',
                        'status' => 'completed'
                    ]
                ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'completed'
        ]);
    }

    /** @test */
    public function it_validates_status_values()
    {
        $task = Task::create([
            'title' => 'Status Validation Task',
            'status' => 'pending'
        ]);

        $statusData = [
            'status' => 'invalid_status'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->patchJson("/api/tasks/{$task->id}/status", $statusData);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['status']);
    }

    /** @test */
    public function it_returns_404_when_updating_status_of_nonexistent_task()
    {
        $statusData = [
            'status' => 'completed'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->patchJson('/api/tasks/999/status', $statusData);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_list_all_tasks()
    {
        // Create multiple tasks
        Task::create(['title' => 'Task 1', 'status' => 'pending']);
        Task::create(['title' => 'Task 2', 'status' => 'in_progress']);
        Task::create(['title' => 'Task 3', 'status' => 'completed']);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->getJson('/api/tasks');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id',
                            'title',
                            'description',
                            'status',
                            'created_at',
                            'updated_at'
                        ]
                    ]
                ])
                ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function it_can_list_tasks_with_pagination()
    {
        // Create 15 tasks to test pagination
        for ($i = 1; $i <= 15; $i++) {
            Task::create(['title' => "Task {$i}", 'status' => 'pending']);
        }

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->getJson('/api/tasks?per_page=10');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'links',
                    'meta'
                ])
                ->assertJsonCount(10, 'data');
    }

    /** @test */
    public function it_can_filter_tasks_by_status()
    {
        Task::create(['title' => 'Pending Task', 'status' => 'pending']);
        Task::create(['title' => 'In Progress Task', 'status' => 'in_progress']);
        Task::create(['title' => 'Completed Task', 'status' => 'completed']);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->getJson('/api/tasks?status=completed');

        $response->assertStatus(200)
                ->assertJsonCount(1, 'data')
                ->assertJson([
                    'data' => [
                        [
                            'title' => 'Completed Task',
                            'status' => 'completed'
                        ]
                    ]
                ]);
    }

    /** @test */
    public function it_requires_authentication_for_all_endpoints()
    {
        $task = Task::create(['title' => 'Test Task', 'status' => 'pending']);

        // Test all endpoints without authentication
        $this->getJson('/api/tasks')->assertStatus(401);
        $this->postJson('/api/tasks', ['title' => 'Test'])->assertStatus(401);
        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Updated'])->assertStatus(401);
        $this->patchJson("/api/tasks/{$task->id}/status", ['status' => 'completed'])->assertStatus(401);
        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(401);
    }

    /** @test */
    public function it_returns_401_with_invalid_token()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid-token',
            'Accept' => 'application/json',
        ])->getJson('/api/tasks');

        $response->assertStatus(401);
    }
}