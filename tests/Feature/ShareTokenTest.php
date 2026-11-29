<?php

namespace Tests\Feature;

use App\Console\Commands\ShareToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * A tunnel of the company's own Cloudflare account (CLOUDFLARE-ULASH.bat → share:token) gives
 * LINK-OCHISH.bat the same address every time in place of a new trycloudflare.com link.
 */
class ShareTokenTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    private function token(): string
    {
        return base64_encode(json_encode(['a' => 'f3c1d2e4b5a6978812ab34cd56ef7890', 't' => '7d9e1c2b-3a4f-4e5d-8c6b-1a2b3c4d5e6f', 's' => 'c2VjcmV0LXNlY3JldC1zZWNyZXQtc2VjcmV0']));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/fv-env-'.uniqid();
        mkdir($this->dir);
        file_put_contents($this->dir.'/.env', "APP_ENV=local\nSHARE_URL=https://old.example.uz\nADMIN_PASSWORD=admin12345\n");
        $this->app->useEnvironmentPath($this->dir);
    }

    protected function tearDown(): void
    {
        @unlink($this->dir.'/.env');
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function test_the_command_cloudflare_shows_is_kept_as_the_token(): void
    {
        $token = $this->token();

        $this->artisan('share:token')
            ->expectsQuestion('Cloudflare Windows uchun ko‘rsatgan buyruqni shu yerga qo‘ying (sichqonchaning o‘ng tugmasi) va Enter ni bosing', 'cloudflared.exe service install '.$token)
            ->expectsQuestion('Cloudflare’da yozgan manzilingiz, masalan ish.example.uz (o‘tkazib yuborish: Enter)', 'https://Ish.Fairvalue.uz/admin')
            ->expectsOutputToContain('https://ish.fairvalue.uz')
            ->assertSuccessful();

        $env = file_get_contents($this->dir.'/.env');
        $this->assertStringContainsString("CLOUDFLARE_TUNNEL_TOKEN={$token}\n", $env);
        $this->assertStringContainsString("SHARE_URL=https://ish.fairvalue.uz\n", $env);
        $this->assertSame(1, substr_count($env, 'SHARE_URL='), 'The old address is replaced.');
        $this->assertStringContainsString("APP_ENV=local\n", $env);

        $this->artisan('share:token', ['--forget' => true])->assertSuccessful();
        $env = file_get_contents($this->dir.'/.env');
        $this->assertStringNotContainsString('CLOUDFLARE_TUNNEL_TOKEN', $env);
        $this->assertStringNotContainsString('SHARE_URL', $env);
        $this->assertStringContainsString("ADMIN_PASSWORD=admin12345\n", $env);
    }

    public function test_once_set_the_first_choice_goes_back_to_the_free_link(): void
    {
        // Without a domain of one's own the lasting address never opens: running it again removes it.
        file_put_contents($this->dir.'/.env', "APP_ENV=local\nCLOUDFLARE_TUNNEL_TOKEN={$this->token()}\nSHARE_URL=https://fairvalue.uz\n");
        config(['fairvalue.share.token' => $this->token(), 'fairvalue.share.url' => 'https://fairvalue.uz']);

        $this->artisan('share:token')
            ->expectsChoice('LINK-OCHISH.bat hozir Cloudflare tunnelingizni ochadi (https://fairvalue.uz). Nima qilamiz?',
                'O‘chirish: har safar yangi bepul havola', ['O‘chirish: har safar yangi bepul havola', 'Yangi token kiritish'])
            ->expectsOutputToContain('O‘chirildi')
            ->assertSuccessful();
        $this->assertSame("APP_ENV=local\n", file_get_contents($this->dir.'/.env'));
    }

    public function test_text_without_a_tunnel_token_is_refused(): void
    {
        $this->artisan('share:token', ['token' => 'cloudflared.exe service install eyJub3QiOiJhIHR1bm5lbCB0b2tlbiJ9'])->assertFailed();
        $this->assertStringNotContainsString('CLOUDFLARE_TUNNEL_TOKEN', file_get_contents($this->dir.'/.env'));
        $this->assertNull(ShareToken::address('nothing here'));
        $this->assertSame('https://ish.example.uz', ShareToken::address(' ish.example.uz '));
    }

    public function test_the_link_opens_the_own_tunnel_with_its_token(): void
    {
        User::factory()->admin()->create(['password' => 'Yangi-parol-2026']);
        Http::preventStrayRequests();
        Http::fake(['127.0.0.1:8000/up' => Http::response('ok'), 'ish.fairvalue.uz/up' => Http::response('ok')]);
        $token = $this->token();
        // A stand-in for cloudflared: connects only when run with the token in its environment.
        $fake = tempnam(sys_get_temp_dir(), 'cloudflared');
        file_put_contents($fake, "#!/bin/sh\nif [ \"\$TUNNEL_TOKEN\" = \"{$token}\" ] && [ \"\$5\" = run ]; then echo 'INF Registered tunnel connection connIndex=0 protocol=http2' >&2;"
            ." else echo 'ERR Provided Tunnel token is not valid.' >&2; fi\n");
        chmod($fake, 0755);
        config(['fairvalue.admin.password' => 'admin12345', 'fairvalue.share.cloudflared' => $fake,
            'fairvalue.share.token' => $token, 'fairvalue.share.url' => 'https://ish.fairvalue.uz']);

        $this->artisan('share')->expectsOutputToContain('https://ish.fairvalue.uz')->doesntExpectOutputToContain('trycloudflare')->assertSuccessful();

        config(['fairvalue.share.token' => 'eyJ-wrong']);
        $this->artisan('share')->expectsOutputToContain('CLOUDFLARE-ULASH.bat')->assertFailed();
        unlink($fake);
    }
}
