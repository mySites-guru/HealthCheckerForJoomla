<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace MySitesGuru\HealthChecker\Component\Administrator\Service;

use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') || die;

/**
 * Resolves site-relative media URLs (such as provider and category logos)
 * against the Joomla site root.
 *
 * Plugins register logos as paths like "/media/plg_foo/logo.png" or
 * "media/plg_foo/logo.png". Rendered as-is in the administrator, those paths
 * break when Joomla is installed in a subdirectory (e.g. http://localhost/mysite/):
 * "/media/..." points at the web server root, and "media/..." resolves under
 * /administrator/. This resolver prefixes such paths with the site's base path
 * so they work in every install location.
 *
 * Absolute URLs (with a scheme such as https: or data:), protocol-relative
 * URLs ("//cdn.example.com/..."), explicit relative paths ("../...") and paths
 * that already start with the site's base path are returned unchanged.
 *
 * @since 3.9.11
 */
final class MediaUrlResolver
{
    /**
     * Resolve a media URL against the current site root.
     *
     * @param string|null $url The URL or path to resolve
     *
     * @return string|null The resolved URL, or null/empty input unchanged
     *
     * @since 3.9.11
     */
    public static function resolve(?string $url): ?string
    {
        return self::resolveAgainst($url, Uri::root(true));
    }

    /**
     * Resolve a media URL against an explicit site base path.
     *
     * @param string|null $url      The URL or path to resolve
     * @param string      $basePath The site's base path without trailing slash
     *                              (e.g. "" for a domain root, "/mysite" for a subdirectory)
     *
     * @return string|null The resolved URL, or null/empty input unchanged
     *
     * @since 3.9.11
     */
    public static function resolveAgainst(?string $url, string $basePath): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);

        if ($url === '') {
            return $url;
        }

        // Absolute URL with a scheme (https:, http:, data:, ...) or protocol-relative URL
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url) === 1 || str_starts_with($url, '//')) {
            return $url;
        }

        // Explicit relative path chosen by the plugin author
        if (str_starts_with($url, '../')) {
            return $url;
        }

        $basePath = rtrim($basePath, '/');

        // Already includes the site base path
        if ($basePath !== '' && str_starts_with($url, $basePath . '/')) {
            return $url;
        }

        if (str_starts_with($url, './')) {
            $url = substr($url, 2);
        }

        return $basePath . '/' . ltrim($url, '/');
    }
}
