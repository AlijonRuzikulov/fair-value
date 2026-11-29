<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Keeps the token of a tunnel made in the company's own Cloudflare account (Networking → Tunnels),
 * so that "php artisan share" (LINK-OCHISH.bat) opens the address set there, the same every time.
 * Windows: CLOUDFLARE-ULASH.bat. The token stays in this computer's .env.
 */
class ShareToken extends Command
{
    protected $signature = 'share:token
        {token? : The command Cloudflare shows for Windows, or the token alone}
        {--url= : The address set in Cloudflare, for example ish.example.uz}
        {--forget : Back to a new trycloudflare.com link each time}';

    protected $description = 'Open the link through your own Cloudflare tunnel';

    public function handle(): int
    {
        // Read in its window by the person at the computer: in Latin letters, as the sign-in page.
        app()->setLocale('uz');

        if ($this->option('forget')) {
            $this->writeEnv(['CLOUDFLARE_TUNNEL_TOKEN' => null, 'SHARE_URL' => null]);
            $this->info(__('Removed: LINK-OCHISH.bat gives a new link each time again.'));

            return self::SUCCESS;
        }

        $token = self::token((string) ($this->argument('token')
            ?? $this->ask(__('Paste the command Cloudflare shows for Windows (right click) and press Enter'))));
        if ($token === null) {
            $this->error(__('There is no tunnel token in it. In Cloudflare: Networking → Tunnels → your tunnel → Windows → copy the command.'));

            return self::FAILURE;
        }

        $url = self::address((string) ($this->option('url')
            ?? $this->ask(__('The address you set in Cloudflare, for example ish.example.uz (Enter: skip)'), '')));

        $this->writeEnv(['CLOUDFLARE_TUNNEL_TOKEN' => $token, 'SHARE_URL' => $url]);
        $this->info(__('Saved. LINK-OCHISH.bat now opens your Cloudflare tunnel.'));
        if ($url !== null) {
            $this->line(__('The address, always the same:').' '.$url);
        }

        return self::SUCCESS;
    }

    /** The tunnel token in what was pasted: base64 of {"a": account, "t": tunnel, "s": secret}. */
    public static function token(string $text): ?string
    {
        preg_match_all('~eyJ[A-Za-z0-9+/_=-]{20,}~', $text, $found);
        foreach ($found[0] as $candidate) {
            $json = json_decode((string) base64_decode(strtr($candidate, '-_', '+/'), true), true);
            if (is_array($json) && isset($json['a'], $json['t'], $json['s'])) {
                return $candidate;
            }
        }

        return null;
    }

    /** https:// and the host name alone, whatever was typed around it; null for nothing or not an address. */
    public static function address(string $text): ?string
    {
        $host = mb_strtolower(trim(preg_replace('~^[a-z]+://~i', '', trim($text))));
        $host = explode('/', $host)[0];

        return preg_match('~^([a-z0-9-]+\.)+[a-z]{2,}$~', $host) ? 'https://'.$host : null;
    }

    /** @param array<string, string|null> $values null removes the line */
    private function writeEnv(array $values): void
    {
        $path = app()->environmentFilePath();
        $content = is_file($path) ? (string) file_get_contents($path) : '';

        foreach ($values as $key => $value) {
            $content = preg_replace('~^'.preg_quote($key, '~').'=.*(\r?\n|$)~m', '', $content);
            if ($value !== null) {
                $content = rtrim($content, "\r\n")."\n{$key}={$value}\n";
            }
        }

        file_put_contents($path, $content);
    }
}
