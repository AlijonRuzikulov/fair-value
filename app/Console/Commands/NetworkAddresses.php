<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * The addresses at which the other computers and phones of this computer's networks open the
 * system started with `serve --host=0.0.0.0` (Windows: ISHGA-TUSHIRISH.bat prints them).
 * The real network adapters come first, then the Wi-Fi this computer gives out itself
 * ("Mobile hotspot", 192.168.137.1), then the virtual ones (VirtualBox, Hyper-V, VPN…).
 */
class NetworkAddresses extends Command
{
    protected $signature = 'network:addresses {--port=8000}';

    protected $description = 'The addresses of the system for the other devices of this network';

    /** Adapters no phone or office computer is in. */
    private const VIRTUAL = ['virtualbox', 'vmware', 'hyper-v', 'vethernet', 'wsl', 'docker', 'loopback', 'tap-', 'tap ', 'vpn',
        'wireguard', 'tailscale', 'zerotier', 'radmin', 'hamachi', 'bluetooth'];

    public function handle(): int
    {
        $port = (int) $this->option('port');
        $interfaces = function_exists('net_get_interfaces') ? (net_get_interfaces() ?: []) : [];

        foreach (self::addresses($interfaces) as $ip) {
            $this->line("http://{$ip}:{$port}/admin");
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array<string, mixed>>  $interfaces  as net_get_interfaces() gives them
     * @return list<string>
     */
    public static function addresses(array $interfaces): array
    {
        $found = [];
        foreach ($interfaces as $name => $interface) {
            if (($interface['up'] ?? true) === false) {
                continue;
            }
            $virtual = Str::contains(mb_strtolower($name.' '.($interface['description'] ?? '')), self::VIRTUAL);
            foreach ($interface['unicast'] ?? [] as $address) {
                $ip = (string) ($address['address'] ?? '');
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || Str::startsWith($ip, ['127.', '169.254.', '0.'])) {
                    continue;
                }
                $found[$ip] ??= $virtual ? 2 : (str_starts_with($ip, '192.168.137.') ? 1 : 0);
            }
        }
        asort($found); // stable: the computer's own order within a rank

        return array_keys($found);
    }
}
