<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace MySitesGuru\HealthChecker\Component\Administrator\Service;

\defined('_JEXEC') || die;

/**
 * Read-only view of the IIS server-level configuration file applicationHost.config.
 *
 * IIS merges a site's web.config with applicationHost.config, so URL Rewrite rules,
 * static content caching and other settings can be defined at server level and
 * never appear in the site's own web.config. A check that only reads web.config
 * then reports a false warning.
 *
 * The file lives in %windir%\System32\inetsrv\config\. IIS application pool
 * identities normally have no read access to it, so in most installations it
 * cannot be read from PHP at all. Callers must treat getEffectiveConfig() returning
 * null as "unknown", never as "not configured".
 *
 * When the file can be read, getEffectiveConfig() returns the parts that apply to
 * the current site: everything outside <location> elements (server-wide settings,
 * including URL Rewrite <globalRules>) plus every <location> whose path is the
 * current site's name. The site is identified by the INSTANCE_NAME server variable
 * and, failing that, by INSTANCE_ID matched against the <site> list.
 *
 * @since 3.10.2
 */
final class IisApplicationHostConfig
{
    /**
     * @param string $path       Absolute path to applicationHost.config
     * @param string $siteName   IIS site name ($_SERVER['INSTANCE_NAME']), '' when unknown
     * @param string $instanceId IIS site id ($_SERVER['INSTANCE_ID']), '' when unknown
     *
     * @since 3.10.2
     */
    public function __construct(
        private readonly string $path,
        private readonly string $siteName = '',
        private readonly string $instanceId = '',
    ) {}

    /**
     * Build an instance for the current request.
     *
     * @return self Reader pointing at %windir%\System32\inetsrv\config\applicationHost.config
     *
     * @since 3.10.2
     */
    public static function fromGlobals(): self
    {
        $windir = getenv('windir');

        if (! \is_string($windir) || $windir === '') {
            $windir = \is_string($_SERVER['WINDIR'] ?? null) ? $_SERVER['WINDIR'] : 'C:\\Windows';
        }

        $siteName = $_SERVER['INSTANCE_NAME'] ?? '';
        $instanceId = $_SERVER['INSTANCE_ID'] ?? '';

        return new self(
            rtrim($windir, '\\/') . '\\System32\\inetsrv\\config\\applicationHost.config',
            \is_string($siteName) ? $siteName : '',
            \is_scalar($instanceId) ? (string) $instanceId : '',
        );
    }

    /**
     * Get the configuration that applies to the current site, with comments removed.
     *
     * @return string|null The server-wide configuration plus this site's <location> blocks,
     *                     or null when the file does not exist or cannot be read
     *
     * @since 3.10.2
     */
    public function getEffectiveConfig(): ?string
    {
        // open_basedir or missing permissions make these emit warnings; unreadable means unknown
        if (! @is_file($this->path) || ! @is_readable($this->path)) {
            return null;
        }

        $content = @file_get_contents($this->path);

        if (! \is_string($content) || $content === '') {
            return null;
        }

        $content = preg_replace('/<!--.*?-->/s', '', $content) ?? $content;

        $siteName = $this->resolveSiteName($content);
        $siteSections = '';

        $serverWide = preg_replace_callback(
            '/<location\b([^>]*)>(.*?)<\/location>/is',
            static function (array $matches) use ($siteName, &$siteSections): string {
                $path = preg_match('/\bpath\s*=\s*"([^"]*)"/i', $matches[1], $pathMatch) === 1 ? $pathMatch[1] : '';

                // A location without a path, or with ".", applies to every site
                if ($path === '' || $path === '.' || ($siteName !== '' && strcasecmp($path, $siteName) === 0)) {
                    $siteSections .= $matches[2];
                }

                return '';
            },
            $content,
        ) ?? $content;

        return $serverWide . $siteSections;
    }

    /**
     * Work out the current site's name, from INSTANCE_NAME or from INSTANCE_ID and the <site> list.
     *
     * @param string $content applicationHost.config content
     *
     * @return string The site name, or '' when it cannot be determined
     */
    private function resolveSiteName(string $content): string
    {
        if ($this->siteName !== '') {
            return $this->siteName;
        }

        if ($this->instanceId === '') {
            return '';
        }

        if (preg_match_all('/<site\b([^>]*)>/i', $content, $sites) === false) {
            return '';
        }

        foreach ($sites[1] as $attributes) {
            if (preg_match('/\bid\s*=\s*"([^"]*)"/i', $attributes, $id) === 1
                && $id[1] === $this->instanceId
                && preg_match('/\bname\s*=\s*"([^"]*)"/i', $attributes, $name) === 1) {
                return $name[1];
            }
        }

        return '';
    }
}
