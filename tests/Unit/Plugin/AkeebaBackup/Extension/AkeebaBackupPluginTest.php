<?php

declare(strict_types=1);

/**
 * @copyright   (C) 2026 https://mySites.guru + Phil E. Taylor <phil@phil-taylor.com>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @link        https://github.com/mySites-guru/HealthCheckerForJoomla
 */

namespace HealthChecker\Tests\Unit\Plugin\AkeebaBackup\Extension;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use MySitesGuru\HealthChecker\Component\Administrator\Category\HealthCategory;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckInterface;
use MySitesGuru\HealthChecker\Component\Administrator\Check\HealthCheckResult;
use MySitesGuru\HealthChecker\Component\Administrator\Event\CollectCategoriesEvent;
use MySitesGuru\HealthChecker\Component\Administrator\Event\CollectChecksEvent;
use MySitesGuru\HealthChecker\Component\Administrator\Event\CollectProvidersEvent;
use MySitesGuru\HealthChecker\Component\Administrator\Provider\ProviderMetadata;
use MySitesGuru\HealthChecker\Plugin\AkeebaBackup\Extension\AkeebaBackupPlugin;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AkeebaBackupPlugin::class)]
class AkeebaBackupPluginTest extends TestCase
{
    private AkeebaBackupPlugin $akeebaBackupPlugin;

    protected function setUp(): void
    {
        $this->akeebaBackupPlugin = new AkeebaBackupPlugin(new \stdClass());

        // Set up params as a Registry object (required for ->get() method)
        $this->akeebaBackupPlugin->params = new \Joomla\Registry\Registry();

        // Set up database
        $database = $this->createMockDatabase();
        $this->akeebaBackupPlugin->setDatabase($database);
    }

    public function testGetSubscribedEventsReturnsExpectedEvents(): void
    {
        $events = AkeebaBackupPlugin::getSubscribedEvents();

        $this->assertIsArray($events);
        $this->assertArrayHasKey('onHealthCheckerCollectCategories', $events);
        $this->assertArrayHasKey('onHealthCheckerCollectChecks', $events);
        $this->assertArrayHasKey('onHealthCheckerCollectProviders', $events);
        $this->assertSame('onCollectCategories', $events['onHealthCheckerCollectCategories']);
        $this->assertSame('onCollectChecks', $events['onHealthCheckerCollectChecks']);
        $this->assertSame('onCollectProviders', $events['onHealthCheckerCollectProviders']);
    }

    public function testOnCollectProvidersRegistersProviderMetadata(): void
    {
        $collectProvidersEvent = new CollectProvidersEvent();

        $this->akeebaBackupPlugin->onCollectProviders($collectProvidersEvent);

        $providers = $collectProvidersEvent->getProviders();
        $this->assertCount(1, $providers);
        $this->assertInstanceOf(ProviderMetadata::class, $providers[0]);
        $this->assertSame('akeeba_backup', $providers[0]->slug);
        $this->assertSame('Akeeba Backup (Unofficial)', $providers[0]->name);
        $this->assertSame('https://www.akeeba.com', $providers[0]->url);
        $this->assertStringContainsString('unofficial', strtolower($providers[0]->description));
    }

    public function testOnCollectCategoriesRegistersAkeebaBackupCategory(): void
    {
        $collectCategoriesEvent = new CollectCategoriesEvent();

        $this->akeebaBackupPlugin->onCollectCategories($collectCategoriesEvent);

        $categories = $collectCategoriesEvent->getCategories();
        $this->assertCount(1, $categories);
        $this->assertInstanceOf(HealthCategory::class, $categories[0]);
        $this->assertSame('akeeba_backup', $categories[0]->slug);
        $this->assertSame('fa-archive', $categories[0]->icon);
        $this->assertSame(85, $categories[0]->sortOrder);
    }

    public function testOnCollectChecksRegistersBackupChecks(): void
    {
        $collectChecksEvent = new CollectChecksEvent();

        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        $checks = $collectChecksEvent->getChecks();
        $this->assertNotEmpty($checks);

        // Verify all checks implement HealthCheckInterface
        foreach ($checks as $check) {
            $this->assertInstanceOf(HealthCheckInterface::class, $check);
            $this->assertSame('akeeba_backup', $check->getProvider());
            $this->assertSame('akeeba_backup', $check->getCategory());
        }
    }

