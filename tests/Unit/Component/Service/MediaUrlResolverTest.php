<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Component\Service;

use Joomla\CMS\Uri\Uri;
use MySitesGuru\HealthChecker\Component\Administrator\Category\HealthCategory;
use MySitesGuru\HealthChecker\Component\Administrator\Provider\ProviderMetadata;
use MySitesGuru\HealthChecker\Component\Administrator\Service\MediaUrlResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MediaUrlResolver::class)]
final class MediaUrlResolverTest extends TestCase
{
    protected function tearDown(): void
    {
        Uri::resetMockRootPath();
    }

    public function testNullStaysNull(): void
    {
        $this->assertNull(MediaUrlResolver::resolveAgainst(null, '/mysite'));
    }

    public function testEmptyStringStaysEmpty(): void
    {
        $this->assertSame('', MediaUrlResolver::resolveAgainst('', '/mysite'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function urlProvider(): array
    {
        return [
            'root-relative at domain root' => ['/media/plg_x/logo.png', '', '/media/plg_x/logo.png'],
            'root-relative in subdirectory' => ['/media/plg_x/logo.png', '/mysite', '/mysite/media/plg_x/logo.png'],
            'site-relative at domain root' => ['media/plg_x/logo.png', '', '/media/plg_x/logo.png'],
            'site-relative in subdirectory' => ['media/plg_x/logo.png', '/mysite', '/mysite/media/plg_x/logo.png'],
            'dot-slash relative' => ['./media/plg_x/logo.png', '/mysite', '/mysite/media/plg_x/logo.png'],
            'base path with trailing slash' => ['media/plg_x/logo.png', '/mysite/', '/mysite/media/plg_x/logo.png'],
            'nested subdirectory' => ['/media/plg_x/logo.png', '/a/b', '/a/b/media/plg_x/logo.png'],
            'already prefixed with base path' => [
                '/mysite/media/plg_x/logo.png',
                '/mysite',
                '/mysite/media/plg_x/logo.png',
            ],
            'similar prefix is not the base path' => ['/mysite2/logo.png', '/mysite', '/mysite/mysite2/logo.png'],
            'https URL unchanged' => [
                'https://cdn.example.com/logo.png',
                '/mysite',
                'https://cdn.example.com/logo.png',
            ],
            'http URL unchanged' => ['http://example.com/logo.png', '/mysite', 'http://example.com/logo.png'],
            'protocol-relative unchanged' => ['//cdn.example.com/logo.png', '/mysite', '//cdn.example.com/logo.png'],
            'data URI unchanged' => ['data:image/png;base64,AAAA', '/mysite', 'data:image/png;base64,AAAA'],
            'parent-relative unchanged' => ['../media/plg_x/logo.png', '/mysite', '../media/plg_x/logo.png'],
            'surrounding whitespace trimmed' => ['  media/plg_x/logo.png ', '/mysite', '/mysite/media/plg_x/logo.png'],
        ];
    }

    #[DataProvider('urlProvider')]
    public function testResolveAgainst(string $url, string $basePath, string $expected): void
    {
        $this->assertSame($expected, MediaUrlResolver::resolveAgainst($url, $basePath));
    }

    public function testResolveUsesJoomlaSiteRootPath(): void
    {
        Uri::setMockRootPath('/mysite');

        $this->assertSame('/mysite/media/plg_x/logo.png', MediaUrlResolver::resolve('/media/plg_x/logo.png'));
    }

    public function testProviderMetadataToArrayResolvesLogoInSubdirectory(): void
    {
        Uri::setMockRootPath('/mysite');

        $providerMetadata = new ProviderMetadata(
            slug: 'mysitesguru',
            name: 'mySites.guru',
            logoUrl: '/media/plg_healthchecker_mysitesguru/logo.png',
        );

        $this->assertSame(
            '/mysite/media/plg_healthchecker_mysitesguru/logo.png',
            $providerMetadata->toArray()['logoUrl'],
        );
        // The raw property keeps what the plugin registered
        $this->assertSame('/media/plg_healthchecker_mysitesguru/logo.png', $providerMetadata->logoUrl);
    }

    public function testHealthCategoryToArrayResolvesLogoInSubdirectory(): void
    {
        Uri::setMockRootPath('/mysite');

        $healthCategory = new HealthCategory(
            slug: 'yootheme',
            label: 'YOOtheme',
            icon: 'fa-paint-brush',
            sortOrder: 100,
            logoUrl: 'media/plg_healthchecker_yootheme/logo.svg',
        );

        $this->assertSame('/mysite/media/plg_healthchecker_yootheme/logo.svg', $healthCategory->toArray()['logoUrl']);
    }
}
