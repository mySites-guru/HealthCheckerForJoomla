<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\Seo;

use HealthChecker\Tests\Utilities\MockDatabaseFactory;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\Seo\AltTextCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AltTextCheck::class)]
class AltTextCheckTest extends TestCase
{
    private AltTextCheck $altTextCheck;

    protected function setUp(): void
    {
        $this->altTextCheck = new AltTextCheck();
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('seo.alt_text', $this->altTextCheck->getSlug());
    }

    public function testGetCategoryReturnsSeo(): void
    {
        $this->assertSame('seo', $this->altTextCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->altTextCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->altTextCheck->getTitle();

        $this->assertIsString($title);
        $this->assertNotEmpty($title);
    }

    public function testRunWithoutDatabaseReturnsWarning(): void
    {
        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testRunWithNoArticlesReturnsGood(): void
    {
        $database = MockDatabaseFactory::createWithObjectList([]);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_GOOD', $healthCheckResult->description);
    }

    public function testRunWithArticlesWithNoImagesReturnsGood(): void
    {
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<p>No images here</p>',
                'fulltext' => '',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithAllImagesHavingAltTextReturnsGood(): void
    {
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<p><img src="image1.jpg" alt="Description"></p>',
                'fulltext' => '<img src="image2.jpg" alt="Another description">',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithFewMissingAltTextsReturnsWarning(): void
    {
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<p><img src="image1.jpg"></p>',
                'fulltext' => '',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString(
            'COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_WARNING_2',
            $healthCheckResult->description,
        );
    }

    public function testRunWithManyMissingAltTextsReturnsWarning(): void
    {
        // Create articles with 15 images without alt text
        $articles = [];
        for ($i = 1; $i <= 15; $i++) {
            $articles[] = (object) [
                'id' => $i,
                'title' => 'Article ' . $i,
                'introtext' => '<img src="image.jpg">',
                'fulltext' => '',
            ];
        }

        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString(
            'COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_WARNING',
            $healthCheckResult->description,
        );
    }

    public function testRunWithEmptyAltTextReturnsGood(): void
    {
        // alt="" marks a decorative image under WCAG and is not an error.
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<img src="image.jpg" alt=""><img src="spacer.gif" alt=\'\'>',
                'fulltext' => '',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithBareAltAttributeReturnsGood(): void
    {
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<img src="image.jpg" alt>',
                'fulltext' => '<img alt src="image2.jpg" />',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithManyDecorativeImagesReturnsGood(): void
    {
        $articles = [];
        for ($i = 1; $i <= 15; $i++) {
            $articles[] = (object) [
                'id' => $i,
                'title' => 'Article ' . $i,
                'introtext' => '<img src="divider.png" alt="">',
                'fulltext' => '',
            ];
        }

        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunWithUnquotedAltTextReturnsGood(): void
    {
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<img src=image.jpg alt=Logo>',
                'fulltext' => '',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testRunIgnoresAltInsideOtherAttributes(): void
    {
        // Neither data-alt nor the word "alt" inside a title counts as an alt attribute.
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<img data-alt="Logo" title="has alt text" src="image.jpg">',
                'fulltext' => '',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString(
            'COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_WARNING_2',
            $healthCheckResult->description,
        );
    }

    public function testRunWithManyWhitespaceOnlyAltTextsInOneArticleReturnsWarning(): void
    {
        // Whitespace-only alt text is counted for both images and articles.
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => str_repeat('<img src="image.jpg" alt="  ">', 11),
                'fulltext' => '',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString(
            'COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_WARNING',
            $healthCheckResult->description,
        );
        $this->assertStringNotContainsString(
            'COM_HEALTHCHECKER_CHECK_SEO_ALT_TEXT_WARNING_2',
            $healthCheckResult->description,
        );
    }

    public function testRunWithWhitespaceOnlyAltTextReturnsWarning(): void
    {
        $articles = [
            (object) [
                'id' => 1,
                'title' => 'Test Article',
                'introtext' => '<img src="image.jpg" alt="   ">',
                'fulltext' => '',
            ],
        ];
        $database = MockDatabaseFactory::createWithObjectList($articles);
        $this->altTextCheck->setDatabase($database);

        $healthCheckResult = $this->altTextCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }
}
