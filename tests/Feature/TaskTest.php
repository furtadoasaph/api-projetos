<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_tarefa_com_categoria(): void
    {
        $user = User::factory()->create();
        $projeto = $user->projects()->create(['title' => 'TCC']);
        $categoria = Category::create(['description' => 'Estudo']);
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$projeto->id}/tasks", [
            'title' => 'Escrever introdução',
            'priority' => 'alta',
            'category_ids' => [$categoria->id],
        ])->assertStatus(201)->assertJsonPath('categories.0.description', 'Estudo');

        $this->assertDatabaseHas('tasks', ['title' => 'Escrever introdução', 'project_id' => $projeto->id]);
        $this->assertDatabaseHas('category_task', ['category_id' => $categoria->id]);
    }

    public function test_status_invalido_e_recusado(): void
    {
        $user = User::factory()->create();
        $projeto = $user->projects()->create(['title' => 'TCC']);
        Sanctum::actingAs($user);

        $this->postJson("/api/projects/{$projeto->id}/tasks", [
            'title' => 'X',
            'status' => 'inventado',
        ])->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_usuario_nao_cria_tarefa_em_projeto_de_outro(): void
    {
        $maria = User::factory()->create();
        $joao = User::factory()->create();
        $projeto = $maria->projects()->create(['title' => 'Da Maria']);

        Sanctum::actingAs($joao);

        $this->postJson("/api/projects/{$projeto->id}/tasks", ['title' => 'Intruso'])
            ->assertStatus(403);
    }

    public function test_atualiza_status_da_tarefa(): void
    {
        $user = User::factory()->create();
        $projeto = $user->projects()->create(['title' => 'TCC']);
        $tarefa = $projeto->tasks()->create(['title' => 'Escrever']);
        Sanctum::actingAs($user);

        $this->putJson("/api/tasks/{$tarefa->id}", ['status' => 'em_andamento'])
            ->assertOk()
            ->assertJsonPath('status', 'em_andamento');
    }

    public function test_apaga_tarefa(): void
    {
        $user = User::factory()->create();
        $projeto = $user->projects()->create(['title' => 'TCC']);
        $tarefa = $projeto->tasks()->create(['title' => 'Escrever']);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/tasks/{$tarefa->id}")->assertStatus(204);
        $this->assertDatabaseMissing('tasks', ['id' => $tarefa->id]);
    }
}