    public function testOnCollectChecksRegistersExpectedCheckSlugs(): void
    {
        $collectChecksEvent = new CollectChecksEvent();

        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        $checks = $collectChecksEvent->getChecks();
        $slugs = array_map(static fn(HealthCheckInterface $healthCheck): string => $healthCheck->getSlug(), $checks);

        $expectedSlugs = [
            'akeeba_backup.installed',
            'akeeba_backup.last_backup',
            'akeeba_backup.success_rate',
            'akeeba_backup.stuck_backups',
            'akeeba_backup.files_exist',
            'akeeba_backup.backup_size',
            'akeeba_backup.profile_exists',
            'akeeba_backup.profile_configured',
            'akeeba_backup.failed_backups',
            'akeeba_backup.frequency',
        ];

        foreach ($expectedSlugs as $expectedSlug) {
            $this->assertContains($expectedSlug, $slugs, sprintf("Expected check slug '%s' not found", $expectedSlug));
        }
    }

    public function testAllChecksHaveTitles(): void
    {
        $collectChecksEvent = new CollectChecksEvent();

        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        foreach ($collectChecksEvent->getChecks() as $healthCheck) {
            $title = $healthCheck->getTitle();
            $this->assertIsString($title);
            $this->assertNotEmpty($title, sprintf('Check %s has empty title', $healthCheck->getSlug()));
        }
    }

    public function testAllChecksCanRun(): void
    {
        $collectChecksEvent = new CollectChecksEvent();

        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        foreach ($collectChecksEvent->getChecks() as $healthCheck) {
            // Each check should run without throwing exceptions
            $result = $healthCheck->run();
            $this->assertNotNull($result, sprintf('Check %s returned null result', $healthCheck->getSlug()));
            $this->assertNotEmpty(
                $result->description,
                sprintf('Check %s has empty description', $healthCheck->getSlug()),
            );
        }
    }

    public function testInstalledCheckReturnsWarningWhenTablesNotFound(): void
    {
        // Create database that returns empty array for SHOW TABLES query
        $database = $this->createMockDatabaseWithEmptyTables();
        $this->akeebaBackupPlugin->setDatabase($database);

        $collectChecksEvent = new CollectChecksEvent();
        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        $installedCheck = $this->findCheckBySlug($collectChecksEvent->getChecks(), 'akeeba_backup.installed');
        $this->assertNotNull($installedCheck);

        $healthCheckResult = $installedCheck->run();
        $this->assertSame('warning', $healthCheckResult->healthStatus->value);
        $this->assertStringContainsString('INSTALLED_WARNING', $healthCheckResult->description);
    }

    public function testProviderMetadataHasLogoUrl(): void
    {
        $collectProvidersEvent = new CollectProvidersEvent();

        $this->akeebaBackupPlugin->onCollectProviders($collectProvidersEvent);

        $providers = $collectProvidersEvent->getProviders();
        $this->assertNotNull($providers[0]->logoUrl);
        $this->assertStringContainsString('plg_healthchecker_akeebabackup', $providers[0]->logoUrl);
    }

    public function testCategoryHasLogoUrl(): void
    {
        $collectCategoriesEvent = new CollectCategoriesEvent();

        $this->akeebaBackupPlugin->onCollectCategories($collectCategoriesEvent);

        $categories = $collectCategoriesEvent->getCategories();
        $this->assertNotNull($categories[0]->logoUrl);
        $this->assertStringContainsString('plg_healthchecker_akeebabackup', $categories[0]->logoUrl);
    }

    public function testAllChecksReturnWarningWhenAkeebaBackupNotInstalled(): void
    {
        // Create database that returns empty array for SHOW TABLES query (Akeeba Backup not installed)
        $database = $this->createMockDatabaseWithEmptyTables();
        $this->akeebaBackupPlugin->setDatabase($database);

        $collectChecksEvent = new CollectChecksEvent();
        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        $checks = $collectChecksEvent->getChecks();

        // Test each check returns warning when Akeeba Backup is not installed
        foreach ($checks as $check) {
            $result = $check->run();
            $this->assertSame(
                'warning',
                $result->healthStatus->value,
                sprintf('Check %s should return warning when Akeeba Backup not installed', $check->getSlug()),
            );
            $this->assertStringContainsString(
                'AKEEBA_BACKUP',
                $result->description,
                sprintf('Check %s description should contain Akeeba Backup language key', $check->getSlug()),
            );
        }
    }

