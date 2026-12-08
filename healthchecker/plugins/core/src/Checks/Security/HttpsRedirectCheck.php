<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * HTTPS Redirect Health Check
 *
 * This check verifies that HTTP traffic is properly redirected to HTTPS. It checks
 * Joomla's Force SSL setting and the redirect rules of the web server's per-site
 * configuration file: .htaccess on Apache and LiteSpeed, web.config on IIS.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Even if your site supports HTTPS, users may access it via HTTP from bookmarks,
 * links, or direct URL entry. Without a redirect, these connections remain unencrypted.
 * All HTTP traffic should be automatically redirected to HTTPS to ensure encryption
 * for all visitors.
 *
 * SERVER DETECTION:
 * The web server is detected via AbstractHealthCheck::getServerEnvironment().
 * - Apache, LiteSpeed, or undetectable: .htaccess is searched for redirect rules.
 * - IIS: .htaccess is ignored; web.config is searched for a URL Rewrite rule that
 *   redirects to https://, then applicationHost.config if it can be read.
 * - nginx and Caddy: no file is read. A redirect there lives in the server
 *   configuration, which Health Checker cannot inspect, and the messages say so
 *   instead of pointing at .htaccess.
 *
 * RESULT MEANINGS:
 *
 * GOOD: HTTPS redirect is properly configured either through Joomla's Force SSL
 *       setting (entire site) or via .htaccess or web.config redirect rules. All
 *       HTTP requests are redirected to secure HTTPS connections.
 *
 * WARNING: HTTPS is only enforced for administrator (Force SSL = 1), or the site
 *          uses HTTPS but no redirect was found for HTTP visitors. Configure
 *          Force SSL for the entire site or add a redirect rule for the server.
 *
 * CRITICAL: HTTPS redirect is not configured and the site is not using SSL. All
 *           traffic is unencrypted. Enable Force SSL in Global Configuration or
 *           configure a server redirect immediately.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Security;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Component\Administrator\Service\WebServer;

\defined('_JEXEC') || die;

final class HttpsRedirectCheck extends AbstractHealthCheck
{
    /**
     * Redirect found in .htaccess.
     */
    private const SOURCE_HTACCESS = 'htaccess';

    /**
     * Redirect found in the site's web.config.
     */
    private const SOURCE_WEB_CONFIG = 'web.config';

    /**
     * Redirect found in IIS applicationHost.config.
     */
    private const SOURCE_IIS_SERVER_CONFIG = 'applicationHost.config';

    /**
     * Get the unique identifier for this check.
     *
     * @return string The check slug in format 'security.https_redirect'
     */
    public function getSlug(): string
    {
        return 'security.https_redirect';
    }

    /**
     * Get the category this check belongs to.
     *
     * @return string The category identifier 'security'
     */
    public function getCategory(): string
    {
        return 'security';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Security/HttpsRedirectCheck.php';
    }

    /**
     * Perform the HTTPS redirect configuration check.
     *
     * Verifies that HTTP traffic is properly redirected to HTTPS to ensure all connections
     * are encrypted. Checks Joomla's Force SSL setting and the redirect rules of the
     * detected web server's configuration file. Even if a site supports HTTPS, users may
     * access it via HTTP from bookmarks or links, leaving those connections unencrypted
     * without a proper redirect.
     *
     * @return HealthCheckResult CRITICAL if no HTTPS redirect is configured and site is not using SSL,
     *                          WARNING if Force SSL is admin-only or HTTPS is used without redirect,
     *                          GOOD if HTTPS redirect is properly configured via Force SSL or server rules
     */
    protected function performCheck(): HealthCheckResult
    {
        // Get Force SSL setting: 0 = None, 1 = Administrator only, 2 = Entire site
        $forceSsl = (int) Factory::getApplication()->get('force_ssl', 0);
        // Check if current connection is using HTTPS
        $isHttps = Uri::getInstance()->isSsl();

        $webServer = $this->getServerEnvironment()
            ->getWebServer();

        // Set to false by findIisRedirect() when applicationHost.config is unreadable
        $iisServerConfigReadable = true;
        $redirectSource = match (true) {
            $webServer->readsHtaccess() => $this->hasHtaccessRedirect() ? self::SOURCE_HTACCESS : null,
            $webServer === WebServer::Iis => $this->findIisRedirect($iisServerConfigReadable),
            default => null,
        };
        $hasServerRedirect = $redirectSource !== null;

        // Force SSL enabled for entire site and currently using HTTPS - optimal
        if ($forceSsl === 2 && $isHttps) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD'));
        }

