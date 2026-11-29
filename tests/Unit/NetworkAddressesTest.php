<?php

namespace Tests\Unit;

use App\Console\Commands\NetworkAddresses;
use PHPUnit\Framework\TestCase;

/** The address other devices open: the real network first, the computer's own hotspot next, virtual adapters last. */
class NetworkAddressesTest extends TestCase
{
    public function test_the_real_network_comes_first(): void
    {
        $interfaces = [
            '{A1}' => ['description' => 'VirtualBox Host-Only Ethernet Adapter', 'up' => true, 'unicast' => [['family' => 2, 'address' => '192.168.56.1']]],
            '{B2}' => ['description' => 'Microsoft Wi-Fi Direct Virtual Adapter #2', 'up' => true, 'unicast' => [['family' => 2, 'address' => '192.168.137.1']]],
            '{C3}' => ['description' => 'Intel(R) Wi-Fi 6 AX201 160MHz', 'up' => true, 'unicast' => [
                ['family' => 23, 'address' => 'fe80::1c2d:3e4f:5a6b:7c8d'], ['family' => 2, 'address' => '192.168.1.34'],
            ]],
            '{D4}' => ['description' => 'Realtek PCIe GbE Family Controller', 'up' => false, 'unicast' => [['family' => 2, 'address' => '10.0.0.5']]],
            '{E5}' => ['description' => 'Software Loopback Interface 1', 'up' => true, 'unicast' => [['family' => 2, 'address' => '127.0.0.1']]],
            '{F6}' => ['description' => 'Bluetooth Device (Personal Area Network)', 'up' => true, 'unicast' => [['family' => 2, 'address' => '169.254.10.20']]],
            'lo' => ['up' => true, 'unicast' => [['family' => 2, 'address' => '127.0.0.1']]],
        ];

        $this->assertSame(['192.168.1.34', '192.168.137.1', '192.168.56.1'], NetworkAddresses::addresses($interfaces));
    }

    public function test_nothing_without_a_network(): void
    {
        $this->assertSame([], NetworkAddresses::addresses(['lo' => ['up' => true, 'unicast' => [['address' => '127.0.0.1']]]]));
    }
}
