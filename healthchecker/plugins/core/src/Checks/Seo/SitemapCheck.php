<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * XML Sitemap Health Check
 *
 * This check discovers the site's XML sitemaps the same way search engines do:
 * by reading the "Sitemap:" directives in robots.txt. The first five declared
 * sitemaps are validated (a sitemap on this site is read from disk when it is a
 * physical XML file, otherwise fetched). Only when robots.txt declares no sitemap at all does the
 * check fall back to looking for a sitemap at common locations (/sitemap.xml on
 * disk, then /sitemap.xml, /xml-sitemap and /xml-sitemap.xml over HTTP).
 *
 * WHY THIS CHECK IS IMPORTANT:
 * An XML sitemap is a roadmap for search engines, listing all important pages
 * on your site. It helps search engines discover new content faster, understand
 * your site structure, and ensures pages don't get missed during crawling.
 * Sitemap extensions (e.g. OSMap, PWT Sitemap) often serve the sitemap from a
 * non-standard URL and announce it with a "Sitemap:" line in robots.txt, which
 * is the standard way for crawlers to find it.
 *
 * RESULT MEANINGS:
 *
 * GOOD: every sitemap declared in robots.txt is reachable and contains valid
 * XML with a urlset or sitemapindex root.
 * Also GOOD when robots.txt declares no sitemap but a valid sitemap is found at
 * a common location; the message then recommends adding a "Sitemap:" line.
 *
 * WARNING: at least one sitemap declared in robots.txt is unreachable or
 * invalid; the broken URLs are listed with the reason, together with any valid
 * ones (the common locations are not used to hide this), or
 * robots.txt declares no sitemap (or does not exist) and no valid sitemap was
 * found at any common location.
 *
 * CRITICAL: This check does not return critical status.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Seo;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class SitemapCheck extends AbstractHealthCheck
{
    private const HTTP_TIMEOUT_SECONDS = 10;

    /**
     * Common sitemap URL paths tried only when robots.txt declares no sitemap.
     *
     * Extensions like PWT Sitemap use Joomla menu aliases (e.g. /xml-sitemap)
     * instead of a physical sitemap.xml file.
     *
     * @var list<string>
     */
    private const FALLBACK_SITEMAP_PATHS = ['sitemap.xml', 'xml-sitemap', 'xml-sitemap.xml'];

    private const MAX_DECLARED_SITEMAPS = 5;

    private const MAX_PARSE_BYTES = 10 * 1024 * 1024;

    private const PROBLEM_EMPTY = 'empty';

    private const PROBLEM_INVALID_XML = 'invalid_xml';

    private const PROBLEM_NOT_SITEMAP = 'not_sitemap';

    /**
     * Get the unique slug identifier for this check.
     *
     * @return string The check slug in format 'seo.sitemap'
     */
    public function getSlug(): string
    {
        return 'seo.sitemap';
    }

    /**
     * Get the category this check belongs to.
     *
     * @return string The category slug 'seo'
     */
    public function getCategory(): string
    {
        return 'seo';
    }

    public function getDocsUrl(?HealthStatus $healthStatus = null): string
    {
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Seo/SitemapCheck.php';
    }

    /**
     * Perform the XML sitemap health check.
     *
     * Reads robots.txt (from disk, or over HTTP when there is no physical file),
     * collects every "Sitemap:" directive and validates each declared sitemap.
     * When robots.txt declares no sitemap, falls back to the common locations.
     *
     * @return HealthCheckResult The check result with status and description
     */
    protected function performCheck(): HealthCheckResult
    {
        $robotsContent = $this->getRobotsTxtContent();
        $declaredSitemaps = $robotsContent === null ? [] : $this->parseSitemapDirectives($robotsContent);

        if ($declaredSitemaps !== []) {
            return $this->checkDeclaredSitemaps($declaredSitemaps);
        }

        return $this->checkFallbackLocations();
    }

    /**
     * Read robots.txt from the site root, or fetch it over HTTP when there is no
     * physical file (some extensions generate robots.txt dynamically).
     *
     * @return string|null The robots.txt content, or null when it is not available
     */
    private function getRobotsTxtContent(): ?string
    {
        $robotsPath = JPATH_ROOT . '/robots.txt';

        if (file_exists($robotsPath)) {
            $content = @file_get_contents($robotsPath);

            return $content === false ? null : $content;
        }

        try {
            $response = $this->getHttpClient()
                ->get(Uri::root() . 'robots.txt', [], self::HTTP_TIMEOUT_SECONDS);
        } catch (\Throwable) {
            return null;
        }

        return $response->code === 200 ? $response->body : null;
    }

    /**
     * Extract all sitemap URLs declared in robots.txt.
     *
     * The directive name is case-insensitive, may appear anywhere in the file
     * (it is not tied to a User-agent group) and may be repeated. Comments are
     * ignored, duplicates are removed and a leading UTF-8 BOM is stripped. Values are
     * returned as written; the protocol requires a full URL and non-http(s) values
     * are reported as broken by the caller.
     *
     * @return list<string> The declared sitemap values in the order they appear
     */
    private function parseSitemapDirectives(string $robotsContent): array
    {
        $urls = [];

        $robotsContent = preg_replace('/^\xEF\xBB\xBF/', '', $robotsContent) ?? $robotsContent;

        foreach (preg_split('/\R/', $robotsContent) ?: [] as $line) {
            $line = trim(explode('#', $line, 2)[0]);

            if (preg_match('/^sitemap\s*:\s*(\S+)/i', $line, $matches) !== 1) {
                continue;
            }

            $urls[$matches[1]] = true;
        }

        return array_keys($urls);
    }

    /**
     * Validate the first few sitemaps declared in robots.txt.
     *
     * @param list<string> $declaredSitemaps
     */
    private function checkDeclaredSitemaps(array $declaredSitemaps): HealthCheckResult
    {
        $validSitemaps = [];
        $brokenSitemaps = [];
        $unchecked = max(0, \count($declaredSitemaps) - self::MAX_DECLARED_SITEMAPS);
        $note = $unchecked > 0
            ? ' ' . Text::sprintf('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_NOTE_LIMITED', $unchecked)
            : '';

        foreach (\array_slice($declaredSitemaps, 0, self::MAX_DECLARED_SITEMAPS) as $declaredSitemap) {
            $problem = preg_match('#^https?://#i', $declaredSitemap) === 1
                ? $this->fetchAndValidate($declaredSitemap)
                : Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_PROBLEM_NOT_FULL_URL');

            if ($problem === null) {
                $validSitemaps[] = $declaredSitemap;
            } else {
                $brokenSitemaps[] = htmlspecialchars($declaredSitemap) . ' (' . $problem . ')';
            }
        }

        if ($validSitemaps === []) {
            return $this->warning(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_WARNING_ROBOTS', $this->toList($brokenSitemaps))
                . $note,
            );
        }

        $validList = $this->toList(array_map(htmlspecialchars(...), $validSitemaps));

        if ($brokenSitemaps === []) {
            return $this->good(Text::sprintf('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_GOOD_ROBOTS', $validList) . $note);
        }

        return $this->warning(
            Text::sprintf(
                'COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_WARNING_ROBOTS_PARTIAL',
                $validList,
                $this->toList($brokenSitemaps),
            ) . $note,
        );
    }

    /**
     * Validate a declared sitemap URL.
     *
     * A URL on this site that maps to a physical XML file is read from disk, so
     * hosts that block loopback requests, basic-auth sites and WAFs do not cause
     * false warnings. Anything else is fetched; Joomla's HTTP client follows
     * redirects automatically.
     *
     * @return string|null A translated description of the problem, or null if the sitemap is valid
     */
    private function fetchAndValidate(string $url): ?string
    {
        $localContent = $this->readLocalSitemap($url);

        if ($localContent !== null) {
            return $this->describeProblem($this->findSitemapProblem($localContent));
        }

        try {
            $response = $this->getHttpClient()
                ->get($url, [], self::HTTP_TIMEOUT_SECONDS);
        } catch (\Throwable) {
            return Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_PROBLEM_REQUEST_FAILED');
        }

        if ($response->code !== 200) {
            return Text::sprintf('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_PROBLEM_HTTP', $response->code);
        }

        return $this->describeProblem($this->findSitemapProblem($response->body));
    }

    private function describeProblem(?string $problem): ?string
    {
        return match ($problem) {
            self::PROBLEM_EMPTY => Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_PROBLEM_EMPTY'),
            self::PROBLEM_INVALID_XML => Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_PROBLEM_INVALID_XML'),
            self::PROBLEM_NOT_SITEMAP => Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_PROBLEM_NOT_SITEMAP'),
            default => null,
        };
    }

    /**
     * Read a same-site sitemap URL from disk when it maps to a physical XML file.
     *
     * Only .xml and .xml.gz files are read, so URLs such as index.php?option=...
     * are still fetched. Paths containing ".." are rejected and the resolved
     * path must stay inside JPATH_ROOT.
     *
     * @return string|null The file content, or null when the URL is not served from a physical sitemap file
     */
    private function readLocalSitemap(string $url): ?string
    {
        $root = Uri::root();

        if ($root === '' || stripos($url, $root) !== 0) {
            return null;
        }

        $relative = explode('#', explode('?', substr($url, \strlen($root)), 2)[0], 2)[0];
        $relative = ltrim(rawurldecode($relative), '/');

        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0") || preg_match(
            '/\.xml(\.gz)?$/i',
            $relative,
        ) !== 1) {
            return null;
        }

        $realFile = realpath(JPATH_ROOT . '/' . $relative);
        $realRoot = realpath(JPATH_ROOT);

        if ($realFile === false || $realRoot === false || ! is_file($realFile)) {
            return null;
        }

        if (! str_starts_with($realFile, rtrim($realRoot, '/\\') . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $content = @file_get_contents($realFile, false, null, 0, self::MAX_PARSE_BYTES + 1);

        return $content === false ? null : $content;
    }

    /**
     * Legacy discovery, used only when robots.txt declares no sitemap.
     *
     * Checks for a physical sitemap.xml first, then common URL paths via HTTP.
     */
    private function checkFallbackLocations(): HealthCheckResult
    {
        $sitemapPath = JPATH_ROOT . '/sitemap.xml';

        if (file_exists($sitemapPath)) {
            $content = @file_get_contents($sitemapPath);

            if ($content === false) {
                return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_WARNING_2'));
            }

            return match ($this->findSitemapProblem($content)) {
                self::PROBLEM_EMPTY => $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_WARNING_3')),
                self::PROBLEM_INVALID_XML => $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_WARNING_4')),
                self::PROBLEM_NOT_SITEMAP => $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_WARNING_5')),
                default => $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_GOOD')),
            };
        }

        $root = Uri::root();

        foreach (self::FALLBACK_SITEMAP_PATHS as $path) {
            if ($this->fetchAndValidate($root . $path) !== null) {
                continue;
            }

            $langKey = $path === 'sitemap.xml'
                ? 'COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_GOOD_2'
                : 'COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_GOOD_3';

            return $this->good(Text::sprintf($langKey, '/' . $path));
        }

        return $this->warning(Text::_('COM_HEALTHCHECKER_CHECK_SEO_SITEMAP_WARNING'));
    }

    /**
     * Validate sitemap XML content.
     *
     * @return string|null One of the PROBLEM_* constants, or null if the content is a valid sitemap
     */
    private function findSitemapProblem(string $content): ?string
    {
        if (trim($content) === '') {
            return self::PROBLEM_EMPTY;
        }

        if (str_starts_with($content, "\x1f\x8b")) {
            $decoded = \function_exists('gzdecode')
                ? @gzdecode($content, self::MAX_PARSE_BYTES + 1)
                : false;

            if ($decoded === false) {
                return self::PROBLEM_INVALID_XML;
            }

            $content = $decoded;

            if (trim($content) === '') {
                return self::PROBLEM_EMPTY;
            }
        }

        if (\strlen($content) > self::MAX_PARSE_BYTES) {
            // Too large to parse cheaply: only check for a sitemap root element near the start.
            $head = substr($content, 0, 4096);

            return stripos($head, '<urlset') !== false || stripos($head, '<sitemapindex') !== false
                ? null
                : self::PROBLEM_NOT_SITEMAP;
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            return self::PROBLEM_INVALID_XML;
        }

        $hasUrlset = stripos($content, '<urlset') !== false;
        $hasSitemapIndex = stripos($content, '<sitemapindex') !== false;

        if (! $hasUrlset && ! $hasSitemapIndex) {
            return self::PROBLEM_NOT_SITEMAP;
        }

        return null;
    }

    /**
     * Render a list of already-escaped items as an HTML list.
     *
     * @param list<string> $items
     */
    private function toList(array $items): string
    {
        return '<ul><li>' . implode('</li><li>', $items) . '</li></ul>';
    }
}