        // Force SSL enabled but not currently on HTTPS - certificate issue
        if ($forceSsl === 2 && ! $isHttps) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING'));
        }

        // Server redirect configured and currently using HTTPS
        if ($hasServerRedirect && $isHttps) {
            return $this->good(Text::_(match ($redirectSource) {
                self::SOURCE_WEB_CONFIG => 'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD_IIS',
                self::SOURCE_IIS_SERVER_CONFIG => 'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD_IIS_SERVER_CONFIG',
                default => 'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD_2',
            }));
        }

        // Force SSL only for administrator - frontend not protected
        if ($forceSsl === 1) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING_2'));
        }

        // Not using HTTPS and no redirect configured - critical security issue
        if (! $isHttps && $forceSsl === 0 && ! $hasServerRedirect) {
            if ($webServer->readsHtaccess()) {
                return $this->critical(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_CRITICAL'));
            }

            return $this->critical(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_CRITICAL_SERVER',
                    $webServer->getLabel(),
                ),
            );
        }

        // Using HTTPS but no automatic redirect found - users can still access via HTTP
        if ($isHttps && $forceSsl === 0 && ! $hasServerRedirect) {
            return $this->warning($this->noRedirectWarning($webServer, $iisServerConfigReadable));
        }

        // Fallback for any other configuration state
        return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_GOOD_3'));
    }

    /**
     * Describe a site served over HTTPS with Force SSL off and no redirect found.
     *
     * @param WebServer $webServer               The detected web server
     * @param bool      $iisServerConfigReadable Whether IIS applicationHost.config could be read
     *
     * @return string The translated warning
     */
    private function noRedirectWarning(WebServer $webServer, bool $iisServerConfigReadable): string
    {
        if ($webServer->readsHtaccess()) {
            return Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING_3');
        }

        if ($webServer === WebServer::Iis) {
            $warning = Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING_3_IIS');

            if (! $iisServerConfigReadable) {
                $warning .= ' ' . Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_IIS_SERVER_CONFIG_UNREADABLE');
            }

            return $warning;
        }

        return Text::sprintf(
            'COM_HEALTHCHECKER_CHECK_SECURITY_HTTPS_REDIRECT_WARNING_3_NO_HTACCESS',
            $webServer->getLabel(),
        );
    }

    /**
     * Whether .htaccess contains common mod_rewrite HTTP to HTTPS redirect patterns.
     *
     * @return bool True when a redirect pattern is found
     */
    private function hasHtaccessRedirect(): bool
    {
        $htaccessPath = JPATH_ROOT . '/.htaccess';

        if (! file_exists($htaccessPath)) {
            return false;
        }

        $htaccessContent = file_get_contents($htaccessPath);

        if ($htaccessContent === false) {
            return false;
        }

        return stripos($htaccessContent, 'RewriteCond %{HTTPS}') !== false
            || stripos($htaccessContent, 'RewriteRule ^(.*)$ https://') !== false
            || stripos($htaccessContent, 'https://%{HTTP_HOST}') !== false;
    }

    /**
     * Look for an IIS URL Rewrite rule that redirects to HTTPS.
     *
     * web.config is read first, then the server-level applicationHost.config,
     * which IIS merges into every site but application pools usually cannot read.
     *
     * @param bool $serverConfigReadable Set to false when applicationHost.config had to be
     *                                   consulted and could not be read
     *
     * @return string|null Where the redirect was found, or null when none was found
     */
    private function findIisRedirect(bool &$serverConfigReadable): ?string
    {
        $webConfigPath = JPATH_ROOT . '/web.config';

        if (file_exists($webConfigPath)) {
            $webConfigContent = file_get_contents($webConfigPath);

            if (is_string($webConfigContent)
                && $this->hasIisHttpsRedirectRule(preg_replace('/<!--.*?-->/s', '', $webConfigContent) ?? '')) {
                return self::SOURCE_WEB_CONFIG;
            }
        }

        $serverConfig = $this->getServerEnvironment()
            ->getIisApplicationHostConfig()
            ->getEffectiveConfig();

        if ($serverConfig === null) {
            $serverConfigReadable = false;

            return null;
        }

        return $this->hasIisHttpsRedirectRule($serverConfig) ? self::SOURCE_IIS_SERVER_CONFIG : null;
    }

    /**
     * Whether IIS configuration XML has a rewrite rule whose action redirects to https://.
     *
     * @param string $config Configuration XML with comments removed
     *
     * @return bool True when a <rule> contains <action type="Redirect" url="https://...">
     */
    private function hasIisHttpsRedirectRule(string $config): bool
    {
        if (preg_match_all('/<rule\b[^>]*>(.*?)<\/rule>/is', $config, $rules) < 1) {
            return false;
        }

        foreach ($rules[1] as $rule) {
            if (preg_match_all('/<action\b([^>]*)>/i', $rule, $actions) < 1) {
                continue;
            }

            foreach ($actions[1] as $attributes) {
                if (preg_match('/\btype\s*=\s*"Redirect"/i', $attributes) === 1
                    && preg_match('/\burl\s*=\s*"https:\/\//i', $attributes) === 1) {
                    return true;
                }
            }
        }

        return false;
    }
}
