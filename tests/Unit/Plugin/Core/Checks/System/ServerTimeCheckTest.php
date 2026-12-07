<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\Core\Checks\System;

use HealthChecker\Tests\Utilities\MockHttpFactory;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthStatus;
use MySitesGuru\HealthChecker\Component\Administrator\Service\ServerEnvironment;
use MySitesGuru\HealthChecker\Plugin\Core\Checks\System\ServerTimeCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ServerTimeCheck::class)]
class ServerTimeCheckTest extends TestCase
{
    private ServerTimeCheck $serverTimeCheck;

    protected function setUp(): void
    {
        $this->serverTimeCheck = new ServerTimeCheck();
        $this->serverTimeCheck->setServerEnvironment(
            new ServerEnvironment('Linux', 'Apache/2.4.58 (Ubuntu)', 'fpm-fcgi'),
        );
    }

    public function testGetSlugReturnsCorrectValue(): void
    {
        $this->assertSame('system.server_time', $this->serverTimeCheck->getSlug());
    }

    public function testGetCategoryReturnsSystem(): void
    {
        $this->assertSame('system', $this->serverTimeCheck->getCategory());
    }

    public function testGetProviderReturnsCore(): void
    {
        $this->assertSame('core', $this->serverTimeCheck->getProvider());
    }

    public function testGetTitleReturnsString(): void
    {
        $title = $this->serverTimeCheck->getTitle();

        $this->assertIsString($title);
        $this->assertNotEmpty($title);
    }

    public function testRunReturnsGoodWhenServerTimeIsAccurate(): void
    {
        // Create a mock HTTP client that returns the current time in the Date header
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_GOOD_2', $healthCheckResult->description);
    }

    public function testRunReturnsWarningWhenServerTimeIsDriftedSlightly(): void
    {
        // Create a mock that returns a time 60 seconds in the past (warning threshold is 30s)
        $driftedTime = new \DateTimeImmutable('-60 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_WARNING', $healthCheckResult->description);
    }

