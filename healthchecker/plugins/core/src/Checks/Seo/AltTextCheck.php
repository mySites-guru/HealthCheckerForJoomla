<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Image Alt Text Health Check
 *
 * This check scans published articles for images that are missing alt text
 * attributes, which are important for both accessibility and SEO.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Alt text serves two critical purposes: it makes images accessible to visually
 * impaired users who rely on screen readers, and it helps search engines understand
 * image content for better indexing and image search results. Missing alt text
 * is an accessibility violation (WCAG) and a missed SEO opportunity. Images
 * without alt text cannot rank in image search results.
 *
 * RESULT MEANINGS:
 *
 * An image is reported when its alt attribute is missing, or when it is present
 * but contains only whitespace. An empty alt attribute (alt="" or a bare alt) is
 * the correct WCAG markup for decorative images, so it is not reported.
 *
 * GOOD: No images with missing alt text were found in published articles.
 *
 * WARNING: One or more images are missing alt text. When more than 10 images
 * are affected, the message also reports how many articles contain them, as
 * this indicates a systemic issue. Review the articles and add descriptive alt
 * text to all meaningful images.
 *
 * CRITICAL: This check does not return critical status.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Seo;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class AltTextCheck extends AbstractHealthCheck
{
    /**
     * Get the unique slug identifier for this check.
     *
     * @return string The check slug in format 'seo.alt_text'
     */
    public function getSlug(): string
    {
        return 'seo.alt_text';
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
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Seo/AltTextCheck.php';
    }

    /**
     * Perform the alt text health check.
     *
     * Scans all published articles for images missing alt text attributes.
     * Returns WARNING when any image is missing alt text; above 10 images the
     * message also reports the number of affected articles.
     *
     * @return HealthCheckResult The check result with status and description
     */
    protected function performCheck(): HealthCheckResult
    {
        $database = $this->requireDatabase();

        // Query all published articles to scan for images missing alt text.
        // Only checking published content since unpublished articles don't
        // affect accessibility or SEO until they go live.
        $query = $database->getQuery(true)
            ->select([
                $database->quoteName('id'),
                $database->quoteName('title'),
                $database->quoteName('introtext'),
                $database->quoteName('fulltext'),
            ])
            ->from($database->quoteName('#__content'))
            ->where($database->quoteName('state') . ' = 1'); // Only published articles

        $database->setQuery($query);
        $articles = $database->loadObjectList();

        $articlesWithMissingAlt = 0;
        $totalImagesWithoutAlt = 0;

        foreach ($articles as $article) {
            // Combine intro and full text to check all article content
            $content = $article->introtext . $article->fulltext;

            $imagesWithoutAlt = $this->countImagesWithoutAlt($content);

            // Images and articles are counted from the same result, so the two
            // numbers in the warning always agree with each other.
            if ($imagesWithoutAlt > 0) {
                $totalImagesWithoutAlt += $imagesWithoutAlt;
                $articlesWithMissingAlt++;
            }
        }

        // More than 10 missing alt texts indicates systemic issue requiring attention.
        // This threshold suggests content editors aren't following accessibility guidelines.
        if ($totalImagesWithoutAlt > 10) {
            return $this->warning(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_WARNING',
                    $totalImagesWithoutAlt,
                    $articlesWithMissingAlt,
                ),
            );
        }

        // Small number of missing alt texts - could be decorative images or oversight.
        // Still worth addressing but not as urgent as systemic issues.
        if ($totalImagesWithoutAlt > 0) {
            return $this->warning(
                Text::sprintf('COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_WARNING_2', $totalImagesWithoutAlt),
            );
        }

        // All images in published articles have alt text - excellent for accessibility and SEO.
        return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_GOOD'));
    }

    /**
     * Count the img tags in a piece of HTML that are missing alt text.
     *
     * An image counts as missing alt text when it has no alt attribute, or when
     * the alt value contains only whitespace. An empty value (alt="", alt='' or a
     * bare alt attribute) marks a decorative image under WCAG and is accepted.
     *
     * @param string $content The HTML to scan
     *
     * @return int The number of images missing alt text
     */
    private function countImagesWithoutAlt(string $content): int
    {
        if (\in_array(preg_match_all('/<img\s[^>]*>/i', $content, $matches), [0, false], true)) {
            return 0;
        }

        $count = 0;

        foreach ($matches[0] as $imgTag) {
            $altValue = $this->getAltValue($imgTag);

            // No alt attribute at all, or whitespace-only alt text. An empty alt
            // is valid decorative markup and is not counted.
            if ($altValue === null || ($altValue !== '' && trim($altValue) === '')) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Read the alt attribute of a single img tag.
     *
     * The tag is split into attributes, so an "alt" that appears inside another
     * attribute's value (for example title="no alt here") or as part of another
     * name (data-alt) is not mistaken for the alt attribute.
     *
     * @param string $imgTag A complete img tag
     *
     * @return string|null The alt value ('' for a bare or empty alt), or null when absent
     */
    private function getAltValue(string $imgTag): ?string
    {
        // Drop "<img" and the closing ">" or "/>", leaving only the attributes.
        $attributes = (string) preg_replace('/^<img|\/?>$/i', '', $imgTag);

        preg_match_all(
            '/([^\s=\/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/',
            $attributes,
            $matches,
            PREG_SET_ORDER,
        );

        foreach ($matches as $match) {
            if (strtolower($match[1]) === 'alt') {
                return ($match[2] ?? '') . ($match[3] ?? '') . ($match[4] ?? '');
            }
        }

        return null;
    }
}
