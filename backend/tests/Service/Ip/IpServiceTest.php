<?php

namespace App\Tests\Service\Ip;

use App\Service\Ip\IpService;
use App\Tests\Case\KernelTestCase;
use Hyvor\Internal\Bundle\TrustedProxies\TrustedProxyRanges;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(IpService::class)]
class IpServiceTest extends KernelTestCase
{

    /**
     * @param array<string, string> $server
     */
    private function resolve(array $server): string
    {
        $request = Request::create('/', server: $server);
        return $this->getService(IpService::class)->resolveIp($request);
    }

    #[TestWith(['127.0.0.1'])]
    #[TestWith(['10.0.0.1'])]
    #[TestWith(['172.18.0.5'])]
    #[TestWith(['192.168.1.1'])]
    #[TestWith(['100.64.0.1'])]
    #[TestWith(['fd00::1'])]
    public function test_uses_x_forwarded_for_from_trusted_proxy(string $proxyIp): void
    {
        $this->assertSame('9.9.9.9', $this->resolve([
            'REMOTE_ADDR' => $proxyIp,
            'HTTP_X_FORWARDED_FOR' => '9.9.9.9',
        ]));
    }

    public function test_uses_ipv6_x_forwarded_for_from_trusted_proxy(): void
    {
        $this->assertSame('2606:4700:4700::1111', $this->resolve([
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '2606:4700:4700::1111',
        ]));
    }

    public function test_client_spoofed_x_forwarded_for_is_skipped(): void
    {
        // the client sent "X-Forwarded-For: 6.6.6.6", the proxy appended the real client IP
        $this->assertSame('9.9.9.9', $this->resolve([
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 9.9.9.9',
        ]));
    }

    #[TestWith(['8.8.8.8'])] // public IP
    #[TestWith(['2a00:1450:4001::1'])]
    public function test_ignores_x_forwarded_for_from_untrusted_source(string $remoteIp): void
    {
        $this->assertSame($remoteIp, $this->resolve([
            'REMOTE_ADDR' => $remoteIp,
            'HTTP_X_FORWARDED_FOR' => '9.9.9.9',
        ]));
    }

    public function test_cloudflare_is_not_trusted_by_default(): void
    {
        $cloudflareIp = '172.64.0.1';
        $this->assertTrue(IpUtils::checkIp($cloudflareIp, TrustedProxyRanges::CLOUDFLARE));

        $this->assertSame($cloudflareIp, $this->resolve([
            'REMOTE_ADDR' => $cloudflareIp,
            'HTTP_X_FORWARDED_FOR' => '9.9.9.9',
        ]));
    }

    #[TestWith(['10.0.0.1'])] // trusted proxy
    #[TestWith(['8.8.8.8'])] // untrusted
    public function test_ignores_cf_connecting_ip(string $remoteIp): void
    {
        $this->assertSame($remoteIp, $this->resolve([
            'REMOTE_ADDR' => $remoteIp,
            'HTTP_CF_CONNECTING_IP' => '9.9.9.9',
        ]));
    }

    public function test_without_headers_uses_remote_addr(): void
    {
        $this->assertSame('8.8.8.8', $this->resolve([
            'REMOTE_ADDR' => '8.8.8.8',
        ]));
    }
}
