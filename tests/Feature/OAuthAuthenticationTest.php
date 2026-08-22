<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PrintJob;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use phpseclib3\Crypt\RSA;
use Tests\TestCase;

class OAuthAuthenticationTest extends TestCase
{
    private string $keyDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (glob(database_path('migrations/2026_08_22_*.php')) as $migration) {
            Artisan::call('migrate', [
                '--database' => 'mysql',
                '--path' => $migration,
                '--realpath' => true,
                '--force' => true,
            ]);
        }

        $this->keyDirectory = sys_get_temp_dir().'/printflow-passport-'.bin2hex(random_bytes(8));
        mkdir($this->keyDirectory, 0700);

        $key = RSA::createKey(2048);
        file_put_contents($this->keyDirectory.'/oauth-private.key', (string) $key);
        file_put_contents($this->keyDirectory.'/oauth-public.key', (string) $key->getPublicKey());
        chmod($this->keyDirectory.'/oauth-private.key', 0600);
        chmod($this->keyDirectory.'/oauth-public.key', 0600);
        Passport::loadKeysFrom($this->keyDirectory);

        PrintJob::query()->delete();
    }

    protected function tearDown(): void
    {
        PrintJob::query()->delete();

        foreach (['oauth_access_tokens', 'oauth_refresh_tokens', 'oauth_auth_codes', 'oauth_clients', 'users'] as $table) {
            DB::connection('mysql')->table($table)->delete();
        }

        foreach (glob($this->keyDirectory.'/*') as $file) {
            unlink($file);
        }

        rmdir($this->keyDirectory);
        Passport::$keyPath = null;

        parent::tearDown();
    }

    public function test_password_grant_issues_a_real_token_that_authorizes_the_api(): void
    {
        $password = 'Secure-Admin-2026!';
        $user = User::factory()->create(['password' => $password]);
        $client = app(ClientRepository::class)->createPasswordGrantClient(
            'PrintFlow test client',
            'users',
            true,
        );

        $this->withToken('not-a-valid-token')
            ->getJson('/api/v1/print-jobs')
            ->assertUnauthorized();

        $this->post('/oauth/token', [
            'grant_type' => 'password',
            'client_id' => $client->id,
            'client_secret' => $client->plainSecret,
            'username' => $user->email,
            'password' => 'incorrect-password',
        ], ['Accept' => 'application/json'])
            ->assertStatus(400)
            ->assertJsonPath('error', 'invalid_grant')
            ->assertJsonMissing(['access_token']);

        $tokenResponse = $this->post('/oauth/token', [
            'grant_type' => 'password',
            'client_id' => $client->id,
            'client_secret' => $client->plainSecret,
            'username' => $user->email,
            'password' => $password,
        ], ['Accept' => 'application/json']);

        $tokenResponse
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 3600)
            ->assertJsonStructure(['access_token', 'refresh_token', 'expires_in']);

        $this->withToken($tokenResponse->json('access_token'))
            ->getJson('/api/v1/print-jobs')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', '60');
    }

    public function test_admin_seeder_rejects_a_weak_default_password(): void
    {
        config(['printflow.admin' => [
            'name' => 'PrintFlow Admin',
            'email' => 'admin@printflow.test',
            'password' => 'password',
        ]]);

        $this->expectException(ValidationException::class);

        $this->seed(UserSeeder::class);
    }

    public function test_admin_seeder_hashes_a_valid_configured_password(): void
    {
        $password = 'Another-Secure-2026!';
        config(['printflow.admin' => [
            'name' => 'PrintFlow Admin',
            'email' => 'admin@printflow.test',
            'password' => $password,
        ]]);

        $this->seed(UserSeeder::class);

        $admin = User::query()->where('email', 'admin@printflow.test')->firstOrFail();

        $this->assertNotSame($password, $admin->getRawOriginal('password'));
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->assertArrayNotHasKey('password', $admin->toArray());
    }
}