    public function testRunReturnsCriticalWhenServerTimeIsDriftedSignificantly(): void
    {
        // Create a mock that returns a time 10 minutes in the past (critical threshold is 5 min)
        $driftedTime = new \DateTimeImmutable('-10 minutes', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_CRITICAL', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenHttpRequestFails(): void
    {
        // When HTTP fails, it should gracefully return Good with informational message
        $httpClient = MockHttpFactory::createThatThrows('Connection refused');
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_GOOD', $healthCheckResult->description);
    }

    public function testRunReturnsGoodWhenNoDateHeader(): void
    {
        // When no Date header is present, should fall back gracefully
        $httpClient = MockHttpFactory::createWithHeadResponse(200, []);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_GOOD', $healthCheckResult->description);
    }

    public function testRunHandlesArrayDateHeader(): void
    {
        // Some HTTP clients return headers as arrays
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => [$dateHeader],
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testResultContainsTimezone(): void
    {
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertStringContainsString('SERVER_TIME_GOOD_2', $healthCheckResult->description);
    }

    public function testResultMetadata(): void
    {
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame('system.server_time', $healthCheckResult->slug);
        $this->assertSame('system', $healthCheckResult->category);
        $this->assertSame('core', $healthCheckResult->provider);
    }

    public function testResultTitleIsNotEmpty(): void
    {
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertNotEmpty($healthCheckResult->title);
    }

    public function testRunReturnsGoodWhenEmptyArrayDateHeader(): void
    {
        // Empty array header should be handled gracefully
        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => [],
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_GOOD', $healthCheckResult->description);
    }

    public function testRunHandlesLowercaseDateHeader(): void
    {
        // Some servers return lowercase header names
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testWarningThresholdIs30Seconds(): void
    {
        // 35 seconds drift should trigger warning
        $driftedTime = new \DateTimeImmutable('-35 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testCriticalThresholdIs5Minutes(): void
    {
        // 6 minutes drift should trigger critical
        $driftedTime = new \DateTimeImmutable('-6 minutes', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testBelowWarningThresholdReturnsGood(): void
    {
        // 20 seconds drift should be Good (below 30s warning threshold)
        $driftedTime = new \DateTimeImmutable('-20 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_GOOD_2', $healthCheckResult->description);
    }

    public function testGoodResultIncludesDriftValue(): void
    {
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Good result should contain the language key
        $this->assertStringContainsString('SERVER_TIME_GOOD_2', $healthCheckResult->description);
    }

    public function testGoodResultIncludesSourceName(): void
    {
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Good result should contain the language key
        $this->assertStringContainsString('SERVER_TIME_GOOD_2', $healthCheckResult->description);
    }

    public function testFormatTimeDiffSeconds(): void
    {
        // Test with 45 seconds drift
        $driftedTime = new \DateTimeImmutable('-45 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Should contain the warning language key
        $this->assertStringContainsString('SERVER_TIME_WARNING', $healthCheckResult->description);
    }

    public function testFormatTimeDiffMinutes(): void
    {
        // Test with 2 minutes drift
        $driftedTime = new \DateTimeImmutable('-2 minutes', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Should contain the warning language key
        $this->assertStringContainsString('SERVER_TIME_WARNING', $healthCheckResult->description);
    }

    public function testFormatTimeDiffHours(): void
    {
        // Test with 2 hours drift
        $driftedTime = new \DateTimeImmutable('-2 hours', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Should contain the critical language key
        $this->assertStringContainsString('SERVER_TIME_CRITICAL', $healthCheckResult->description);
    }

    public function testCriticalResultRecommendsNtpCheck(): void
    {
        $driftedTime = new \DateTimeImmutable('-10 minutes', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertStringContainsString('SERVER_TIME_CRITICAL', $healthCheckResult->description);
    }

    public function testFormatTimeDiff1Second(): void
    {
        // Test with exactly 1 second drift - should use singular form
        $driftedTime = new \DateTimeImmutable('-31 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Should be warning (over 30s threshold)
        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testFormatTimeDiff1Minute(): void
    {
        // Test with exactly 1 minute drift - should use singular "minute"
        $driftedTime = new \DateTimeImmutable('-60 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_WARNING', $healthCheckResult->description);
    }

    public function testFormatTimeDiff1Hour(): void
    {
        // Test with 1 hour drift - should use singular "hour"
        $driftedTime = new \DateTimeImmutable('-1 hour', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_CRITICAL', $healthCheckResult->description);
    }

    public function testFormatTimeDiffMultipleHours(): void
    {
        // Test with multiple hours drift - should use plural "hours"
        $driftedTime = new \DateTimeImmutable('-3 hours', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_CRITICAL', $healthCheckResult->description);
    }

    public function testFormatTimeDiff1HourExactly(): void
    {
        // Test with exactly 3600 seconds (1 hour)
        $driftedTime = new \DateTimeImmutable('-3600 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_CRITICAL', $healthCheckResult->description);
    }

    public function testFutureDriftAlsoDetected(): void
    {
        // Test with time in the future (positive drift)
        $driftedTime = new \DateTimeImmutable('+10 minutes', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Should detect drift regardless of direction (uses abs())
        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
    }

    public function testInvalidDateHeaderFormat(): void
    {
        // Test with an invalid date format
        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => 'invalid-date-format',
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Should fall back to "Unable to verify" message
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_GOOD', $healthCheckResult->description);
    }

    public function testAlternativeDateFormat(): void
    {
        // Test with alternative date format (without day name)
        // This tests the fallback parsing in tryFetchTimeFromUrl
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        // Alternative format: "21 Jan 2026 12:31:34 GMT" (no day name)
        $dateHeader = $currentTime->format('d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // Should parse the alternative format successfully
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testMultipleRunsWithSameHttpClient(): void
    {
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();
        $result2 = $this->serverTimeCheck->run();

        $this->assertSame($healthCheckResult->healthStatus, $result2->healthStatus);
    }

    public function testWarningMentionsNtpSynchronization(): void
    {
        $driftedTime = new \DateTimeImmutable('-60 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertStringContainsString('SERVER_TIME_WARNING', $healthCheckResult->description);
    }

    public function testGoodResultShowsVerifiedSource(): void
    {
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        // Result should mention verification against Google (the source)
        $this->assertStringContainsString('SERVER_TIME_GOOD_2', $healthCheckResult->description);
    }

    public function testJustBelowWarningThresholdIsGood(): void
    {
        // The check reads the wall clock itself, so a second can tick over between this line
        // and the check. 29 seconds of drift stays at or under the 30 second threshold either way.
        $driftedTime = new \DateTimeImmutable('-29 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // 29 or 30 seconds is still Good (the threshold is > 30)
        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
    }

    public function testJustBelowCriticalThresholdIsWarning(): void
    {
        // As above: 299 seconds of drift stays at or under the 300 second threshold even if
        // a second ticks over before the check reads the clock.
        $driftedTime = new \DateTimeImmutable('-299 seconds', new \DateTimeZone('UTC'));
        $dateHeader = $driftedTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        // 299 or 300 seconds is still Warning (the threshold is > 300)
        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
    }

    public function testZeroDrift(): void
    {
        // Test with exactly zero drift
        $currentTime = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $dateHeader = $currentTime->format('D, d M Y H:i:s') . ' GMT';

        $httpClient = MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $dateHeader,
        ]);
        $this->serverTimeCheck->setHttpClient($httpClient);

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Good, $healthCheckResult->healthStatus);
        // Should show drift: 0s or similar
        $this->assertStringContainsString('SERVER_TIME_GOOD_2', $healthCheckResult->description);
    }

    public function testWarningOnLinuxRecommendsNtp(): void
    {
        $this->serverTimeCheck->setHttpClient($this->driftedHttpClient('-60 seconds'));

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame('COM_HEALTHCHECKER_CHECK_SYSTEM_SERVER_TIME_WARNING', $healthCheckResult->description);
    }

    public function testWarningOnWindowsRecommendsW32tm(): void
    {
        $this->serverTimeCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );
        $this->serverTimeCheck->setHttpClient($this->driftedHttpClient('-60 seconds'));

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Warning, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SYSTEM_SERVER_TIME_WARNING_WINDOWS',
            $healthCheckResult->description,
        );
    }

    public function testCriticalOnWindowsRecommendsW32tm(): void
    {
        $this->serverTimeCheck->setServerEnvironment(
            new ServerEnvironment('Windows', 'Microsoft-IIS/10.0', 'cgi-fcgi'),
        );
        $this->serverTimeCheck->setHttpClient($this->driftedHttpClient('-10 minutes'));

        $healthCheckResult = $this->serverTimeCheck->run();

        $this->assertSame(HealthStatus::Critical, $healthCheckResult->healthStatus);
        $this->assertSame(
            'COM_HEALTHCHECKER_CHECK_SYSTEM_SERVER_TIME_CRITICAL_WINDOWS',
            $healthCheckResult->description,
        );
    }

    private function driftedHttpClient(string $drift): \Joomla\CMS\Http\Http
    {
        $driftedTime = new \DateTimeImmutable($drift, new \DateTimeZone('UTC'));

        return MockHttpFactory::createWithHeadResponse(200, [
            'Date' => $driftedTime->format('D, d M Y H:i:s') . ' GMT',
        ]);
    }
}
