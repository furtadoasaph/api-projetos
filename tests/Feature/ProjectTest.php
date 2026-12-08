<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_sem_token_nao_acessa_projetos(): void
    {
        $this->getJson('/api/projects')->assertStatus(401);
    }

    public function test_usuario_cria_projeto(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/projects', ['title' => 'TCC'])
            ->assertStatus(201)
            ->assertJsonPath('title', 'TCC');

        $this->assertDatabaseHas('projects', ['title' => 'TCC', 'user_id' => $user->id]);
    }

    public function test_titulo_do_projeto_e_obrigatorio(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/projects', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_usuario_lista_somente_os_proprios_projetos(): void
    {
        $maria = User::factory()->create();
        $joao = User::factory()->create();
        $maria->projects()->create(['title' => 'Da Maria']);
        $joao->projects()->create(['title' => 'Do Joao']);

        Sanctum::actingAs($maria);

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Da Maria');
    }

    public function test_usuario_nao_acessa_projeto_de_outro(): void
    {
        $maria = User::factory()->create();
        $joao = User::factory()->create();
        $projeto = $maria->projects()->create(['title' => 'Da Maria']);

        Sanctum::actingAs($joao);

        $this->getJson("/api/projects/{$projeto->id}")->assertStatus(403);
        $this->deleteJson("/api/projects/{$projeto->id}")->assertStatus(403);
    }

    public function test_usuario_edita_e_apaga_o_proprio_projeto(): void
    {
        $user = User::factory()->create();
        $projeto = $user->projects()->create(['title' => 'TCC']);
        Sanctum::actingAs($user);

        $this->putJson("/api/projects/{$projeto->id}", ['title' => 'TCC revisado'])
            ->assertOk()
            ->assertJsonPath('title', 'TCC revisado');

        $this->deleteJson("/api/projects/{$projeto->id}")->assertStatus(204);
        $this->assertDatabaseMissing('projects', ['id' => $projeto->id]);
    }
}