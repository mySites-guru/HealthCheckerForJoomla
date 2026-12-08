<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Component\Service;

use MySitesGuru\HealthChecker\Component\Administrator\Service\ServerEnvironment;
use MySitesGuru\HealthChecker\Component\Administrator\Service\WebServer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ServerEnvironment::class)]
#[CoversClass(WebServer::class)]
class ServerEnvironmentTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $originalServer = [];

    protected function setUp(): void
    {
        $this->originalServer = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->originalServer;
    }

    /**
     * @return array<string, array{string, string, WebServer}>
     */
    public static function serverSoftwareProvider(): array
    {
        return [
            'IIS 10' => ['Microsoft-IIS/10.0', 'cgi-fcgi', WebServer::Iis],
            'IIS 10 with IIS Express suffix' => ['Microsoft-IIS/10.0 IIS Express', 'cgi-fcgi', WebServer::Iis],
            'Apache' => ['Apache/2.4.58 (Ubuntu)', 'fpm-fcgi', WebServer::Apache],
            'Apache on Windows' => ['Apache/2.4.58 (Win64) PHP/8.3.0', 'apache2handler', WebServer::Apache],
            'nginx' => ['nginx/1.25.3', 'fpm-fcgi', WebServer::Nginx],
            'OpenResty' => ['openresty/1.21.4.1', 'fpm-fcgi', WebServer::Nginx],
            'LiteSpeed' => ['LiteSpeed', 'litespeed', WebServer::LiteSpeed],
            'Caddy' => ['Caddy', 'frankenphp', WebServer::Caddy],
            'FrankenPHP' => ['FrankenPHP', 'frankenphp', WebServer::Caddy],
            'SAPI fallback apache2handler' => ['', 'apache2handler', WebServer::Apache],
            'SAPI fallback litespeed' => ['', 'litespeed', WebServer::LiteSpeed],
            'SAPI fallback frankenphp' => ['', 'frankenphp', WebServer::Caddy],
            'CLI is unknown' => ['', 'cli', WebServer::Unknown],
            'Unrecognised software' => ['SomethingElse/1.0', 'cgi-fcgi', WebServer::Unknown],
        ];
    }

    #[DataProvider('serverSoftwareProvider')]
    public function testDetectsWebServer(string $serverSoftware, string $sapi, WebServer $webServer): void
    {
        $serverEnvironment = new ServerEnvironment('Linux', $serverSoftware, $sapi);

        $this->assertSame($webServer, $serverEnvironment->getWebServer());
    }

    public function testWindowsIisEnvironment(): void
    {
        $serverEnvironment = new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi');

        $this->assertTrue($serverEnvironment->isWindows());
        $this->assertTrue($serverEnvironment->isIis());
        $this->assertSame('Windows', $serverEnvironment->getOsFamily());
        $this->assertSame('Microsoft-IIS/10.0', $serverEnvironment->getServerSoftware());
    }

    public function testLinuxApacheEnvironment(): void
    {
        $serverEnvironment = new ServerEnvironment('Linux', 'Apache/2.4.58', 'apache2handler');

        $this->assertFalse($serverEnvironment->isWindows());
        $this->assertFalse($serverEnvironment->isIis());
        $this->assertSame(WebServer::Apache, $serverEnvironment->getWebServer());
    }

    public function testFromGlobalsReadsServerSoftware(): void
    {
        $_SERVER['SERVER_SOFTWARE'] = 'nginx/1.25.3';

        $serverEnvironment = ServerEnvironment::fromGlobals();

        $this->assertSame('nginx/1.25.3', $serverEnvironment->getServerSoftware());
        $this->assertSame(\PHP_OS_FAMILY, $serverEnvironment->getOsFamily());
        $this->assertSame(WebServer::Nginx, $serverEnvironment->getWebServer());
    }

    public function testFromGlobalsFallsBackToIisWhenAppPoolIdIsSet(): void
    {
        unset($_SERVER['SERVER_SOFTWARE']);
        $_SERVER['APP_POOL_ID'] = 'DefaultAppPool';

        $serverEnvironment = ServerEnvironment::fromGlobals();

        $this->assertTrue($serverEnvironment->isIis());
    }

    public function testFromGlobalsIgnoresNonStringServerSoftware(): void
    {
        $_SERVER['SERVER_SOFTWARE'] = ['not', 'a', 'string'];
        unset($_SERVER['APP_POOL_ID'], $_SERVER['IIS_WasUrlRewritten']);

        $serverEnvironment = ServerEnvironment::fromGlobals();

        $this->assertSame('', $serverEnvironment->getServerSoftware());
    }

    public function testReadsHtaccess(): void
    {
        $this->assertTrue(WebServer::Apache->readsHtaccess());
        $this->assertTrue(WebServer::LiteSpeed->readsHtaccess());
        $this->assertTrue(WebServer::Unknown->readsHtaccess());
        $this->assertFalse(WebServer::Iis->readsHtaccess());
        $this->assertFalse(WebServer::Nginx->readsHtaccess());
        $this->assertFalse(WebServer::Caddy->readsHtaccess());
    }

    public function testLabels(): void
    {
        $this->assertSame('IIS', WebServer::Iis->getLabel());
        $this->assertSame('nginx', WebServer::Nginx->getLabel());
        $this->assertSame('Apache', WebServer::Apache->getLabel());
        $this->assertSame('LiteSpeed', WebServer::LiteSpeed->getLabel());
        $this->assertSame('Caddy', WebServer::Caddy->getLabel());
        $this->assertSame('COM_HEALTHCHECKER_WEBSERVER_UNKNOWN', WebServer::Unknown->getLabel());
    }
}
