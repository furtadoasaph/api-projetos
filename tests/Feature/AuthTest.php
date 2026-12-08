<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_pode_se_cadastrar(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Maria',
            'email' => 'maria@email.com',
            'password' => '12345678',
        ])->assertStatus(201)->assertJsonStructure(['user', 'token']);
    }

    public function test_cadastro_recusa_email_repetido(): void
    {
        User::factory()->create(['email' => 'maria@email.com']);

        $this->postJson('/api/register', [
            'name' => 'Maria',
            'email' => 'maria@email.com',
            'password' => '12345678',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_login_com_dados_corretos(): void
    {
        User::factory()->create(['email' => 'maria@email.com', 'password' => '12345678']);

        $this->postJson('/api/login', [
            'email' => 'maria@email.com',
            'password' => '12345678',
        ])->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_login_com_senha_errada(): void
    {
        User::factory()->create(['email' => 'maria@email.com', 'password' => '12345678']);

        $this->postJson('/api/login', [
            'email' => 'maria@email.com',
            'password' => 'errada',
        ])->assertStatus(401);
    }
}