    public function testDisabledCheckNotRegistered(): void
    {
        // Create params with a disabled check
        // Slug is 'akeeba_backup.installed' so param is 'check_akeeba_backup_installed'
        $params = new \Joomla\Registry\Registry();
        $params->set('check_akeeba_backup_installed', 0);

        $this->akeebaBackupPlugin->params = $params;

        $collectChecksEvent = new CollectChecksEvent();
        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        $checks = $collectChecksEvent->getChecks();
        $slugs = array_map(static fn(HealthCheckInterface $healthCheck): string => $healthCheck->getSlug(), $checks);

        $this->assertNotContains('akeeba_backup.installed', $slugs);
    }

    public function testRegisters10BackupChecks(): void
    {
        $collectChecksEvent = new CollectChecksEvent();

        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        $checks = $collectChecksEvent->getChecks();
        $this->assertCount(10, $checks);
    }

    public function testFilesExistCheckReturnsGoodWhenNoBackupsAreMissingFiles(): void
    {
        $healthCheckResult = $this->runFilesExistCheck([]);

        $this->assertSame('good', $healthCheckResult->healthStatus->value);
        $this->assertSame(
            'PLG_HEALTHCHECKER_AKEEBABACKUP_CHECK_AKEEBA_BACKUP_FILES_EXIST_GOOD',
            $healthCheckResult->description,
        );
    }

    public function testFilesExistCheckReturnsGoodWhenMissingFilesAreStoredRemotely(): void
    {
        $healthCheckResult = $this->runFilesExistCheck([
            's3://my-bucket/backups/site-20261201.jpa',
            'dropbox2:///backups/site-20261202.jpa',
            '  ftp://example.com/site-20261203.jpa  ',
        ]);

        $this->assertSame('good', $healthCheckResult->healthStatus->value);
        $this->assertSame(
            'PLG_HEALTHCHECKER_AKEEBABACKUP_CHECK_AKEEBA_BACKUP_FILES_EXIST_GOOD_REMOTE',
            $healthCheckResult->description,
        );
    }

    public function testFilesExistCheckReturnsWarningWhenMissingFilesHaveNoRemoteCopy(): void
    {
        $healthCheckResult = $this->runFilesExistCheck([null, '']);

        $this->assertSame('warning', $healthCheckResult->healthStatus->value);
        $this->assertSame(
            'PLG_HEALTHCHECKER_AKEEBABACKUP_CHECK_AKEEBA_BACKUP_FILES_EXIST_WARNING',
            $healthCheckResult->description,
        );
    }

    public function testFilesExistCheckWarnsWhenRemoteAndMissingBackupsAreMixed(): void
    {
        $healthCheckResult = $this->runFilesExistCheck(['s3://my-bucket/backups/site.jpa', null]);

        $this->assertSame('warning', $healthCheckResult->healthStatus->value);
        $this->assertSame(
            'PLG_HEALTHCHECKER_AKEEBABACKUP_CHECK_AKEEBA_BACKUP_FILES_EXIST_WARNING',
            $healthCheckResult->description,
        );
    }

    /**
     * Values Akeeba Backup itself does not accept as a remote filename.
     *
     * @return array<string, array{0: string}>
     */
    public static function invalidRemoteFilenameProvider(): array
    {
        return [
            'whitespace only' => ['   '],
            'no engine separator' => ['site-20261201.jpa'],
            'separator only' => ['://'],
            'engine without path' => ['s3://'],
            'path without engine' => ['://backups/site.jpa'],
            'blank engine' => ['   ://backups/site.jpa'],
        ];
    }

    #[DataProvider('invalidRemoteFilenameProvider')]
    public function testFilesExistCheckTreatsInvalidRemoteFilenameAsMissing(string $remoteFilename): void
    {
        $healthCheckResult = $this->runFilesExistCheck([$remoteFilename]);

        $this->assertSame('warning', $healthCheckResult->healthStatus->value);
        $this->assertSame(
            'PLG_HEALTHCHECKER_AKEEBABACKUP_CHECK_AKEEBA_BACKUP_FILES_EXIST_WARNING',
            $healthCheckResult->description,
        );
    }

