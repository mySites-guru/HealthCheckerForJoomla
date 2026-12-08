<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * .htaccess Protection Health Check
 *
 * This check verifies that the web server's per-site protection file exists and
 * is properly configured: .htaccess on Apache and LiteSpeed, web.config on IIS.
 * These files provide URL rewriting, access controls, and security headers.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Joomla ships with htaccess.txt (Apache) and web.config.txt (IIS), which must be
 * renamed to .htaccess or web.config to take effect. They block direct access to
 * sensitive files, enable SEF URLs, and prevent many common attack vectors.
 * IIS and nginx ignore .htaccess entirely, so on those servers a present .htaccess
 * gives no protection at all and must not be reported as such.
 *
 * SERVER DETECTION:
 * The web server is detected via AbstractHealthCheck::getServerEnvironment().
 * - Apache, LiteSpeed, or undetectable: .htaccess is checked.
 * - IIS: web.config is checked for URL Rewrite rules and Request Filtering.
 * - nginx and Caddy: no per-directory file is read; the check reports that the
 *   equivalent rules must live in the server configuration, which it cannot read.
 *
 * RESULT MEANINGS:
 *
 * GOOD: Apache/LiteSpeed: .htaccess exists and has RewriteEngine configured.
 *       IIS: web.config exists and has URL Rewrite rules (with a recommendation
 *       to add Request Filtering hidden segments if none are configured), or
 *       the rules are defined at server level in applicationHost.config.
 *       nginx/Caddy: not applicable; the result explains where the rules belong.
 *
 * WARNING: Apache/LiteSpeed: .htaccess is missing, empty, or lacks RewriteEngine.
 *          IIS: web.config is missing (rename web.config.txt), empty, or has no
 *          URL Rewrite rules, and none were found in applicationHost.config.
 *          When applicationHost.config cannot be read (the usual case, because
 *          application pools lack permission), the warning says that server-level
 *          rules could not be checked and should be confirmed in IIS Manager.
 *
 * CRITICAL: Not applicable for this check.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Security;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Component\Administrator\Service\WebServer;

\defined('_JEXEC') || die;

final class HtaccessProtectionCheck extends AbstractHealthCheck
{
    /**
     * Get the unique identifier for this check.
     *
     * @return string The check slug in format 'security.htaccess_protection'
     */
    public function getSlug(): string
    {
        return 'security.htaccess_protection';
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
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Security/HtaccessProtectionCheck.php';
    }

    /**
     * Perform the server protection file check.
     *
     * Dispatches on the detected web server: IIS gets a web.config check, nginx
     * and Caddy get a not-applicable explanation, and everything else (Apache,
     * LiteSpeed, or a server that cannot be detected) keeps the .htaccess check.
     *
     * @return HealthCheckResult WARNING if the protection file is missing, empty, or lacks rewrite rules,
     *                          GOOD if it appears properly configured or the check does not apply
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
                    'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_GOOD_NO_HTACCESS',
                    $webServer->getLabel(),
                ),
            );
        }

        return $this->checkHtaccess();
    }

    /**
     * Check .htaccess for Apache and LiteSpeed.
     *
     * Joomla ships htaccess.txt that must be renamed to .htaccess to take effect.
     *
     * @return HealthCheckResult WARNING if .htaccess is missing, empty, or missing RewriteEngine,
     *                          GOOD if .htaccess exists and appears properly configured
     */
    private function checkHtaccess(): HealthCheckResult
    {
        // .htaccess must be in the site root directory
        $htaccessPath = JPATH_ROOT . '/.htaccess';

        // File doesn't exist - needs to be created from htaccess.txt
        if (! file_exists($htaccessPath)) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING'));
        }

        // Read .htaccess content to check configuration
        $htaccessContent = file_get_contents($htaccessPath);

