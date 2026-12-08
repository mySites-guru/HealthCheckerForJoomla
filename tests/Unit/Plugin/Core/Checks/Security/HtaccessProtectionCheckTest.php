<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\Security;

use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Component\Administrator\Service\IisApplicationHostConfig;
use MySitesGuru\HealthChecker\Component\Administrator\Service\ServerEnvironment;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\Security\HtaccessProtectionCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtaccessProtectionCheck::class)]
class HtaccessProtectionCheckTest extends TestCase
{
    private HtaccessProtectionCheck $htaccessProtectionCheck;

    private string $htaccessPath;

    protected function setUp(): void
    {
        $this->htaccessProtectionCheck = new HtaccessProtectionCheck();
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Linux', 'Apache/2.4.58 (Ubuntu)', 'fpm-fcgi'),
        );

        $this->htaccessPath = JPATH_ROOT . '/.htaccess';

        // Ensure JPATH_ROOT exists
        if (! is_dir(JPATH_ROOT)) {
            mkdir(JPATH_ROOT, 0777, true);
        }

        // Clean up any existing .htaccess
        if (file_exists($this->htaccessPath)) {
            unlink($this->htaccessPath);
        }

        if (file_exists($this->webConfigPath())) {
            unlink($this->webConfigPath());
        }
    }

    protected function tearDown(): void
    {
        // Clean up .htaccess after each test
        if (file_exists($this->htaccessPath)) {
            // Ensure file is writable for cleanup
            chmod($this->htaccessPath, 0644);
            unlink($this->htaccessPath);
        }

        if (file_exists($this->webConfigPath())) {
            unlink($this->webConfigPath());
        }

        if (file_exists(JPATH_ROOT . '/applicationHost.config')) {
            unlink(JPATH_ROOT . '/applicationHost.config');
        }
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('security.htaccess_protection', $this->htaccessProtectionCheck->getSlug());
    }

    public function testGetCategoryReturnsSecurity(): void
    {
        $this->assertSame('security', $this->htaccessProtectionCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->htaccessProtectionCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->htaccessProtectionCheck->getTitle();

        $this->assertIsString($title);
        $this->assertNotEmpty($title);
    }

    public function testRunReturnsWarningWhenHtaccessMissing(): void
    {
        // No .htaccess file exists
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_WARNING', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenHtaccessIsEmpty(): void
    {
        // Create an empty .htaccess file
        file_put_contents($this->htaccessPath, '');

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_WARNING_2', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenHtaccessHasNoRewriteEngine(): void
    {
        // Create .htaccess without RewriteEngine
        $htaccessContent = <<<'HTACCESS'
# Some comments
Options -Indexes
<FilesMatch "\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_WARNING_3', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenHtaccessHasRewriteEngine(): void
    {
        // Create proper .htaccess with RewriteEngine
        $htaccessContent = <<<'HTACCESS'
# Joomla default htaccess
RewriteEngine On
RewriteBase /
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [L]
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_GOOD', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenRewriteEngineIsCaseInsensitive(): void
    {
        // Test case insensitivity
        $htaccessContent = 'rewriteengine on';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsGoodWhenRewriteEngineUpperCase(): void
    {
        $htaccessContent = 'REWRITEENGINE ON';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsGoodWhenRewriteEngineMixedCase(): void
    {
        $htaccessContent = 'ReWriteEnGiNe On';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunResultContainsSlug(): void
    {
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame('security.htaccess_protection', $healthCheckResult->slug);
    }

    public function testRunResultContainsTitle(): void
    {
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertNotEmpty($healthCheckResult->title);
    }

    public function testRunResultHasProvider(): void
    {
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame('core', $healthCheckResult->provider);
    }

    public function testRunResultHasCategory(): void
    {
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame('security', $healthCheckResult->category);
    }

    public function testRunNeverReturnsCritical(): void
    {
        // Per the docblock, this check does not return critical
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertNotSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsWarningWhenOnlyZeroContent(): void
    {
        // '0' is in the empty check array
        file_put_contents($this->htaccessPath, '0');

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_WARNING_2', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWithFullJoomlaHtaccess(): void
    {
        // Full realistic Joomla .htaccess content
        $htaccessContent = <<<'HTACCESS'
##
# @package    Joomla
# @copyright  (C) 2005 Open Source Matters, Inc.
# @license    GNU General Public License version 2 or later
##

##
# READ THIS COMPLETELY IF YOU CHOOSE TO USE THIS FILE!
##

## Mod_rewrite in use.
RewriteEngine On

## Begin - Rewrite rules to block out some common exploits.
RewriteCond %{QUERY_STRING} proc/self/environ [OR]
RewriteCond %{QUERY_STRING} mosConfig_[a-zA-Z_]{1,21}(=|\%3D) [OR]
RewriteCond %{QUERY_STRING} base64_(en|de)code\(.*\) [OR]
RewriteRule .* index.php [F]
## End - Rewrite rules to block out some common exploits.

## Begin - Custom redirects
## End - Custom redirects

## Begin - Joomla! core SEF Section.
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteCond %{REQUEST_URI} !^/index\.php
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule .* index.php [L]
## End - Joomla! core SEF Section.
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsGoodWithMinimalRewriteEngine(): void
    {
        // Just having RewriteEngine is enough
        file_put_contents($this->htaccessPath, 'RewriteEngine');

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsWarningWhenFileContainsOnlyComments(): void
    {
        $htaccessContent = <<<'HTACCESS'
# This is a comment
# Another comment
# No actual rules here
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsWarningWithOtherDirectivesButNoRewrite(): void
    {
        // Valid Apache directives but no RewriteEngine
        $htaccessContent = <<<'HTACCESS'
Options -Indexes
DirectoryIndex index.php index.html
ErrorDocument 404 /index.php
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testRunReturnsValidStatus(): void
    {
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertContains($healthCheckResult->healthStatus, [HealthStatus::Good, HealthStatus::Warning]);
    }

    public function testRunResultDescriptionIsNotEmpty(): void
    {
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertNotEmpty($healthCheckResult->description);
    }

    public function testWarningDescriptionMentionsHtaccess(): void
    {
        // When .htaccess is missing
        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_WARNING', $healthCheckResult->description);
    }

    public function testRunWithRewriteEngineInComment(): void
    {
        // RewriteEngine in a comment should not count
        $htaccessContent = <<<'HTACCESS'
# RewriteEngine On
# This is commented out
HTACCESS;
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        // The check uses stripos which will still find the commented RewriteEngine
        // This is a known limitation - it's checking for presence not active state
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testGoodDescriptionMentionsConfigured(): void
    {
        $htaccessContent = 'RewriteEngine On';
        file_put_contents($this->htaccessPath, $htaccessContent);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_GOOD', $healthCheckResult->description);
    }

    public function testIisIgnoresHtaccessAndWarnsWhenWebConfigMissing(): void
    {
        // A present .htaccess must not count as protection on IIS
        file_put_contents($this->htaccessPath, "RewriteEngine On\n");
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringStartsWith(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS ',
            $healthCheckResult->description,
        );
    }

    public function testIisWarnsWhenWebConfigEmpty(): void
    {
        file_put_contents($this->webConfigPath(), '');
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_WARNING_IIS_2', $healthCheckResult->description);
    }

    public function testIisWarnsWhenWebConfigHasNoRewriteRules(): void
    {
        file_put_contents($this->webConfigPath(), <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<configuration>
    <system.webServer>
        <!-- <rewrite><rules><rule name="Joomla! Rule 1"></rule></rules></rewrite> -->
        <defaultDocument><files><add value="index.php" /></files></defaultDocument>
    </system.webServer>
</configuration>
XML);
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_WARNING_IIS_3', $healthCheckResult->description);
    }

    public function testIisRecognisesRuleElementFollowedByNewline(): void
    {
        file_put_contents(
            $this->webConfigPath(),
            "<configuration><system.webServer><rewrite><rules>\n<rule\n    name=\"Joomla\">\n</rule></rules></rewrite></system.webServer></configuration>",
        );
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testIisGoodWithRecommendationWhenRewriteRulesButNoRequestFiltering(): void
    {
        file_put_contents($this->webConfigPath(), $this->joomlaWebConfig(''));
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_GOOD_IIS_2', $healthCheckResult->description);
    }

    public function testIisGoodWhenRewriteRulesAndHiddenSegments(): void
    {
        $requestFiltering = <<<'XML'
        <security>
            <requestFiltering>
                <hiddenSegments>
                    <add segment="logs" />
                    <add segment="tmp" />
                </hiddenSegments>
            </requestFiltering>
        </security>
XML;
        file_put_contents($this->webConfigPath(), $this->joomlaWebConfig($requestFiltering));
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_GOOD_IIS',
            $healthCheckResult->description,
        );
    }

    public function testApacheIgnoresWebConfig(): void
    {
        // Linux/Apache environment from setUp: web.config alone is not protection
        file_put_contents($this->webConfigPath(), $this->joomlaWebConfig(''));

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING',
            $healthCheckResult->description,
        );
    }

    public function testNginxReportsNotApplicable(): void
    {
        file_put_contents($this->htaccessPath, "RewriteEngine On\n");
        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment('Linux', 'nginx/1.25.3', 'fpm-fcgi'),
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('HTACCESS_PROTECTION_GOOD_NO_HTACCESS', $healthCheckResult->description);
    }

    public function testUnknownServerKeepsHtaccessBehaviour(): void
    {
        $this->htaccessProtectionCheck->setServerEnvironment(new ServerEnvironment('Linux', '', 'cli'));

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING',
            $healthCheckResult->description,
        );
    }

    public function testIisWarningSaysServerConfigCouldNotBeReadWhenUnreadable(): void
    {
        file_put_contents($this->webConfigPath(), '<configuration><system.webServer /></configuration>');
        $this->useIisWithApplicationHostConfig(null);

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS_3 '
            . 'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS_SERVER_CONFIG_UNREADABLE',
            $healthCheckResult->description,
        );
    }

    public function testIisGoodWhenRewriteRulesAreInApplicationHostConfig(): void
    {
        // No web.config at all: the rules live at server level
        $this->useIisWithApplicationHostConfig(
            '<configuration><location path="Joomla"><system.webServer><rewrite><rules>'
            . '<rule name="Joomla! Rule 1" /></rules></rewrite></system.webServer></location></configuration>',
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_GOOD_IIS_SERVER_CONFIG',
            $healthCheckResult->description,
        );
    }

    public function testIisGoodWhenGlobalRulesAreInApplicationHostConfig(): void
    {
        file_put_contents($this->webConfigPath(), '');
        $this->useIisWithApplicationHostConfig(
            '<configuration><system.webServer><rewrite><globalRules><rule name="Block exploits">'
            . '</rule></globalRules></rewrite></system.webServer></configuration>',
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testIisPlainWarningWhenApplicationHostConfigIsReadableWithoutRules(): void
    {
        // Another site's rules and outbound rules give this site no protection
        $this->useIisWithApplicationHostConfig(
            '<configuration><system.webServer><rewrite><outboundRules><rule name="Out" /></outboundRules>'
            . '</rewrite></system.webServer><location path="Other Site"><system.webServer><rewrite><rules>'
            . '<rule name="Other" /></rules></rewrite></system.webServer></location></configuration>',
        );

        $healthCheckResult = $this->htaccessProtectionCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS',
            $healthCheckResult->description,
        );
    }

    /**
     * Switch the check to IIS for the site "Joomla", with the given applicationHost.config content.
     *
     * @param string|null $content File content, or null for a file that cannot be read
     */
    private function useIisWithApplicationHostConfig(?string $content): void
    {
        $path = JPATH_ROOT . '/applicationHost.config';

        if ($content !== null) {
            file_put_contents($path, $content);
        }

        $this->htaccessProtectionCheck->setServerEnvironment(
            new ServerEnvironment(
                'Windows',
                'Microsoft-IIS/10.0',
                'cgi-fcgi',
                new IisApplicationHostConfig($content === null ? JPATH_ROOT . '/missing.config' : $path, 'Joomla'),
            ),
        );
    }

    private function webConfigPath(): string
    {
        return JPATH_ROOT . '/web.config';
    }

    private function joomlaWebConfig(string $extra): string
    {
        return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<configuration>
    <system.webServer>
        <rewrite>
            <rules>
                <rule name="Joomla! Rule 1" stopProcessing="true">
                    <match url="^(.*)$" ignoreCase="false" />
                    <action type="CustomResponse" url="index.php" statusCode="403" />
                </rule>
            </rules>
        </rewrite>
{$extra}
    </system.webServer>
</configuration>
XML;
    }
}
