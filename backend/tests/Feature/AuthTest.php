<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_user_can_register_with_a_hashed_password_and_basic_role(): void
    {
        $response = $this->postJson('/api/register', $this->registrationData([
            'role' => 'admin',
            'name' => 'Pretend Administrator',
        ]));

        $response->assertCreated()
            ->assertJsonPath('user.name', 'Ana Pérez')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonMissingPath('user.password');

        $user = User::where('email', 'ana@example.test')->firstOrFail();
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_registration_rejects_duplicate_email_and_invalid_data(): void
    {
        User::factory()->create(['email' => 'ana@example.test']);

        $this->postJson('/api/register', $this->registrationData())
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/register', $this->registrationData([
            'email' => 'no-es-correo',
            'password' => '123',
            'password_confirmation' => 'otro',
            'first_name' => '',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'email', 'password']);
    }

    public function test_login_rejects_incorrect_password_and_accepts_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'ana@example.test',
            'password' => Hash::make('password123'),
        ]);

        $this->postJson('/api/login', ['email' => 'ana@example.test', 'password' => 'wrong-pass'])
            ->assertUnprocessable();

        $this->postJson('/api/login', ['email' => 'ana@example.test', 'password' => 'password123'])
            ->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email', 'role']]);
    }

    public function test_user_endpoint_requires_authentication_and_logout_revokes_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->get('/api/user')->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()->assertJsonPath('user.id', $user->id);

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_web_session_can_be_restored_and_logged_out(): void
    {
        User::factory()->create([
            'email' => 'ana@example.test',
            'password' => Hash::make('password123'),
        ]);

        $this->withHeader('Origin', 'http://localhost:8081')
            ->withHeader('X-Client-Type', 'web')
            ->postJson('/api/login', ['email' => 'ana@example.test', 'password' => 'password123'])
            ->assertOk();

        $this->withHeader('Origin', 'http://localhost:8081')
            ->getJson('/api/user')->assertOk();

        $this->withHeader('Origin', 'http://localhost:8081')
            ->withHeader('X-Client-Type', 'web')
            ->postJson('/api/logout')->assertOk();

        app('auth')->forgetGuards();
        $this->withHeader('Origin', 'http://localhost:8081')
            ->getJson('/api/user')->assertUnauthorized();
    }
}
