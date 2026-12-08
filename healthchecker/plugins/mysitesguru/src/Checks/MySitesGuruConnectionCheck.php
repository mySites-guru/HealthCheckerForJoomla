<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * mySites.guru Connection Health Check
 *
 * This check verifies whether the site is connected to mySites.guru monitoring
 * by looking for the bfnetwork plugin folder in the filesystem and confirming
 * that the bfnetwork system plugin is enabled in Joomla.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * mySites.guru provides 24/7 automated monitoring of your Joomla site's health,
 * security updates, and performance. Sites connected to mySites.guru benefit
 * from proactive alerting when issues arise, without needing to manually run
 * health checks.
 *
 * RESULT MEANINGS:
 *
 * GOOD: The bfnetwork plugin folder exists at plugins/system/bfnetwork and the
 *       plugin is enabled. Your site is connected to mySites.guru monitoring.
 *
 * WARNING (not found): No bfnetwork plugin folder detected. Consider connecting
 *                      your site to monitor unlimited Joomla sites from one dashboard.
 *
 * WARNING (disabled): The bfnetwork folder exists, but the plugin is disabled or
 *                     not registered in the extensions table, so mySites.guru
 *                     cannot reach the site. Enable the plugin or reinstall the connector.
 *
 * CRITICAL: This check does not return critical status.
 */

namespace MySitesGuru\HealthChecker\Plugin\MySitesGuru\Checks;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

/**
 * mySites.guru Connection Health Check
 *
 * Verifies whether this Joomla site is connected to mySites.guru monitoring service
 * by checking for the bfnetwork plugin folder and that the plugin is enabled.
 *
 * @subpackage  HealthChecker.MySitesGuru.Checks
 * @since       1.0.0
 */
final class MySitesGuruConnectionCheck extends AbstractHealthCheck
{
    /**
     * Path to the bfnetwork plugin folder (injectable for testing).
     */
    private ?string $bfnetworkPath = null;

    /**
     * Set the bfnetwork path for testing purposes.
     */
    public function setBfnetworkPath(string $path): void
    {
        $this->bfnetworkPath = $path;
    }

    /**
     * Get the bfnetwork plugin path.
     */
    private function getBfnetworkPath(): string
    {
        return $this->bfnetworkPath ?? JPATH_ROOT . '/plugins/system/bfnetwork';
    }

    /**
     * Returns the unique identifier for this health check.
     *
     * The slug follows the pattern: {provider}.{check_name}
     * Used for language key generation and check identification.
     *
     * @return string Check slug in format 'mysitesguru.connection'
     *
     * @since 1.0.0
     */
    public function getSlug(): string
    {
        return 'mysitesguru.connection';
    }

    /**
     * Returns the category this check belongs to.
     *
     * Must match a category slug registered via CollectCategoriesEvent.
     * In this case, the custom 'mysitesguru' category registered by
     * MySitesGuruPlugin::onCollectCategories().
     *
     * @return string Category slug 'mysitesguru'
     *
     * @since 1.0.0
     */
    public function getCategory(): string
    {
        return 'mysitesguru';
    }

    /**
     * Returns the provider identifier for this check.
     *
     * Must match a provider slug registered via CollectProvidersEvent.
     * Used for attribution display in the Health Checker UI.
     *
     * @return string Provider slug 'mysitesguru'
     *
     * @since 1.0.0
     */
    public function getProvider(): string
    {
        return 'mysitesguru';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/mysitesguru/src/Checks/MySitesGuruConnectionCheck.php';
    }

    public function getActionUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://mysites.guru';
    }

    /**
     * Performs the actual health check logic.
     *
     * Checks if the site is connected to mySites.guru by looking for the
     * bfnetwork plugin folder at plugins/system/bfnetwork and confirming that
     * the plugin is enabled in the #__extensions table.
     *
     * Check logic flow:
     * 1. If folder not found -> WARNING (not connected)
     * 2. If folder exists but the plugin is disabled or not registered -> WARNING (disabled)
     * 3. If folder exists and the plugin is enabled -> GOOD (connected)
     *
     * Result scenarios:
     * - GOOD: The bfnetwork plugin folder exists and the plugin is enabled
     * - WARNING (not found): No bfnetwork plugin folder detected
     * - WARNING (disabled): The folder exists but the plugin is disabled or not registered
     *
     * @return HealthCheckResult Result object containing status and description
     *
     * @since 1.0.0
     */
    protected function performCheck(): HealthCheckResult
    {
        $bfnetworkPath = $this->getBfnetworkPath();

        if (! is_dir($bfnetworkPath)) {
            return $this->warning(Text::_('PLG_HEALTHCHECKER_MYSITESGURU_CHECK_MYSITESGURU_CONNECTION_WARNING'));
        }

        if (! $this->isBfnetworkPluginEnabled()) {
            return $this->warning(
                Text::_('PLG_HEALTHCHECKER_MYSITESGURU_CHECK_MYSITESGURU_CONNECTION_WARNING_DISABLED'),
            );
        }

        return $this->good(Text::_('PLG_HEALTHCHECKER_MYSITESGURU_CHECK_MYSITESGURU_CONNECTION_GOOD'));
    }

    /**
     * Whether the bfnetwork system plugin is registered and enabled in #__extensions.
     *
     * A leftover folder after a partial uninstall, or a plugin switched off in
     * Plugin Manager, means mySites.guru cannot reach the site even though the
     * files are still present.
     */
    private function isBfnetworkPluginEnabled(): bool
    {
        $database = $this->requireDatabase();

        $query = $database->getQuery(true)
            ->select('COUNT(*)')
            ->from($database->quoteName('#__extensions'))
            ->where($database->quoteName('type') . ' = ' . $database->quote('plugin'))
            ->where($database->quoteName('folder') . ' = ' . $database->quote('system'))
            ->where($database->quoteName('element') . ' = ' . $database->quote('bfnetwork'))
            ->where($database->quoteName('enabled') . ' = 1');

        return (int) $database->setQuery($query)
            ->loadResult() > 0;
    }
}
