<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Browser Cache Health Check
 *
 * This check examines the web server's per-site configuration file for browser
 * caching directives that instruct browsers to cache static assets like images,
 * CSS, and JavaScript: .htaccess on Apache and LiteSpeed, web.config on IIS.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Browser caching allows static assets to be stored locally in the visitor's
 * browser. On subsequent visits, these assets load from cache instead of being
 * re-downloaded, dramatically improving page load times for returning visitors
 * and reducing server bandwidth usage.
 *
 * SERVER DETECTION:
 * The web server is detected via AbstractHealthCheck::getServerEnvironment().
 * - Apache, LiteSpeed, or undetectable: .htaccess is checked.
 * - IIS: .htaccess is ignored; web.config is checked for <clientCache> in
 *   <staticContent> or a Cache-Control custom header, then applicationHost.config
 *   if it can be read.
 * - nginx and Caddy: no per-directory file is read; the check reports that
 *   caching belongs in the server configuration, which it cannot read.
 *
 * RESULT MEANINGS:
 *
 * GOOD: Browser caching rules are configured using Expires headers and/or
 * Cache-Control headers (.htaccess) or clientCache / Cache-Control (IIS).
 * nginx/Caddy: not applicable; the result explains where the rules belong.
 *
 * WARNING: No browser caching rules detected, or the configuration file is
 * missing or empty. Consider adding caching rules for static asset types
 * (images, CSS, JavaScript, fonts).
 *
 * CRITICAL: This check does not return CRITICAL status.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Performance;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Component\Administrator\Service\WebServer;

\defined('_JEXEC') || die;

final class BrowserCacheCheck extends AbstractHealthCheck
{
    /**
     * Get the unique identifier for this health check.
     *
     * @return string The check slug in format 'performance.browser_cache'
     */
    public function getSlug(): string
    {
        return 'performance.browser_cache';
    }

    /**
     * Get the category this check belongs to.
     *
     * @return string The category identifier 'performance'
     */
    public function getCategory(): string
    {
        return 'performance';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Performance/BrowserCacheCheck.php';
    }

    /**
     * Perform the browser cache health check.
     *
     * Dispatches on the detected web server: IIS gets a web.config check, nginx
     * and Caddy get a not-applicable explanation, and everything else (Apache,
     * LiteSpeed, or a server that cannot be detected) keeps the .htaccess check.
     *
     * @return HealthCheckResult The result indicating browser caching configuration status
     */
    protected function performCheck(): HealthCheckResult
    {
        $webServer = $this->getServerEnvironment()
            ->getWebServer();

        if ($webServer === WebServer::Iis) {
            return $this->checkWebConfig();
        }

        if (! $webServer->readsHtaccess()) {
            return $this->good(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_GOOD_NO_HTACCESS',
                    $webServer->getLabel(),
                ),
            );
        }

        return $this->checkHtaccess();
    }

    /**
     * Check .htaccess for Apache browser caching directives.
     *
     * The check looks for these Apache directives:
     * - ExpiresByType or ExpiresDefault (mod_expires)
     * - Cache-Control headers
     * - mod_expires module references
     *
     * @return HealthCheckResult GOOD when Expires and/or Cache-Control rules are found,
     *                          WARNING when no caching rules are found or mod_expires is referenced without rules
     */
    private function checkHtaccess(): HealthCheckResult
    {
        $htaccessPath = JPATH_ROOT . '/.htaccess';

        // .htaccess file must exist to configure browser caching
        if (! file_exists($htaccessPath)) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING'));
        }

        $htaccessContent = file_get_contents($htaccessPath);

        // Ensure .htaccess has content to analyze
        if (in_array($htaccessContent, ['', '0', false], true)) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_2'));
        }

        // Check for common browser caching directives (case-insensitive)
        $hasExpires = stripos($htaccessContent, 'ExpiresByType') !== false
            || stripos($htaccessContent, 'ExpiresDefault') !== false;
        $hasCacheControl = stripos($htaccessContent, 'Cache-Control') !== false;
        $hasModExpires = stripos($htaccessContent, 'mod_expires') !== false;

        // Active caching directives found - build descriptive message
        if ($hasExpires || $hasCacheControl) {
            $methods = [];

            if ($hasExpires) {
                $methods[] = 'Expires headers';
            }

            if ($hasCacheControl) {
                $methods[] = 'Cache-Control headers';
            }

            return $this->good(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_GOOD', implode(' and ', $methods)),
            );
        }

        // mod_expires module referenced but no actual caching rules
        if ($hasModExpires) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_3'));
        }

        // No browser caching configuration found
        return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_4'));
    }

    /**
     * Check web.config, then applicationHost.config, for IIS browser caching.
     *
     * IIS sets browser caching with <staticContent><clientCache cacheControlMode=
     * "UseMaxAge" | "UseExpires"> or with a Cache-Control entry in
     * <httpProtocol><customHeaders>. Both can be defined server-wide in
     * applicationHost.config, which application pools usually cannot read; the
     * warning then says so instead of claiming caching is missing.
     *
     * @return HealthCheckResult GOOD when caching is configured, WARNING otherwise
     */
    private function checkWebConfig(): HealthCheckResult
    {
        $webConfigPath = JPATH_ROOT . '/web.config';
        $webConfigContent = file_exists($webConfigPath) ? file_get_contents($webConfigPath) : false;

        if (is_string($webConfigContent) && $webConfigContent !== '') {
            $methods = $this->findIisCachingMethods(preg_replace('/<!--.*?-->/s', '', $webConfigContent) ?? '');

            if ($methods !== []) {
                return $this->good(
                    Text::sprintf(
                        'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_GOOD_IIS',
                        implode(', ', $methods),
                    ),
                );
            }
        }

        $warning = Text::_(match (true) {
            ! file_exists($webConfigPath) => 'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_IIS',
            in_array(
                $webConfigContent,
                ['', false],
                true,
            ) => 'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_IIS_2',
            default => 'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_WARNING_IIS_3',
        });

        $serverConfig = $this->getServerEnvironment()
            ->getIisApplicationHostConfig()
            ->getEffectiveConfig();

        if ($serverConfig === null) {
            return $this->warning(
                $warning . ' ' . Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_IIS_SERVER_CONFIG_UNREADABLE'),
            );
        }

        $methods = $this->findIisCachingMethods($serverConfig);

        if ($methods !== []) {
            return $this->good(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_PERFORMANCE_BROWSER_CACHE_GOOD_IIS_SERVER_CONFIG',
                    implode(', ', $methods),
                ),
            );
        }

        return $this->warning($warning);
    }

    /**
     * Find IIS browser caching settings in configuration XML.
     *
     * @param string $config Configuration XML with comments removed
     *
     * @return list<string> Names of the caching methods found, empty when none
     */
    private function findIisCachingMethods(string $config): array
    {
        $methods = [];

        if (preg_match_all('/<clientCache\b([^>]*)>/i', $config, $clientCaches) > 0) {
            foreach ($clientCaches[1] as $attributes) {
                if (preg_match('/\bcacheControlMode\s*=\s*"(UseMaxAge|UseExpires)"/i', $attributes) === 1) {
                    $methods[] = 'clientCache';

                    break;
                }
            }
        }

        if (preg_match('/<add\b[^>]*\bname\s*=\s*"Cache-Control"[^>]*>/i', $config, $header) === 1
            && preg_match('/\bvalue\s*=\s*"[^"]*(max-age|s-maxage|public|immutable)/i', $header[0]) === 1) {
            $methods[] = 'Cache-Control headers';
        }

        return $methods;
    }
}
