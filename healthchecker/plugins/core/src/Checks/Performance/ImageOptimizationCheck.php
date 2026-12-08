<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

/**
 * Image Optimization Health Check
 *
 * This check scans the /images directory for image files larger than 500KB
 * that may be impacting page load performance.
 *
 * WHY THIS CHECK IS IMPORTANT:
 * Large, unoptimized images are one of the most common causes of slow page loads.
 * Images over 500KB can significantly impact performance, especially on mobile
 * devices or slower connections. Optimizing images (compressing, resizing, using
 * modern formats like WebP) can dramatically improve page load times and Core Web
 * Vitals scores.
 *
 * RESULT MEANINGS:
 *
 * GOOD: No images larger than 500KB were found in the images directory.
 * Your images are appropriately sized for web delivery.
 *
 * WARNING: One or more images larger than 500KB were detected. Consider
 * compressing these images, resizing them to appropriate dimensions, or
 * converting them to more efficient formats like WebP.
 *
 * CRITICAL: This check does not return CRITICAL status.
 */

namespace MySitesGuru\HealthChecker\Plugin\Core\Checks\Performance;

use Joomla\CMS\Language\Text;
use MySitesGuru\HealthChecker\Component\Administrator\Check\AbstractHealthCheck;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;

\defined('_JEXEC') || die;

final class ImageOptimizationCheck extends AbstractHealthCheck
{
    /**
     * Maximum recommended file size for images in bytes (500KB).
     *
     * Images exceeding this size are considered oversized and may negatively
     * impact page load performance, especially on mobile devices or slower
     * connections.
     */
    private const MAX_RECOMMENDED_SIZE = 500 * 1024;

    /**
     * Maximum number of image files to inspect before stopping the scan.
     *
     * Only image files count towards this limit, so non-image files in the
     * images directory do not use it up.
     */
    private const MAX_SCANNED_IMAGES = 1000;

    /**
     * Maximum number of oversized image paths to list in the result.
     */
    private const MAX_LISTED_IMAGES = 5;

    /**
     * Get the unique identifier for this health check.
     *
     * @return string The check slug in format 'performance.image_optimization'
     */
    public function getSlug(): string
    {
        return 'performance.image_optimization';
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
        return 'https://github.com/mySites-guru/HealthCheckerForJoomla/blob/main/healthchecker/plugins/core/src/Checks/Performance/ImageOptimizationCheck.php';
    }

    /**
     * Perform the image optimization health check.
     *
     * This method scans the /images directory for image files larger than 500KB
     * that may be impacting page load performance. The scan is limited to the
     * first 1000 image files to prevent excessive processing time on large sites.
     * Up to five of the largest oversized images are always named in the result,
     * including when the scan limit was reached.
     *
     * The check examines common image formats (JPG, PNG, GIF, WebP) and reports:
     * - GOOD: No oversized images found
     * - WARNING: One or more images larger than 500KB detected
     *
     * @return HealthCheckResult The result indicating image optimization status
     */
    protected function performCheck(): HealthCheckResult
    {
        $imagesPath = JPATH_ROOT . '/images';

        // Check if path is accessible under open_basedir restrictions
        if (! $this->isPathAccessibleUnderOpenBasedir($imagesPath)) {
            return $this->warning(
                Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_IMAGE_OPTIMIZATION_WARNING_OPEN_BASEDIR'),
            );
        }

        // If images directory doesn't exist, nothing to check
        if (! is_dir($imagesPath)) {
            return $this->good(Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_IMAGE_OPTIMIZATION_GOOD'));
        }

        // Scan for large images with a limit to prevent excessive processing
        [$largeImages, $limitReached] = $this->findLargeImages($imagesPath);
        $count = count($largeImages);

        // No oversized images found - optimal state
        if ($count === 0) {
            $message = $limitReached
                ? Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_IMAGE_OPTIMIZATION_GOOD_2')
                : Text::_('COM_HEALTHCHECKER_CHECK_PERFORMANCE_IMAGE_OPTIMIZATION_GOOD_3');

            return $this->good($message);
        }

        // Always name the largest offenders so the user knows where to start
        $listed = implode(
            ', ',
            array_map(htmlspecialchars(...), array_slice($largeImages, 0, self::MAX_LISTED_IMAGES)),
        );

        // Scan was limited - inform user there may be more
        if ($limitReached) {
            return $this->warning(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_PERFORMANCE_IMAGE_OPTIMIZATION_WARNING',
                    $count,
                    self::MAX_SCANNED_IMAGES,
                    $listed,
                ),
            );
        }

        // More oversized images than we list - name the largest and count the rest
        if ($count > self::MAX_LISTED_IMAGES) {
            return $this->warning(
                Text::sprintf(
                    'COM_HEALTHCHECKER_CHECK_PERFORMANCE_IMAGE_OPTIMIZATION_WARNING_2',
                    $count,
                    $listed,
                    $count - self::MAX_LISTED_IMAGES,
                ),
            );
        }

        // Few oversized images - list them all
        return $this->warning(
            Text::sprintf('COM_HEALTHCHECKER_CHECK_PERFORMANCE_IMAGE_OPTIMIZATION_WARNING_3', $count, $listed),
        );
    }

    /**
     * Recursively scan directory for image files exceeding the size threshold.
     *
     * This method iterates through the images directory and identifies all image
     * files (JPG, JPEG, PNG, GIF, WebP) that exceed MAX_RECOMMENDED_SIZE. To
     * prevent excessive processing time on sites with thousands of images, the
     * scan stops after MAX_SCANNED_IMAGES image files. Non-image files (index.html,
     * PDFs, documents) do not count towards that limit.
     *
     * @param string $directory The absolute path to the directory to scan
     *
     * @return array{0: array<string>, 1: bool} Tuple containing:
     *                                          - Relative paths to oversized images, largest first
     *                                          - Boolean indicating if the scan limit was reached
     */
    private function findLargeImages(string $directory): array
    {
        /** @var array<string, int> $largeImages relative path => size in bytes */
        $largeImages = [];
        // Image file extensions to check
        $extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $scanned = 0;
        $limitReached = false;

        // Recursively iterate through all files in the directory tree
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY,
        );

        foreach ($iterator as $file) {
            // Skip non-files (directories, symlinks, etc.)
            if (! $file->isFile()) {
                continue;
            }

            $extension = strtolower((string) $file->getExtension());

            // Only process image file types
            if (! in_array($extension, $extensions, true)) {
                continue;
            }

            // Enforce scan limit (counting image files only) to prevent performance issues
            if ($scanned >= self::MAX_SCANNED_IMAGES) {
                $limitReached = true;
                break;
            }

            $scanned++;

            $size = (int) $file->getSize();

            // Check if file size exceeds recommended maximum
            if ($size > self::MAX_RECOMMENDED_SIZE) {
                // Store relative path for cleaner reporting
                $largeImages[str_replace(JPATH_ROOT . '/', '', $file->getPathname())] = $size;
            }
        }

        // Largest images first, so the most impactful files are listed
        arsort($largeImages);

        return [array_map(strval(...), array_keys($largeImages)), $limitReached];
    }
}