    /**
     * Run the files_exist check against completed backups whose files are not on disk.
     *
     * @param array<int, string|null> $remoteFilenames remote_filename values of completed backups with filesexist=0
     */
    private function runFilesExistCheck(array $remoteFilenames): HealthCheckResult
    {
        $this->akeebaBackupPlugin->setDatabase($this->createMockDatabaseWithMissingFiles($remoteFilenames));

        $collectChecksEvent = new CollectChecksEvent();
        $this->akeebaBackupPlugin->onCollectChecks($collectChecksEvent);

        $filesExistCheck = $this->findCheckBySlug($collectChecksEvent->getChecks(), 'akeeba_backup.files_exist');
        $this->assertNotNull($filesExistCheck);

        return $filesExistCheck->run();
    }

    /**
     * Find a check by its slug from a list of checks
     *
     * @param array<HealthCheckInterface> $checks
     */
    private function findCheckBySlug(array $checks, string $slug): ?HealthCheckInterface
    {
        foreach ($checks as $check) {
            if ($check->getSlug() === $slug) {
                return $check;
            }
        }

        return null;
    }

    /**
     * Create a mock database that simulates Akeeba Backup being installed
     */
    private function createMockDatabase(): DatabaseInterface
    {
        return new class implements DatabaseInterface {
            private int $queryCount = 0;

            public function getVersion(): string
            {
                return '8.0.30';
            }

            public function getQuery(bool $new = false): QueryInterface
            {
                return $this->createMockQuery();
            }

            public function setQuery(QueryInterface|string $query, int $offset = 0, int $limit = 0): self
            {
                return $this;
            }

            public function loadResult(): mixed
            {
                $this->queryCount++;

                // Different responses for sequential queries
                return match ($this->queryCount) {
                    // First call usually checks for last backup (backupstart)
                    default => date('Y-m-d H:i:s', strtotime('-1 day')),
                };
            }

            public function loadColumn(): array
            {
                // Return table name to indicate Akeeba Backup is installed
                return ['#__akeebabackup_backups'];
            }

            public function loadAssoc(): ?array
            {
                return null;
            }

            public function loadAssocList(string $key = '', string $column = ''): array
            {
                return [];
            }

            public function loadObject(): ?object
            {
                return null;
            }

            public function loadObjectList(): array
            {
                return [];
            }

            public function execute(): bool
            {
                return true;
            }

            public function quoteName(array|string $name, ?string $as = null): string
            {
                return is_array($name) ? '' : $name;
            }

            public function quote(array|string $text, bool $escape = true): string
            {
                return is_string($text) ? sprintf("'%s'", $text) : '';
            }

            public function getPrefix(): string
            {
                return '#__';
            }

            public function getNullDate(): string
            {
                return '0000-00-00 00:00:00';
            }

            public function getTableList(): array
            {
                return ['#__akeebabackup_backups', '#__akeebabackup_profiles'];
            }

            private function createMockQuery(): QueryInterface
            {
                return new class implements QueryInterface {
                    public function select(array|string $columns): self
                    {
                        return $this;
                    }

                    public function from(string $table, ?string $alias = null): self
                    {
                        return $this;
                    }

                    public function where(array|string $conditions): self
                    {
                        return $this;
                    }

                    public function join(string $type, string $table, string $condition = ''): self
                    {
                        return $this;
                    }

                    public function leftJoin(string $table, string $condition = ''): self
                    {
                        return $this;
                    }

                    public function innerJoin(string $table, string $condition = ''): self
                    {
                        return $this;
                    }

                    public function order(array|string $columns): self
                    {
                        return $this;
                    }

                    public function group(array|string $columns): self
                    {
                        return $this;
                    }

                    public function having(array|string $conditions): self
                    {
                        return $this;
                    }

                    public function __toString(): string
                    {
                        return '';
                    }

                    public function setLimit(int $limit = 0, int $offset = 0): self
                    {
                        return $this;
                    }
                };
            }
        };
    }

