<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_registro_devuelve_token_y_crea_las_columnas_iniciales(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'nombre' => 'Ada Lovelace',
            'email' => 'ada@track.test',
            'password' => 'contrasena-segura',
            'password_confirmation' => 'contrasena-segura',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['usuario' => ['id', 'nombre', 'email'], 'token'])
            ->assertJsonMissingPath('usuario.password');

        $user = User::where('email', 'ada@track.test')->firstOrFail();

        $this->assertSame(
            ['Por hacer', 'En progreso', 'Hecho'],
            $user->columns()->orderBy('orden')->pluck('nombre')->all()
        );
    }

    public function test_no_se_puede_registrar_un_correo_duplicado(): void
    {
        User::factory()->create(['email' => 'ada@track.test']);

        $this->postJson('/api/v1/register', [
            'nombre' => 'Otra Ada',
            'email' => 'ada@track.test',
            'password' => 'contrasena-segura',
            'password_confirmation' => 'contrasena-segura',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_el_login_emite_un_token_con_credenciales_validas(): void
    {
        User::factory()->create([
            'email' => 'ada@track.test',
            'password' => 'contrasena-segura',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'ada@track.test',
            'password' => 'contrasena-segura',
        ])->assertOk()->assertJsonStructure(['usuario', 'token']);
    }

    public function test_el_login_rechaza_una_contrasena_incorrecta(): void
    {
        User::factory()->create([
            'email' => 'ada@track.test',
            'password' => 'contrasena-segura',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'ada@track.test',
            'password' => 'equivocada',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_las_rutas_protegidas_rechazan_peticiones_sin_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_logout_revoca_el_token_utilizado(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Dentro de un mismo test el guard conserva el usuario ya resuelto de
        // la petición anterior; hay que descartarlo para que el segundo
        // request vuelva a validar el token contra la base de datos.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }
}
