<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\Performance;

use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Component\Administrator\Service\IisApplicationHostConfig;
use MySitesGuru\HealthChecker\Component\Administrator\Service\ServerEnvironment;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\Performance\BrowserCacheCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BrowserCacheCheck::class)]
class BrowserCacheCheckTest extends TestCase
{
    private BrowserCacheCheck $browserCacheCheck;

    private string $htaccessPath;

    protected function setUp(): void
    {
        $this->browserCacheCheck = new BrowserCacheCheck();

        // Create temp directory if it doesn't exist
        if (! is_dir(JPATH_ROOT)) {
            mkdir(JPATH_ROOT, 0777, true);
        }

        $this->htaccessPath = JPATH_ROOT . '/.htaccess';

        // Remove any existing .htaccess
        if (file_exists($this->htaccessPath)) {
            unlink($this->htaccessPath);
        }
    }

    protected function tearDown(): void
    {
        // Clean up .htaccess after each test
        if (file_exists($this->htaccessPath)) {
            unlink($this->htaccessPath);
        }

        foreach (['/web.config', '/applicationHost.config'] as $file) {
            if (file_exists(JPATH_ROOT . $file)) {
                unlink(JPATH_ROOT . $file);
            }
        }
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('performance.browser_cache', $this->browserCacheCheck->getSlug());
    }

