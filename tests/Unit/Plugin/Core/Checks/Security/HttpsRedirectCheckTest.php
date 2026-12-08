<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\Security;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Component\Administrator\Service\IisApplicationHostConfig;
use MySitesGuru\HealthChecker\Component\Administrator\Service\ServerEnvironment;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\Security\HttpsRedirectCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HttpsRedirectCheck::class)]
class HttpsRedirectCheckTest extends TestCase
{
    private HttpsRedirectCheck $httpsRedirectCheck;

    private CMSApplication $cmsApplication;

    private string $htaccessPath;

    protected function setUp(): void
    {
        $this->cmsApplication = new CMSApplication();
        Factory::setApplication($this->cmsApplication);
        Uri::resetMockSsl();
        $this->httpsRedirectCheck = new HttpsRedirectCheck();
        $this->htaccessPath = JPATH_ROOT . '/.htaccess';

        // Ensure JPATH_ROOT exists
        if (! is_dir(JPATH_ROOT)) {
            mkdir(JPATH_ROOT, 0777, true);
        }

        // Clean up any existing .htaccess
        if (file_exists($this->htaccessPath)) {
            unlink($this->htaccessPath);
        }
    }

    protected function tearDown(): void
    {
        Factory::setApplication(null);
        Uri::resetMockSsl();

        // Clean up .htaccess after each test
        if (file_exists($this->htaccessPath)) {
            chmod($this->htaccessPath, 0644);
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
        $this->assertSame('security.https_redirect', $this->httpsRedirectCheck->getSlug());
    }

    public function testGetCategoryReturnsSecurity(): void
    {
        $this->assertSame('security', $this->httpsRedirectCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->httpsRedirectCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->httpsRedirectCheck->getTitle();

        $this->assertIsString($title);
        $this->assertNotEmpty($title);
    }

    public function testRunReturnsCriticalWhenNoHttpsAndNoRedirect(): void
    {
        // No Force SSL, not using HTTPS, no .htaccess redirect
        $this->cmsApplication->set('force_ssl', 0);
        // Uri::getInstance()->isSsl() returns false by default

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_CRITICAL', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenForceSslIsAdminOnly(): void
    {
        $this->cmsApplication->set('force_ssl', 1);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_WARNING', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenForceSslEntireSiteButNoHttps(): void
    {
        // Force SSL is enabled for entire site, but current connection is not HTTPS
        $this->cmsApplication->set('force_ssl', 2);
        // Uri::getInstance()->isSsl() returns false by default

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_WARNING', $healthCheckResult->description);
    }

    public function testRunReturnsValidStatus(): void
    {
        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertContains(
            $healthCheckResult->healthStatus,
            [HealthStatus::Good, HealthStatus::Warning, HealthStatus::Critical],
        );
    }

    public function testRunResultDescriptionIsNotEmpty(): void
    {
        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertNotEmpty($healthCheckResult->description);
    }

    public function testRunResultDescriptionContainsHttpsOrSsl(): void
    {
        $healthCheckResult = $this->httpsRedirectCheck->run();

        // The description should contain a language key related to HTTPS redirect
        $this->assertStringContainsString('HTTPS_REDIRECT', strtoupper($healthCheckResult->description));
    }

    public function testRunResultContainsSlug(): void
    {
        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame('security.https_redirect', $healthCheckResult->slug);
    }

    public function testRunResultContainsTitle(): void
    {
        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertNotEmpty($healthCheckResult->title);
    }

    public function testRunResultHasProvider(): void
    {
        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame('core', $healthCheckResult->provider);
    }

    public function testRunResultHasCategory(): void
    {
        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame('security', $healthCheckResult->category);
    }

    public function testRunWithHtaccessRedirectPattern1(): void
    {
        // Create .htaccess with RewriteCond %{HTTPS} pattern
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        // When htaccess redirect is configured, code falls through to Good fallback
        // The redirect IS configured - so it's considered correct configuration
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithHtaccessRedirectPattern2(): void
    {
        // Create .htaccess with RewriteRule https:// pattern
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
RewriteRule ^(.*)$ https://example.com/$1 [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        // The htaccess contains "https://" which matches the redirect pattern
        // So hasHtaccessRedirect is true, falls to Good fallback
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithHtaccessRedirectPattern3(): void
    {
        // Create .htaccess with https://%{HTTP_HOST} pattern
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
RewriteCond %{HTTPS} !=on
RewriteRule .* https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        // Contains both "RewriteCond %{HTTPS}" and "https://%{HTTP_HOST}" patterns
        // So hasHtaccessRedirect is true, falls to Good fallback
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsCriticalWithEmptyHtaccess(): void
    {
        file_put_contents($this->htaccessPath, '');
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsCriticalWithNoHtaccess(): void
    {
        // No .htaccess file
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRunWithForceSslStringValue(): void
    {
        // Test that string values are cast correctly
        $this->cmsApplication->set('force_ssl', '1');

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testCriticalDescriptionMentionsConfiguration(): void
    {
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_CRITICAL', $healthCheckResult->description);
    }

    public function testWarningForAdminOnlyMentionsEntireSite(): void
    {
        $this->cmsApplication->set('force_ssl', 1);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_WARNING', $healthCheckResult->description);
    }

    public function testRunWithHtaccessContainingBothPatterns(): void
    {
        // Create .htaccess with multiple HTTPS patterns
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
# HTTPS Redirect
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        // Contains HTTPS redirect patterns, so hasHtaccessRedirect is true
        // Falls to Good fallback since redirect is configured
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithNoHtaccessRedirectPatterns(): void
    {
        // Create .htaccess without HTTPS redirect patterns
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
RewriteBase /
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^(.*)$ index.php [L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRunHandlesCaseInsensitiveHtaccessPatterns(): void
    {
        // Test case insensitive pattern matching
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
REWRITECOND %{HTTPS} OFF
RewriteRule ^(.*)$ HTTPS://%{HTTP_HOST}/$1 [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        // The check uses stripos which is case-insensitive
        // Contains HTTPS patterns so hasHtaccessRedirect is true
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithForceSslDefaultValue(): void
    {
        // Don't set force_ssl, should use default of 0
        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testWarningForForceSslTwoButNotHttpsIsDescriptive(): void
    {
        $this->cmsApplication->set('force_ssl', 2);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('https_redirect_warning', strtolower($healthCheckResult->description));
    }

    public function testRunReturnsGoodWhenForceSslEntireSiteAndHttps(): void
    {
        // Force SSL enabled for entire site AND currently using HTTPS - optimal
        $this->cmsApplication->set('force_ssl', 2);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('https_redirect_good', strtolower($healthCheckResult->description));
    }

    public function testRunReturnsGoodWhenHtaccessRedirectAndHttps(): void
    {
        // .htaccess redirect configured AND currently using HTTPS
        $htaccessContent = <<<'HTACCESS'
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('https_redirect_good', strtolower($healthCheckResult->description));
    }

    public function testRunReturnsWarningWhenHttpsButNoRedirect(): void
    {
        // Using HTTPS but no automatic redirect configured
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);
        // No .htaccess or no redirect patterns

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('https_redirect_warning', strtolower($healthCheckResult->description));
    }

    public function testRunReturnsWarningWhenHttpsAndEmptyHtaccess(): void
    {
        // Using HTTPS but .htaccess has no redirect patterns
        file_put_contents($this->htaccessPath, 'RewriteEngine On');
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_WARNING', $healthCheckResult->description);
    }

    public function testGoodDescriptionMentionsJoomlaConfigForForceSsl(): void
    {
        $this->cmsApplication->set('force_ssl', 2);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_GOOD', $healthCheckResult->description);
    }

    public function testGoodDescriptionMentionsHtaccessForHtaccessRedirect(): void
    {
        $htaccessContent = <<<'HTACCESS'
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTTPS_REDIRECT_GOOD', $healthCheckResult->description);
    }

    public function testFallbackGoodCaseWhenHtaccessRedirectButNotHttps(): void
    {
        // .htaccess has redirect patterns but not currently on HTTPS
        // This falls to the final "Good" fallback
        $htaccessContent = <<<'HTACCESS'
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);
        $this->cmsApplication->set('force_ssl', 0);
        // isHttps = false (default)

        $healthCheckResult = $this->httpsRedirectCheck->run();

        // This case hits the final fallback since:
        // - forceSsl != 2
        // - forceSsl != 1
        // - not critical (hasHtaccessRedirect is true OR isHttps is false... but htaccess exists)
        // - falls to final Good
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testIisIgnoresHtaccessRedirect(): void
    {
        file_put_contents($this->htaccessPath, "RewriteCond %{HTTPS} off\n");
        $this->useIis(null);
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING_3_IIS '
            . 'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_IIS_SERVER_CONFIG_UNREADABLE',
            $healthCheckResult->description,
        );
    }

    public function testIisGoodWhenWebConfigHasHttpsRedirectRule(): void
    {
        file_put_contents(JPATH_ROOT . '/web.config', $this->iisRedirectConfig(''));
        $this->useIis(null);
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD_IIS', $healthCheckResult->description);
    }

    public function testIisIgnoresCommentedOutRedirectRule(): void
    {
        file_put_contents(
            JPATH_ROOT . '/web.config',
            '<configuration><!-- ' . $this->iisRedirectConfig('') . ' --></configuration>',
        );
        $this->useIis('<configuration />');
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING_3_IIS',
            $healthCheckResult->description,
        );
    }

    public function testIisGoodWhenApplicationHostConfigHasHttpsRedirectRule(): void
    {
        $this->useIis($this->iisRedirectConfig('globalRules'));
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD_IIS_SERVER_CONFIG',
            $healthCheckResult->description,
        );
    }

    public function testIisRuleRedirectingToHttpIsNotAnHttpsRedirect(): void
    {
        file_put_contents(
            JPATH_ROOT . '/web.config',
            '<configuration><rewrite><rules><rule name="Old"><action type="Redirect" url="http://example.com/{R:1}" />'
            . '</rule></rules></rewrite></configuration>',
        );
        $this->useIis('<configuration />');
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(false);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_CRITICAL_SERVER',
            $healthCheckResult->description,
        );
    }

    public function testNginxDoesNotPointAtHtaccess(): void
    {
        file_put_contents($this->htaccessPath, "RewriteCond %{HTTPS} off\n");
        $this->httpsRedirectCheck->setServerEnvironment(new ServerEnvironment('Linux', 'nginx/1.25.3', 'fpm-fcgi'));
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING_3_NO_HTACCESS',
            $healthCheckResult->description,
        );
    }

    public function testCaddyCriticalWithoutHttpsPointsAtServerConfiguration(): void
    {
        $this->httpsRedirectCheck->setServerEnvironment(new ServerEnvironment('Linux', 'Caddy', 'frankenphp'));
        $this->cmsApplication->set('force_ssl', 0);
        Uri::setMockSsl(false);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_CRITICAL_SERVER',
            $healthCheckResult->description,
        );
    }

    public function testNginxGoodWithForceSsl(): void
    {
        $this->httpsRedirectCheck->setServerEnvironment(new ServerEnvironment('Linux', 'nginx/1.25.3', 'fpm-fcgi'));
        $this->cmsApplication->set('force_ssl', 2);
        Uri::setMockSsl(true);

        $healthCheckResult = $this->httpsRedirectCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD', $healthCheckResult->description);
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

        $this->httpsRedirectCheck->setServerEnvironment(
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

    /**
     * IIS configuration with the usual HTTP to HTTPS URL Rewrite rule.
     *
     * @param string $listElement 'globalRules' for server level, '' for a site's web.config
     */
    private function iisRedirectConfig(string $listElement): string
    {
        $list = $listElement === '' ? 'rules' : $listElement;

        return <<<XML
<configuration>
    <system.webServer>
        <rewrite>
            <{$list}>
                <rule name="HTTP to HTTPS" stopProcessing="true">
                    <match url="(.*)" />
                    <conditions><add input="{HTTPS}" pattern="^OFF$" /></conditions>
                    <action redirectType="Permanent" type="Redirect" url="https://{HTTP_HOST}/{R:1}" />
                </rule>
            </{$list}>
        </rewrite>
    </system.webServer>
</configuration>
XML;
    }
}
