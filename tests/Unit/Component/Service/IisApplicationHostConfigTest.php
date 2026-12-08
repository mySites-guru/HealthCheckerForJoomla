<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Component\Service;

use MySitesGuru\HealthChecker\Component\Administrator\Service\IisApplicationHostConfig;
use MySitesGuru\HealthChecker\Component\Administrator\Service\ServerEnvironment;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IisApplicationHostConfig::class)]
class IisApplicationHostConfigTest extends TestCase
{
    private string $configPath;

    /**
     * @var array<string, mixed>
     */
    private array $originalServer = [];

    protected function setUp(): void
    {
        $this->originalServer = $_SERVER;

        if (! is_dir(JPATH_ROOT)) {
            mkdir(JPATH_ROOT, 0777, true);
        }

        $this->configPath = JPATH_ROOT . '/applicationHost.config';
        file_put_contents($this->configPath, <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<configuration>
    <system.applicationHost>
        <sites>
            <site name="Joomla Site" id="2" serverAutoStart="true" />
            <site name="Other Site" id="3" />
        </sites>
    </system.applicationHost>
    <system.webServer>
        <rewrite>
            <globalRules>
                <rule name="Server wide" />
            </globalRules>
        </rewrite>
        <!-- <staticContent><clientCache cacheControlMode="UseMaxAge" /></staticContent> -->
    </system.webServer>
    <location path="Joomla Site">
        <system.webServer><rewrite><rules><rule name="Joomla site rule" /></rules></rewrite></system.webServer>
    </location>
    <location path="Other Site">
        <system.webServer><rewrite><rules><rule name="Other site rule" /></rules></rewrite></system.webServer>
    </location>
</configuration>
XML);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->originalServer;

        if (file_exists($this->configPath)) {
            unlink($this->configPath);
        }
    }

    public function testMissingFileIsUnknown(): void
    {
        $iisApplicationHostConfig = new IisApplicationHostConfig(JPATH_ROOT . '/does-not-exist.config', 'Joomla Site');

        $this->assertNull($iisApplicationHostConfig->getEffectiveConfig());
    }

    public function testEmptyFileIsUnknown(): void
    {
        file_put_contents($this->configPath, '');

        $this->assertNull((new IisApplicationHostConfig($this->configPath))->getEffectiveConfig());
    }

    public function testServerWideSectionsAreIncludedAndCommentsRemoved(): void
    {
        $config = (new IisApplicationHostConfig($this->configPath))->getEffectiveConfig();

        $this->assertIsString($config);
        $this->assertStringContainsString('Server wide', $config);
        $this->assertStringNotContainsString('clientCache', $config);
    }

    public function testOnlyTheCurrentSitesLocationIsIncludedBySiteName(): void
    {
        $config = (new IisApplicationHostConfig($this->configPath, 'JOOMLA SITE'))->getEffectiveConfig();

        $this->assertIsString($config);
        $this->assertStringContainsString('Joomla site rule', $config);
        $this->assertStringNotContainsString('Other site rule', $config);
    }

    public function testSiteIsFoundByInstanceId(): void
    {
        $config = (new IisApplicationHostConfig($this->configPath, '', '2'))->getEffectiveConfig();

        $this->assertIsString($config);
        $this->assertStringContainsString('Joomla site rule', $config);
        $this->assertStringNotContainsString('Other site rule', $config);
    }

    public function testNoSiteLocationsWhenSiteIsUnknown(): void
    {
        $config = (new IisApplicationHostConfig($this->configPath))->getEffectiveConfig();

        $this->assertIsString($config);
        $this->assertStringNotContainsString('Joomla site rule', $config);
        $this->assertStringNotContainsString('Other site rule', $config);
    }

    public function testFromGlobalsUsesIisServerVariables(): void
    {
        $_SERVER['INSTANCE_NAME'] = 'Joomla Site';
        $_SERVER['INSTANCE_ID'] = '2';

        // On a non-Windows test machine the default path does not exist, so the file is unknown
        $this->assertNull(IisApplicationHostConfig::fromGlobals()->getEffectiveConfig());
    }

    public function testServerEnvironmentReturnsInjectedReader(): void
    {
        $iisApplicationHostConfig = new IisApplicationHostConfig($this->configPath);
        $serverEnvironment = new ServerEnvironment(
            'Windows',
            'Microsoft-IIS/10.0',
            'cgi-fcgi',
            $iisApplicationHostConfig,
        );

        $this->assertSame($iisApplicationHostConfig, $serverEnvironment->getIisApplicationHostConfig());
    }
}