        // Empty file or read error - no protection rules in place
        if (in_array($htaccessContent, ['', '0', false], true)) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_2'));
        }

        // Check for basic security rules - RewriteEngine is core to Joomla's .htaccess
        $hasRewriteEngine = stripos($htaccessContent, 'RewriteEngine') !== false;

        // Missing RewriteEngine - SEF URLs and many protections won't work
        if (! $hasRewriteEngine) {
            return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_3'));
        }

        // File exists with RewriteEngine enabled - basic protection in place
        return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_GOOD'));
    }

    /**
     * Check web.config for IIS.
     *
     * IIS ignores .htaccess. Joomla ships web.config.txt, whose URL Rewrite rules
     * block common exploit query strings and route SEF URLs; it must be renamed to
     * web.config and needs the IIS URL Rewrite module. Request Filtering hidden
     * segments are recommended on top of that to deny direct access to folders
     * such as logs, tmp, and cache.
     *
     * IIS merges web.config with the server-level applicationHost.config, so the
     * rewrite rules may live there instead. When web.config has none, the server
     * file is read if the application pool is allowed to; if it is not, the
     * warning says so instead of claiming the rules are missing.
     *
     * @return HealthCheckResult WARNING if no rewrite rules are found in web.config or applicationHost.config,
     *                          GOOD if rewrite rules are present in either
     */
    private function checkWebConfig(): HealthCheckResult
    {
        $webConfigPath = JPATH_ROOT . '/web.config';

        if (! file_exists($webConfigPath)) {
            return $this->iisWarningUnlessServerRules(
                'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS',
            );
        }

        $webConfigContent = file_get_contents($webConfigPath);

        if (in_array($webConfigContent, ['', '0', false], true)) {
            return $this->iisWarningUnlessServerRules(
                'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS_2',
            );
        }

        // Ignore commented-out sections so a disabled rule set is not reported as protection
        $webConfigContent = preg_replace('/<!--.*?-->/s', '', $webConfigContent) ?? $webConfigContent;

        if (! $this->hasRewriteRules($webConfigContent)) {
            return $this->iisWarningUnlessServerRules(
                'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS_3',
            );
        }

        $hasRequestFiltering = stripos($webConfigContent, '<requestFiltering') !== false
            && stripos($webConfigContent, '<hiddenSegments') !== false;

        if (! $hasRequestFiltering) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_GOOD_IIS_2'));
        }

        return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_GOOD_IIS'));
    }

    /**
     * Fall back to applicationHost.config when web.config has no rewrite rules.
     *
     * @param string $warningKey Language key describing what is wrong with web.config
     *
     * @return HealthCheckResult GOOD if applicationHost.config has rewrite rules for this site,
     *                          WARNING otherwise; the warning adds that server-level rules could
     *                          not be checked when applicationHost.config is unreadable
     */
    private function iisWarningUnlessServerRules(string $warningKey): HealthCheckResult
    {
        $serverConfig = $this->getServerEnvironment()
            ->getIisApplicationHostConfig()
            ->getEffectiveConfig();

        if ($serverConfig === null) {
            return $this->warning(
                Text::_($warningKey) . ' ' . Text::_(
                    'COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_WARNING_IIS_SERVER_CONFIG_UNREADABLE',
                ),
            );
        }

        if ($this->hasRewriteRules($serverConfig)) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SECURITY_HTACCESS_PROTECTION_GOOD_IIS_SERVER_CONFIG'));
        }

        return $this->warning(Text::_($warningKey));
    }

    /**
     * Whether IIS configuration XML contains at least one inbound URL Rewrite rule.
     *
     * Only <rules> (site level) and <globalRules> (server level) inside <rewrite>
     * count; <outboundRules> rewrite responses and give no request protection.
     *
     * @param string $config Configuration XML with comments already removed
     *
     * @return bool True when an inbound rewrite rule list contains a <rule> element
     */
    private function hasRewriteRules(string $config): bool
    {
        if (preg_match_all('/<rewrite\b[^>]*>(.*?)<\/rewrite>/is', $config, $rewriteSections) < 1) {
            return false;
        }

        foreach ($rewriteSections[1] as $rewriteSection) {
            if (preg_match_all('/<(rules|globalRules)\b[^>]*>(.*?)<\/\1>/is', $rewriteSection, $ruleLists) < 1) {
                continue;
            }

            foreach ($ruleLists[2] as $ruleList) {
                if (preg_match('/<rule[\s>\/]/i', $ruleList) === 1) {
                    return true;
                }
            }
        }

        return false;
    }
}