    /**
     * Create a mock database where Akeeba Backup is installed and the given completed
     * backups have filesexist=0.
     *
     * The first loadColumn() call answers SHOW TABLES, the next ones return the
     * remote_filename values.
     *
     * @param array<int, string|null> $remoteFilenames
     */
    private function createMockDatabaseWithMissingFiles(array $remoteFilenames): DatabaseInterface
    {
        $database = $this->createMockDatabase();

        return new class ($database, $remoteFilenames) implements DatabaseInterface {
            private bool $tablesQueried = false;

            /**
             * @param array<int, string|null> $remoteFilenames
             */
            public function __construct(
                private readonly DatabaseInterface $database,
                private readonly array $remoteFilenames,
            ) {}

            public function getVersion(): string
            {
                return $this->database->getVersion();
            }

            public function getQuery(bool $new = false): QueryInterface
            {
                return $this->database->getQuery($new);
            }

            public function setQuery(QueryInterface|string $query, int $offset = 0, int $limit = 0): self
            {
                return $this;
            }

            public function loadResult(): mixed
            {
                return $this->database->loadResult();
            }

            public function loadColumn(): array
            {
                if (! $this->tablesQueried) {
                    $this->tablesQueried = true;

                    return ['#__akeebabackup_backups'];
                }

                return $this->remoteFilenames;
            }

            public function loadAssoc(): ?array
            {
                return null;
            }

            public function loadAssocList(string $key = '', string $column = ''): array
            {
                return [];
            }

            public function loadObject(): ?object
            {
                return null;
            }

            public function loadObjectList(): array
            {
                return [];
            }

            public function execute(): bool
            {
                return true;
            }

            public function quoteName(array|string $name, ?string $as = null): array|string
            {
                return $this->database->quoteName($name, $as);
            }

            public function quote(array|string $text, bool $escape = true): array|string
            {
                return $this->database->quote($text, $escape);
            }

            public function getPrefix(): string
            {
                return '#__';
            }

            public function getNullDate(): string
            {
                return '0000-00-00 00:00:00';
            }

            public function getTableList(): array
            {
                return $this->database->getTableList();
            }
        };
    }

    /**
     * Create a mock database that simulates Akeeba Backup NOT being installed
     */
    private function createMockDatabaseWithEmptyTables(): DatabaseInterface
    {
        return new class implements DatabaseInterface {
            public function getVersion(): string
            {
                return '8.0.30';
            }

            public function getQuery(bool $new = false): QueryInterface
            {
                return $this->createMockQuery();
            }

            public function setQuery(QueryInterface|string $query, int $offset = 0, int $limit = 0): self
            {
                return $this;
            }

            public function loadResult(): mixed
            {
                return null;
            }

            public function loadColumn(): array
            {
                // Return empty array to indicate tables don't exist
                return [];
            }

            public function loadAssoc(): ?array
            {
                return null;
            }

            public function loadAssocList(string $key = '', string $column = ''): array
            {
                return [];
            }

            public function loadObject(): ?object
            {
                return null;
            }

            public function loadObjectList(): array
            {
                return [];
            }

            public function execute(): bool
            {
                return true;
            }

            public function quoteName(array|string $name, ?string $as = null): string
            {
                return is_array($name) ? '' : $name;
            }

            public function quote(array|string $text, bool $escape = true): string
            {
                return is_string($text) ? sprintf("'%s'", $text) : '';
            }

            public function getPrefix(): string
            {
                return '#__';
            }

            public function getNullDate(): string
            {
                return '0000-00-00 00:00:00';
            }

            public function getTableList(): array
            {
                return [];
            }

            private function createMockQuery(): QueryInterface
            {
                return new class implements QueryInterface {
                    public function select(array|string $columns): self
                    {
                        return $this;
                    }

                    public function from(string $table, ?string $alias = null): self
                    {
                        return $this;
                    }

                    public function where(array|string $conditions): self
                    {
                        return $this;
                    }

                    public function join(string $type, string $table, string $condition = ''): self
                    {
                        return $this;
                    }

                    public function leftJoin(string $table, string $condition = ''): self
                    {
                        return $this;
                    }

                    public function innerJoin(string $table, string $condition = ''): self
                    {
                        return $this;
                    }

                    public function order(array|string $columns): self
                    {
                        return $this;
                    }

                    public function group(array|string $columns): self
                    {
                        return $this;
                    }

                    public function having(array|string $conditions): self
                    {
                        return $this;
                    }

                    public function __toString(): string
                    {
                        return '';
                    }

                    public function setLimit(int $limit = 0, int $offset = 0): self
                    {
                        return $this;
                    }
                };
            }
        };
    }
}
