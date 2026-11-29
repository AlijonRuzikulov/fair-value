<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Process\ExecutableFinder;
use Throwable;

/**
 * Opens the system running on this computer to the internet for a while,
 * through a Cloudflare quick tunnel: a https://….trycloudflare.com link to
 * send to other people. It works while this command and the system run;
 * closing the window closes the link, and the next time the link is new.
 *
 * Refused while an account still signs in with ADMIN_PASSWORD from .env:
 * that password is printed in the instructions (and shown on the sign-in
 * page of a trial copy), so anyone with the link could sign in.
 */
class ShareLink extends Command
{
    protected $signature = 'share
        {--port=8000 : Port the system runs on (php artisan serve)}
        {--protocol=http2 : How cloudflared reaches Cloudflare: http2 (TCP, passes most networks) or quic}
        {--wait=90 : Seconds to wait for the link to open before it is given}';

    /** Seconds to wait for the connection to Cloudflare before saying what may block it. */
    private const CONNECT_SECONDS = 45;

    /** The connections of cloudflared Cloudflare has now (by connIndex): none, and the link shows "Error 1033". */
    private array $connections = [];

    private bool $lost = false;

    protected $description = 'Open the system on this computer to the internet with a temporary link';

    /** Where cloudflared is downloaded from when it is not on the computer. */
    private const DOWNLOADS = [
        'Windows' => 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe',
        'Linux' => 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64',
    ];