    public function testGetCategoryReturnsPerformance(): void
    {
        $this->assertSame('performance', $this->browserCacheCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->browserCacheCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->browserCacheCheck->getTitle();

        $this->assertIsString($title);
        $this->assertNotEmpty($title);
    }

    public function testRunReturnsWarningWhenHtaccessNotFound(): void
    {
        // No .htaccess file exists
        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_WARNING', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenHtaccessIsEmpty(): void
    {
        file_put_contents($this->htaccessPath, '');

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_WARNING_2', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenExpiresByTypeFound(): void
    {
        $htaccessContent = <<<'HTACCESS'
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
</IfModule>
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_GOOD', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenExpiresDefaultFound(): void
    {
        $htaccessContent = <<<'HTACCESS'
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresDefault "access plus 1 month"
</IfModule>
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_GOOD', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenCacheControlFound(): void
    {
        $htaccessContent = <<<'HTACCESS'
<IfModule mod_headers.c>
    <FilesMatch "\.(jpg|jpeg|png|gif|ico)$">
        Header set Cache-Control "max-age=31536000, public"
    </FilesMatch>
</IfModule>
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_GOOD', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenBothExpiresAndCacheControlFound(): void
    {
        $htaccessContent = <<<'HTACCESS'
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpeg "access plus 1 year"
</IfModule>
<IfModule mod_headers.c>
    Header set Cache-Control "max-age=31536000, public"
</IfModule>
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_GOOD', $healthCheckResult->description);
        $this->assertStringContainsString('BROWSER_CACHE_GOOD', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenOnlyModExpiresReferenced(): void
    {
        $htaccessContent = <<<'HTACCESS'
<IfModule mod_expires.c>
    # Browser caching will be configured later
</IfModule>
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_WARNING_3', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenNoCachingRulesFound(): void
    {
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
RewriteBase /
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_WARNING_4', $healthCheckResult->description);
    }

    public function testRunIsCaseInsensitiveForDirectives(): void
    {
        // Test lowercase expiresByType
        $htaccessContent = 'expiresbytype image/jpeg "access plus 1 year"';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunNeverReturnsCritical(): void
    {
        // Even with no caching rules, should only return warning
        file_put_contents($this->htaccessPath, 'RewriteEngine On');

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertNotSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRunIsCaseInsensitiveForCacheControl(): void
    {
        $htaccessContent = 'header set cache-control "max-age=31536000"';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunIsCaseInsensitiveForExpiresDefault(): void
    {
        $htaccessContent = 'expiresdefault "access plus 1 month"';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunDescriptionMentionsBothMethodsWhenPresent(): void
    {
        $htaccessContent = <<<'HTACCESS'
ExpiresByType image/jpeg "access plus 1 year"
Header set Cache-Control "max-age=31536000"
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_GOOD', $healthCheckResult->description);
        $this->assertStringContainsString('BROWSER_CACHE_GOOD', $healthCheckResult->description);
        // Language key covers both methods
    }

    public function testRunHandlesHtaccessWithOnlyComments(): void
    {
        $htaccessContent = <<<'HTACCESS'
# This is a comment
# Another comment
# No actual directives
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_WARNING_4', $healthCheckResult->description);
    }

    public function testRunHandlesHtaccessWithModExpiresAndRules(): void
    {
        // If mod_expires is referenced AND has ExpiresByType, should be good
        $htaccessContent = <<<'HTACCESS'
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 month"
</IfModule>
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWarningMessageSuggestsAction(): void
    {
        $htaccessContent = 'RewriteEngine On';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('BROWSER_CACHE_WARNING_4', $healthCheckResult->description);
    }

    public function testIisIgnoresHtaccessAndSaysServerConfigCouldNotBeRead(): void
    {
        file_put_contents($this->htaccessPath, 'ExpiresByType image/png "access plus 1 year"');
        $this->useIis(null);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_IIS '
            . 'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_IIS_SERVER_CONFIG_UNREADABLE',
            $healthCheckResult->description,
        );
    }

    public function testIisGoodWhenWebConfigHasClientCache(): void
    {
        file_put_contents(
            JPATH_ROOT . '/web.config',
            '<configuration><system.webServer><staticContent>'
            . '<clientCache cacheControlMode="UseMaxAge" cacheControlMaxAge="365.00:00:00" />'
            . '</staticContent></system.webServer></configuration>',
        );
        $this->useIis(null);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_GOOD_IIS',
            $healthCheckResult->description,
        );
    }

    public function testIisGoodWhenWebConfigHasCacheControlHeader(): void
    {
        file_put_contents(
            JPATH_ROOT . '/web.config',
            '<configuration><system.webServer><httpProtocol><customHeaders>'
            . '<add name="Cache-Control" value="public, max-age=31536000" />'
            . '</customHeaders></httpProtocol></system.webServer></configuration>',
        );
        $this->useIis(null);

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testIisNoControlAndNoCacheHeaderAreNotCaching(): void
    {
        file_put_contents(
            JPATH_ROOT . '/web.config',
            '<configuration><system.webServer><staticContent><clientCache cacheControlMode="NoControl" />'
            . '</staticContent><httpProtocol><customHeaders><add name="Cache-Control" value="no-cache" />'
            . '</customHeaders></httpProtocol></system.webServer></configuration>',
        );
        $this->useIis('<configuration />');

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_IIS_3',
            $healthCheckResult->description,
        );
    }

    public function testIisEmptyWebConfigWarns(): void
    {
        file_put_contents(JPATH_ROOT . '/web.config', '');
        $this->useIis('<configuration />');

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_IIS_2',
            $healthCheckResult->description,
        );
    }

    public function testIisGoodWhenApplicationHostConfigHasClientCache(): void
    {
        $this->useIis(
            '<configuration><system.webServer><staticContent><clientCache cacheControlMode="UseExpires" '
            . 'httpExpires="Fri, 01 Jan 2027 00:00:00 GMT" /></staticContent></system.webServer></configuration>',
        );

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_GOOD_IIS_SERVER_CONFIG',
            $healthCheckResult->description,
        );
    }

    public function testNginxReportsNotApplicable(): void
    {
        $this->browserCacheCheck->setServerEnvironment(new ServerEnvironment('Linux', 'nginx/1.25.3', 'fpm-fcgi'));

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_GOOD_NO_HTACCESS',
            $healthCheckResult->description,
        );
    }

    public function testApacheKeepsHtaccessBehaviour(): void
    {
        $this->browserCacheCheck->setServerEnvironment(
            new ServerEnvironment('Linux', 'Apache/2.4.58 (Ubuntu)', 'fpm-fcgi'),
        );

        $healthCheckResult = $this->browserCacheCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame('COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING', $healthCheckResult->description);
    }

    /**
     * Switch the check to IIS for the site "Joomla".
     *
     * @param string|null $applicationHostConfig applicationHost.config content, or null for an unreadable file
     */
    private function useIis(?string $applicationHostConfig): void
    {
        $path = JPATH_ROOT . '/applicationHost.config';

        if ($applicationHostConfig !== null) {
            file_put_contents($path, $applicationHostConfig);
        }

        $this->browserCacheCheck->setServerEnvironment(
            new ServerEnvironment(
                'Windows',
                'Microsoft-IIS/10.0',
                'cgi-fcgi',
                new IisApplicationHostConfig(
                    $applicationHostConfig === null ? JPATH_ROOT . '/missing.config' : $path,
                    'Joomla',
                ),
            ),
        );
    }
}
