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
 * Describes the operating system and web server the site is running on.
 *
 * Many checks were written with Linux and Apache in mind: they read .htaccess,
 * interpret POSIX permission bits, or recommend NTP and sendmail. On Windows
 * Server with IIS those assumptions give false positives or false reassurance.
 * This value object is the single place that answers "what OS and web server is
 * this?", so individual checks ask it instead of each sniffing $_SERVER for
 * themselves.
 *
 * Detection:
 * - OS family comes from PHP_OS_FAMILY ('Windows', 'Linux', 'Darwin', 'BSD', ...).
 * - Web server comes from the SERVER_SOFTWARE server variable (for example
 *   "Microsoft-IIS/10.0", "Apache/2.4.58", "nginx/1.25.3", "LiteSpeed"), with the
 *   PHP SAPI as a fallback (apache2handler, litespeed, frankenphp). When
 *   SERVER_SOFTWARE is missing but IIS-only variables such as APP_POOL_ID are
 *   present, IIS is assumed.
 *
 * Checks obtain an instance through AbstractHealthCheck::getServerEnvironment();
 * tests inject a fixed instance with AbstractHealthCheck::setServerEnvironment().
 *
 * @since 3.10.0
 */
final class ServerEnvironment
{
    private ?WebServer $webServer = null;

    /**
     * @param string                    $osFamily                 Value in the format of PHP_OS_FAMILY
     * @param string                    $serverSoftware           Value in the format of $_SERVER['SERVER_SOFTWARE'], '' when unknown
     * @param string                    $sapi                     Value in the format of PHP_SAPI
     * @param ?IisApplicationHostConfig $iisApplicationHostConfig Reader for IIS applicationHost.config, null to
     *                                                            locate it from the environment
     *
     * @since 3.10.0
     */
    public function __construct(
        private readonly string $osFamily,
        private readonly string $serverSoftware = '',
        private readonly string $sapi = '',
        private ?IisApplicationHostConfig $iisApplicationHostConfig = null,
    ) {}

    /**
     * Build an instance describing the current request's environment.
     *
     * @return self Environment read from PHP_OS_FAMILY, PHP_SAPI and $_SERVER
     *
     * @since 3.10.0
     */
    public static function fromGlobals(): self
    {
        $serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? '';
        $serverSoftware = \is_string($serverSoftware) ? $serverSoftware : '';

        // IIS FastCGI normally sets SERVER_SOFTWARE, but some proxies and
        // configurations strip it. These variables are only set by IIS.
        if ($serverSoftware === '' && (isset($_SERVER['APP_POOL_ID']) || isset($_SERVER['IIS_WasUrlRewritten']))) {
            $serverSoftware = 'Microsoft-IIS';
        }

        return new self(\PHP_OS_FAMILY, $serverSoftware, \PHP_SAPI);
    }

    /**
     * Get the operating system family.
     *
     * @return string One of PHP_OS_FAMILY's values, e.g. 'Windows' or 'Linux'
     *
     * @since 3.10.0
     */
    public function getOsFamily(): string
    {
        return $this->osFamily;
    }

    /**
     * Whether the site runs on Windows, where POSIX permissions, sendmail and NTP
     * daemons do not apply.
     *
     * @return bool True when PHP_OS_FAMILY is 'Windows'
     *
     * @since 3.10.0
     */
    public function isWindows(): bool
    {
        return $this->osFamily === 'Windows';
    }

    /**
     * Get the raw server software string, e.g. "Microsoft-IIS/10.0".
     *
     * @return string The server software, or '' when not known (e.g. CLI)
     *
     * @since 3.10.0
     */
    public function getServerSoftware(): string
    {
        return $this->serverSoftware;
    }

    /**
     * Get the detected web server.
     *
     * @return WebServer The web server, or WebServer::Unknown when it cannot be determined
     *
     * @since 3.10.0
     */
    public function getWebServer(): WebServer
    {
        return $this->webServer ??= $this->detectWebServer();
    }

    /**
     * Whether the site runs behind Microsoft IIS, which uses web.config rather than .htaccess.
     *
     * @return bool True when IIS was detected
     *
     * @since 3.10.0
     */
    public function isIis(): bool
    {
        return $this->getWebServer() === WebServer::Iis;
    }

    /**
     * Get a reader for IIS's server-level applicationHost.config.
     *
     * Settings such as URL Rewrite rules and static content caching can be defined
     * there instead of in the site's web.config. The file is usually not readable
     * by the application pool, so the reader may return null; checks must then
     * say they cannot see server-level settings rather than report them missing.
     *
     * @return IisApplicationHostConfig The reader
     *
     * @since 3.10.2
     */
    public function getIisApplicationHostConfig(): IisApplicationHostConfig
    {
        return $this->iisApplicationHostConfig ??= IisApplicationHostConfig::fromGlobals();
    }

    /**
     * Describe the SMTP relay PHP mail() uses on Windows, from php.ini.
     *
     * Windows has no local sendmail, so mail() connects to the php.ini SMTP host and
     * port. An empty host or a loopback default (localhost, 127.0.0.1, ::1) counts as
     * not configured, because it only works when a mail server runs on the same machine.
     *
     * @return array{host: string, port: string, configured: bool} Host and port (defaults filled in) and
     *                                                              whether a non-loopback relay is set
     *
     * @since 3.10.0
     */
    public function getPhpMailRelay(): array
    {
        $host = trim((string) ini_get('SMTP'));
        $port = trim((string) ini_get('smtp_port'));

        return [
            'host' => $host !== '' ? $host : 'localhost',
            'port' => $port !== '' ? $port : '25',
            'configured' => ! in_array(strtolower($host), ['', 'localhost', '127.0.0.1', '::1', '[::1]'], true),
        ];
    }

    /**
     * Detect the web server from SERVER_SOFTWARE, falling back to the SAPI.
     *
     * LiteSpeed is matched before Apache because LiteSpeed can be configured to
     * report itself as Apache-compatible.
     *
     * @return WebServer The detected web server
     */
    private function detectWebServer(): WebServer
    {
        $software = strtolower($this->serverSoftware);

        if ($software !== '') {
            if (str_contains($software, 'microsoft-iis')) {
                return WebServer::Iis;
            }

            if (str_contains($software, 'litespeed')) {
                return WebServer::LiteSpeed;
            }

            if (str_contains($software, 'nginx') || str_contains($software, 'openresty')) {
                return WebServer::Nginx;
            }

            if (str_contains($software, 'caddy') || str_contains($software, 'frankenphp')) {
                return WebServer::Caddy;
            }

            if (str_contains($software, 'apache')) {
                return WebServer::Apache;
            }
        }

        return match ($this->sapi) {
            'apache2handler' => WebServer::Apache,
            'litespeed' => WebServer::LiteSpeed,
            'frankenphp' => WebServer::Caddy,
            default => WebServer::Unknown,
        };
    }
}