    public function handle(): int
    {
        // Read in its window by the person at the computer: in Latin letters, as the sign-in page.
        app()->setLocale('uz');
        $port = (int) $this->option('port');

        if ($this->initialPasswordInUse() && ! $this->replaceInitialPassword()) {
            return self::FAILURE;
        }

        if (! $this->running($port)) {
            $this->error(__('The system is not running. Start it first (ISHGA-TUSHIRISH.bat), then open the link.'));

            return self::FAILURE;
        }

        $binary = $this->cloudflared();
        if ($binary === null) {
            return self::FAILURE;
        }

        $protocol = in_array($this->option('protocol'), ['http2', 'quic', 'auto'], true) ? $this->option('protocol') : 'http2';
        $token = trim((string) config('fairvalue.share.token'));
        if ($token !== '') {
            return $this->ownTunnel($binary, $token, $protocol);
        }

        $this->line(__('Opening the link…'));
        $process = proc_open([$binary, 'tunnel', '--no-autoupdate', '--protocol', $protocol, '--url', "http://127.0.0.1:{$port}"], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
        if (! is_resource($process)) {
            $this->error(__('The link could not be opened.'));

            return self::FAILURE;
        }

        // cloudflared names the link first and connects it to Cloudflare after; the link is
        // given once the connection is registered, before that it shows "Error 1033".
        $link = null;
        $ready = false;
        $since = null;
        $warned = false;
        $last = [];
        while (($line = fgets($pipes[1])) !== false) {
            $last = array_slice([...$last, rtrim($line)], -5);
            if ($ready) {
                $this->watch($line);
            }
            if ($link === null && preg_match('~https://[a-z0-9-]+\.trycloudflare\.com~', $line, $m)) {
                $link = $m[0];
                $since = time();
                $this->line(__('Connecting the link to Cloudflare…'));
            }
            if ($link !== null && ! $ready && str_contains($line, 'Registered tunnel connection')) {
                $ready = true;
                $this->watch($line);
                // Cloudflare may still answer "Error 1033" for a moment after the connection: the link is given once it opens.
                $this->announce($link, opens: $this->opens($link));
            }
            if ($link !== null && ! $ready && ! $warned && time() - $since > self::CONNECT_SECONDS) {
                $warned = true;
                $this->blocked($last);
            }
        }
        fclose($pipes[1]);
        proc_close($process);

        if (! $ready) {
            $this->error(__('The link could not be opened.'));
            if ($link !== null && ! $warned) {
                $this->blocked($last);
            } else {
                $this->lastLines($last);
            }

            return self::FAILURE;
        }
        $this->line(__('The link is closed.'));

        return self::SUCCESS;
    }

    /**
     * The tunnel of the company's own Cloudflare account (share:token): the address set in Cloudflare,
     * the same every time. The token goes in the environment, not on the command line other programs see.
     */
    private function ownTunnel(string $binary, string $token, string $protocol): int
    {
        $this->line(__('Connecting to your Cloudflare tunnel…'));
        $process = proc_open([$binary, 'tunnel', '--no-autoupdate', '--protocol', $protocol, 'run'], [1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes, null, [...getenv(), 'TUNNEL_TOKEN' => $token]);
        if (! is_resource($process)) {
            $this->error(__('The link could not be opened.'));

            return self::FAILURE;
        }

        $ready = false;
        $last = [];
        $url = (string) config('fairvalue.share.url');
        while (($line = fgets($pipes[1])) !== false) {
            $last = array_slice([...$last, rtrim($line)], -5);
            if ($ready) {
                $this->watch($line);
            }
            if (! $ready && str_contains($line, 'Registered tunnel connection')) {
                $ready = true;
                $this->watch($line);
                $this->announce($url, lasting: true, opens: $url === '' || $this->opens($url));
            }
        }
        fclose($pipes[1]);
        proc_close($process);

        if (! $ready) {
            $this->error(__('Your Cloudflare tunnel did not connect.'));
            if (Str::contains(implode("\n", $last), ['token', 'Unauthorized', 'not valid'], ignoreCase: true)) {
                $this->line(__('The token may be wrong or the tunnel deleted: run CLOUDFLARE-ULASH.bat again with the command from Cloudflare.'));
            }
            $this->lastLines($last);

            return self::FAILURE;
        }
        $this->line(__('The link is closed.'));

        return self::SUCCESS;
    }

    /** Whether the link answers from the internet, tried for --wait seconds. */
    private function opens(string $link): bool
    {
        $this->line(__('Checking that the link opens…'));
        $until = time() + max(0, (int) $this->option('wait'));
        while (true) {
            try {
                if (Http::timeout(10)->get(rtrim($link, '/').'/up')->successful()) {
                    return true;
                }
            } catch (Throwable) {
                // Not yet.
            }
            if (time() + 3 > $until) {
                return false;
            }
            sleep(3);
        }
    }

    /**
     * After the link is given: says when Cloudflare has no connection of this computer left (the link
     * shows "Error 1033": the network dropped, the computer slept) and when one is back.
     */
    private function watch(string $line): void
    {
        $index = preg_match('~connIndex=(\d+)~', $line, $m) ? (int) $m[1] : 0;
        if (str_contains($line, 'Registered tunnel connection')) {
            $this->connections[$index] = true;
        } elseif (Str::contains($line, ['Unregistered tunnel connection', 'Serve tunnel error', 'Connection terminated', 'Lost connection'])) {
            unset($this->connections[$index]);
        } else {
            return;
        }

        if ($this->connections === [] && ! $this->lost) {
            $this->lost = true;
            $this->warn(__('The connection to Cloudflare was lost, reconnecting… Meanwhile the link shows “Error 1033”.'));
        } elseif ($this->connections !== [] && $this->lost) {
            $this->lost = false;
            $this->info(__('Connected again: the link opens.'));
        }
    }

    /** The link was named but does not connect: most often the network or an antivirus stops cloudflared. */
    private function blocked(array $last): void
    {
        $this->error(__('The link does not connect to Cloudflare: this network or an antivirus may block it. Allow cloudflared in the antivirus or try another network, for example the internet of your phone.'));
        $this->lastLines($last);
    }

    /** What cloudflared said last, for a picture of the window; without a link that does not work. */
    private function lastLines(array $last): void
    {
        foreach ($last as $text) {
            if (! str_contains($text, 'trycloudflare.com')) {
                $this->line($text);
            }
        }
    }

    /**
     * The first password of the instructions must not be open to the internet: the person at the
     * computer gives the accounts that still use it a new one here, as on the profile page.
     */
    private function replaceInitialPassword(): bool
    {
        $this->error(__('An account still signs in with the first password from the instructions. Change it before giving the link to anyone: your name at the top right → My profile.'));
        if (! $this->input->isInteractive()) {
            return false;
        }

        $this->line(__('Or type a new password here (the letters are not shown while typing).'));
        for ($try = 0; $try < 3; $try++) {
            $password = (string) $this->secret(__('New password: at least 10 characters, letters and digits'));
            $validator = Validator::make(['password' => $password], ['password' => ['required', Password::defaults()]]);
            if ($validator->fails() || $password === (string) config('fairvalue.admin.password')) {
                $this->error($validator->errors()->first('password') ?: __('Choose a password other than the first one.'));

                continue;
            }
            if ((string) $this->secret(__('The same password again')) !== $password) {
                $this->error(__('The passwords do not match.'));

                continue;
            }

            $initial = (string) config('fairvalue.admin.password');
            foreach (User::where('is_active', true)->get() as $user) {
                if (Hash::check($initial, $user->password)) {
                    $user->forceFill(['password' => $password])->save();
                    $this->info(__('The password of :email is changed: sign in with the new one.', ['email' => $user->email]));
                }
            }

            return true;
        }

        return false;
    }

    private function initialPasswordInUse(): bool
    {
        $initial = (string) config('fairvalue.admin.password');

        return $initial !== '' && User::where('is_active', true)->get(['id', 'password'])
            ->contains(fn (User $user) => Hash::check($initial, $user->password));
    }

    private function running(int $port): bool
    {
        try {
            return Http::timeout(5)->get("http://127.0.0.1:{$port}/up")->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /** The cloudflared program: set in .env, beside the system, installed, or downloaded once into the system's folder. */
    private function cloudflared(): ?string
    {
        $windows = PHP_OS_FAMILY === 'Windows';
        $local = base_path($windows ? 'cloudflared.exe' : 'cloudflared');
        // Also as the browser saves it, when it was downloaded by hand.
        $byHand = base_path($windows ? 'cloudflared-windows-amd64.exe' : 'cloudflared-linux-amd64');
        foreach ([config('fairvalue.share.cloudflared'), $local, $byHand, (new ExecutableFinder)->find('cloudflared')] as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        }

        $url = self::DOWNLOADS[PHP_OS_FAMILY] ?? null;
        if ($url === null) {
            $this->error(__('Install cloudflared (developers.cloudflare.com) and run this again.'));

            return null;
        }

        $this->line(__('Downloading cloudflared, the program that opens the link (once, about 55 MB)…'));
        try {
            Http::timeout(600)->withOptions(['sink' => $local])->get($url)->throw();
        } catch (Throwable $e) {
            @unlink($local);
            $this->error(__('cloudflared could not be downloaded. Check the internet connection and try again.'));
            $this->line(mb_substr($e->getMessage(), 0, 300));
            $this->line(__('Or download it in the browser: :url — and put the file into this folder: :folder', ['url' => $url, 'folder' => base_path()]));

            return null;
        }
        if (! $windows) {
            chmod($local, 0755);
        }

        return $local;
    }

    private function announce(string $link, bool $lasting = false, bool $opens = true): void
    {
        $this->newLine();
        $this->line('  ============================================================');
        if ($lasting && $link === '') {
            $this->info('  '.__('Open the address you set in Cloudflare (Networking → Tunnels → Routes).'));
            $this->line('  '.__('It works while this window and the system are open.'));
            $this->line('  ============================================================');
            $this->newLine();

            return;
        }
        $this->line('  '.($lasting ? __('The address, always the same:') : __('The link to send:')));
        $this->info('  '.$link);
        $this->line('  ============================================================');

        // On Windows the link is put on the clipboard, ready to paste into a message.
        if (PHP_OS_FAMILY === 'Windows' && is_resource($clip = @proc_open('clip', [0 => ['pipe', 'r']], $pipes))) {
            fwrite($pipes[0], $link);
            fclose($pipes[0]);
            proc_close($clip);
            $this->line('  '.__('It is copied: paste it into Telegram or another messenger.'));
        }
        $this->line('  '.($lasting ? __('It works while this window and the system are open.') : __('It works while this window and the system are open. Each time the link is new.')));
        $this->line('  '.__('Do not close this window; the computer must not sleep.'));
        if (! $opens) {
            $this->warn('  '.__('The link does not open yet: try it in a minute or two. Do not close this window.'));
        }
        $this->newLine();
    }
}
