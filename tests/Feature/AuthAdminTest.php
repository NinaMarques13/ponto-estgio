<?php

namespace Tests\Feature;

use App\Domains\Admins\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Testa login com credenciais corretas
     *
     * @return void
     */
    public function test_admin_pode_fazer_login_com_credenciais_validas()
    {
        $admin = Admin::factory()->create([
            'email' => 'admin@teste.com',
            'password' => Hash::make('senha123'),
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'login' => 'admin@teste.com',
            'password' => 'senha123',
        ]);

        $this->assertAuthenticatedAs($admin, 'admin');
        
        // Verifica se redireciona para eventos ou dashboard
        // O LoginController atualmente redireciona para redirect()->intended(route('cadastro')) ou eventos
        // Se intended estiver vazio, o default_redirect_route era modificado na sessao. 
        // Apenas checamos se houve redirecionamento de sucesso.
        $response->assertStatus(302);
    }

    public function test_login_nao_redireciona_para_cadastro_de_admins_apos_autenticacao()
    {
        $superAdmin = Admin::factory()->create([
            'level' => 1,
            'email' => 'superadmin@teste.com',
            'password' => Hash::make('senha123'),
        ]);

        $this->get(route('admin.register'))->assertRedirect(route('admin.login'));

        $response = $this->post(route('admin.login.submit'), [
            'login' => $superAdmin->email,
            'password' => 'senha123',
        ]);

        $response->assertRedirect(route('cadastro'));
    }

    /**
     * Testa login com CPF correto (caso o Admin suporte login por CPF/usuário no futuro)
     * e credenciais inválidas.
     *
     * @return void
     */
    public function test_admin_nao_pode_fazer_login_com_senha_invalida()
    {
        $admin = Admin::factory()->create([
            'email' => 'admin@teste.com',
            'password' => Hash::make('senha123'),
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'login' => 'admin@teste.com',
            'password' => 'senha_errada',
        ]);

        $this->assertGuest('admin');
        $response->assertSessionHasErrors('login'); // o LoginController joga erro no campo 'login' ou genericamente
    }

    /**
     * Testa logout do admin
     *
     * @return void
     */
    public function test_admin_pode_fazer_logout()
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->assertAuthenticatedAs($admin, 'admin');

        $response = $this->post(route('admin.logout'));

        $this->assertGuest('admin');
        $response->assertRedirect('/'); // redireciona para a página inicial
    }

    /**
     * Testa que SuperAdmin pode cadastrar novo admin enviando CPF com máscara e impede duplicidade.
     */
    public function test_superadmin_cadastra_admin_sanitizando_cpf_e_bloqueia_duplicado()
    {
        $superAdmin = Admin::factory()->create(['level' => 1]);

        $response = $this->actingAs($superAdmin, 'admin')->post(route('admin.register.submit'), [
            'nome' => 'Novo Admin Teste',
            'cpf' => '111.222.333-44',
            'email' => 'novoadmin@teste.com',
            'password' => 'senha123',
            'password_confirmation' => 'senha123',
        ]);

        $response->assertRedirect(route('cadastro'));
        $this->assertDatabaseHas('admins', [
            'cpf' => '11122233344',
            'email' => 'novoadmin@teste.com',
        ]);

        // Tentativa duplicada com formatação diferente deve ser barrada pela validação
        $duplicado = $this->actingAs($superAdmin, 'admin')->post(route('admin.register.submit'), [
            'nome' => 'Outro Admin',
            'cpf' => '11122233344',
            'email' => 'outro@teste.com',
            'password' => 'senha123',
            'password_confirmation' => 'senha123',
        ]);

        $duplicado->assertSessionHasErrors('cpf');
    }
}
