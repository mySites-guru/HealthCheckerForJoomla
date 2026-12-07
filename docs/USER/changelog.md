---
title: Changelog
description: Complete history of features, fixes, and improvements across every release of Health Checker for Joomla.
---

# Changelog

A complete history of features, fixes, and improvements across every release.

## Version 3.10

### [3.10.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.10.1) <Badge type="info" text="7 Dec 2026" />

- [Feature] Joomla's update manager now shows a changelog for Health Checker, and the info link on each update opens the notes for that specific release
- [Internal] All extension manifests now use the same author name

### [3.10.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.10.0) <Badge type="info" text="7 Dec 2026" />

- [Feature] Added OS and web-server detection, and checks now adapt their advice and results on Windows and IIS servers ([#142](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/142)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Feature] Added a Filesystem - Local Folders health check ([#143](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/143)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Feature] Added a Site Root Path (JPATH_ROOT) health check ([#139](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/139)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Feature] The sitemap check now finds XML sitemaps declared in robots.txt ([#138](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/138)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] Session Save Path no longer reports a false CRITICAL when the site uses a session handler other than files, such as database or Redis ([#140](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/140)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] Backup Files Exist now counts Akeeba backups stored remotely as available ([#141](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/141)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] Provider and category logos now display when Joomla is installed in a subdirectory ([#146](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/146)) ([#136](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/136)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] When Run Again fails because the session has expired, you now see a session-expired message instead of a 403 error ([#144](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/144)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Security] The sitemap check now keeps NUL bytes out of its disk lookup, and its note about the limit is corrected ([#148](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/148))
- [Internal] The stated check counts now match the checks in the code ([#151](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/151))
- [Internal] Fixed Server Time threshold tests that failed intermittently because they raced the clock ([#147](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/147))
- [Internal] Pinned PHPStan, Rector and ECS to the versions the config supports ([#145](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/145)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] The .htaccess Protection check now reports Good ("not applicable") on web servers that do not read .htaccess files, such as nginx, Caddy and FrankenPHP, where it used to show a warning ([#142](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/142)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] A relative `logoUrl` from a third-party provider or category plugin now resolves against the site root, not `/administrator/`. Plugins that relied on the old behaviour should use a root-relative or absolute URL ([#146](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/146)) (Thanks [@alex-revo](https://github.com/alex-revo))

## Version 3.9

### [3.9.10](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.10) <Badge type="info" text="11 Mar 2026" />

- [Internal] Updated Spanish (es-ES) translations: fixed terminology consistency and added 4 new translation keys ([#120](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/120)) (Thanks [@alamarte](https://github.com/alamarte))
- [Internal] Added missing Russian translations for open_basedir warnings ([#119](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/119)) (Thanks [@alex-revo](https://github.com/alex-revo))

### [3.9.9](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.9) <Badge type="info" text="11 Mar 2026" />

- [Fix] Fixed filesystem operations failing when `open_basedir` is enabled, preventing errors on restricted hosting environments ([#115](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/115)) (Thanks [@alex-revo](https://github.com/alex-revo))

### [3.9.8](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.8) <Badge type="info" text="11 Mar 2026" />

- [Internal] Extract zip package build into separate `buildzips.sh` script
- [Fix] Let Joomla's own cascade handle child extension removal instead of manually managing it

### [3.9.5](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.5) <Badge type="info" text="11 Mar 2026" />

- [Fix] Fixed package uninstall leaving plugins behind when removing the extension package ([#114](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/114))
- [Fix] Corrected plugin ID attributes in package manifest to ensure child plugins are properly uninstalled
- [Internal] Updated uninstall documentation to recommend using package removal instead of individual uninstall
- [Internal] Updated documentation to reflect mySites.guru branding, replacing Panopticon references
- [Internal] Added documentation page explaining package vs individual installation options

### [3.9.4](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.4) <Badge type="info" text="10 Mar 2026" />

- [Fix] Fixed translation errors and improved wording in the Spanish (es-ES) language file ([#112](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/112)) (Thanks [@alamarte](https://github.com/alamarte))
- [Internal] Restored translator credit in es-ES language file header

### [3.9.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.3) <Badge type="info" text="9 Mar 2026" />

- [Fix] Fixed Open Graph meta tags not being recognized when using the `name=` attribute instead of `property=`, resolving false positives in SEO checks ([#109](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/109)) (Thanks [@nzrunner](https://github.com/nzrunner))

### [3.9.2](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.2) <Badge type="info" text="8 Mar 2026" />

- [Feature] Added support for checking alternative sitemap paths to detect dynamically generated XML sitemaps ([#102](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/102)) (Thanks [@nzrunner](https://github.com/nzrunner))

### [3.9.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.1) <Badge type="info" text="8 Mar 2026" />

- [Fix] Plugins and module are no longer re-enabled or re-published on extension updates, only on fresh installs ([#106](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/106)) (Thanks [@nzrunner](https://github.com/nzrunner))

### [3.9.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.9.0) <Badge type="info" text="8 Mar 2026" />

- [Feature] Sitemap check now detects dynamically generated sitemaps via HTTP fallback when no physical sitemap file exists on disk ([#105](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/105)) (Thanks [@nzrunner](https://github.com/nzrunner))

## Version 3.8

### [3.8.5](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.8.5) <Badge type="info" text="8 Mar 2026" />

- [Fix] Fixed Media Manager Thumbnails check reading wrong parameter, causing it to always report thumbnails as disabled ([#100](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/100)) ([#104](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/104)) (Thanks [@nzrunner](https://github.com/nzrunner))
- [Fix] Fixed Twitter Card check not detecting `property` attribute, only matching `name` attribute ([#101](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/101)) ([#103](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/103)) (Thanks [@nzrunner](https://github.com/nzrunner))

### [3.8.4](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.8.4) <Badge type="info" text="7 Mar 2026" />

- [Fixed] Add missing XML configuration for the Custom Fields Search Index check, so it can be toggled on/off in plugin settings ([#99](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/99)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Internal] Add Russian translations for Smart Search Filters and Custom Fields Search Index checks ([#99](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/99)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Internal] Rebuilt documentation

### [3.8.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.8.3) <Badge type="info" text="6 Mar 2026" />

- [Internal] Updated es-ES Spanish translations to v3.8.2 ([#96](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/96)) (Thanks [@alamarte](https://github.com/alamarte))
- [Internal] Rebuilt documentation

### [3.8.2](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.8.2) <Badge type="info" text="4 Mar 2026" />

- [Feature] Added es-ES translations for `fields_search_index` and `search_filters` checks ([#94](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/94)) (Thanks [@alamarte](https://github.com/alamarte))
- [Fix] Fixed unmatched single quote in release script heredoc

### [3.8.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.8.1) <Badge type="info" text="3 Mar 2026" />

- [Internal] Rebuilt documentation
- [Feature] Added Smart Search filter health check ([#87](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/87)) ([#90](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/90))
- [Feature] Added custom fields search index health check ([#88](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/88)) ([#92](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/92))
- [Feature] Added Russian language translation ([#93](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/93)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Internal] Added translation gap detection to release script
- [Internal] Added CODEOWNERS file

## Version 3.7

### [3.7.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.7.3) <Badge type="info" text="3 Mar 2026" />

- [Feature] Added translation support for the Explore button ([#86](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/86)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Internal] Updated documentation and website for v3.7.3

### [3.7.2](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.7.2) <Badge type="info" text="2 Mar 2026" />

- [Feature] Made Explore and Docs buttons translatable ([#82](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/82)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] Added missing translation for extensions.discover check
- [Internal] Updated Russian (ru-RU) translations ([#83](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/83)) (Thanks [@alex-revo](https://github.com/alex-revo))

### [3.7.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.7.1) <Badge type="info" text="1 Mar 2026" />

- [Internal] Updated Spanish (es-ES) translations to v3.7.0 ([#81](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/81)) (Thanks [@alamarte](https://github.com/alamarte))
- [Internal] Rebuilt documentation for v3.7.1 release

### [3.7.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.7.0) <Badge type="info" text="1 Mar 2026" />

- [Feature] Added Discover check that detects uninstalled extensions left on the filesystem, helping identify extensions that were unpacked but never fully installed ([#78](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/78)) (Thanks [@alex-revo](https://github.com/alex-revo))

## Version 3.6

### [3.6.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.6.3) <Badge type="info" text="1 Mar 2026" />

- [Fix] Make report export strings translatable ([#77](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/77)) (Thanks [@alex-revo](https://github.com/alex-revo))

### [3.6.2](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.6.2) <Badge type="info" text="28 Feb 2026" />

- [Fix] Fixed fatal error when plugins are installed without the component ([#73](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/73)) (Thanks [@Stevepic](https://github.com/Stevepic))
- [Feature] Site domain is now included in export filenames ([#71](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/71)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Feature] Issues Only reports now hide the Good summary section and filter footer providers ([#70](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/70)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] Added missing translation for extensions.joomla_update_stability ([#68](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/68)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Internal] "Generated by" footer now links to joomlahealthchecker.com instead of GitHub
- [Security] Updated docs dependencies to fix rollup, minimatch, and markdown-it vulnerabilities

### [3.6.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.6.1) <Badge type="info" text="27 Feb 2026" />

- [Feature] Added Russian (ru-RU) language translation for the module and fixed some existing translations ([#69](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/69)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Fix] Fixed double-nested GitHub username links in changelog

### [3.6.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.6.0) <Badge type="info" text="27 Feb 2026" />

- [Feature] Added Joomla Update Minimum Stability check — warns when your update channel is set to a less stable release level ([#67](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/67))
- [Fix] Resolved Joomla Update Channel detection issue ([#65](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/65)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Feature] Added Russian (ru-RU) translation ([#66](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/66)) (Thanks [@alex-revo](https://github.com/alex-revo))

## Version 3.5

### [3.5.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.5.1) <Badge type="info" text="26 Feb 2026" />

- [Feature] Added action URLs to Extensions category health checks, enabling one-click navigation to resolve extension issues ([#62](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/62)) (Thanks [@alex-revo](https://github.com/alex-revo))

### [3.5.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.5.0) <Badge type="info" text="26 Feb 2026" />

- [Feature] Added update channel health check — verifies Joomla is configured to receive updates from the expected release channel ([#60](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/60)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Feature] Made Joomla version check channel-aware, so it validates against the correct version for your configured update channel (stable, testing, etc.) ([#61](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/61))
- [Fix] Added missing title language key for the update channel check

## Version 3.4

### [3.4.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.4.3) <Badge type="info" text="26 Feb 2026" />

- [Fix] Fixed 414 Request-URI Too Long error when exporting health check results by switching form submission from GET to POST ([#58](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/58)) (Thanks [@alex-revo](https://github.com/alex-revo))

### [3.4.2](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.4.2) <Badge type="info" text="26 Feb 2026" />

- [Security] Fixed XSS vulnerabilities and cleaned up code inconsistencies ([#57](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/57))
- [Internal] Updated documentation

### [3.4.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.4.1) <Badge type="info" text="26 Feb 2026" />

- [Feature] Export improvements ([#44](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/44)) (Thanks [@alex-revo](https://github.com/alex-revo))
- [Internal] Moved changelog into VitePress documentation site
- [Internal] Fixed release script ordering

### [3.4.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.4.0) <Badge type="info" text="26 Feb 2026" />

- [Feature] Dedicated Export page with format selection and filter options, including an "issues only" mode to export only warnings and critical results ([#50](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/50))
- [Feature] Markdown export format for sharing reports outside HTML ([#53](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/53))
- [Feature] Per-check export visibility settings, allowing checks to be hidden from exports ([#51](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/51))
- [Feature] BeforeReportExportDisplayEvent for plugins to inject custom banners into HTML exports ([#52](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/52))
- [Feature] Health check descriptions are now translatable via Joomla's language system
- [Internal] Rebuilt documentation for v3.3.7

## Version 3.3

### [3.3.6](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.3.6) <Badge type="info" text="26 Feb 2026" />

- [Feature] Added Spanish (es-ES) translation and translations documentation ([#49](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/49)) (Thanks [@alamarte](https://github.com/alamarte))
- [Fix] Fixed false positive detection with DJ-Catalog2 ([#41](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/41)) (Thanks [@blondie63](https://github.com/blondie63))
- [Internal] Added changelog generator script and changelog page
- [Internal] Added platform constraint for FrankenPHP container

### [3.3.5](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.3.5) <Badge type="info" text="26 Feb 2026" />

- [Fix] Menu Orphans check now lists the specific menu item titles that are broken, making it easier to find and fix orphaned links ([#45](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/45))
- [Fix] Unused Modules check now mentions `{loadmodule}` usage, so modules loaded via content plugins are accounted for ([#47](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/47))

### [3.3.4](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.3.4) <Badge type="info" text="25 Feb 2026" />

- [Fix] Fixed false positive orphaned tables for extensions using non-standard SQL install file paths by parsing XML manifests to discover actual SQL locations ([#41](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/41))
- [Fix] Fixed error when extension manifest lacks an `<install><sql>` section

### [3.3.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.3.3) <Badge type="info" text="24 Feb 2026" />

- [Feature] Module Position check now lists orphaned modules in the warning description ([#40](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/40))

### [3.3.2](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.3.2) <Badge type="info" text="22 Feb 2026" />

- [Feature] Added HealthStatus parameter to `getDocsUrl()` method, enabling status-aware documentation links ([#38](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/38))
- [Fix] Better error handling for ajax errors

### [3.3.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.3.1) <Badge type="info" text="22 Feb 2026" />

- [Fix] HTML markup now renders correctly in HTML export reports instead of displaying raw tags ([#36](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/36))
- [Feature] HTML export now includes a link to the documentation ([#37](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/37))
- [Fix] Improved HTML export layout and formatting ([#37](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/37))

### [3.3.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.3.0) <Badge type="info" text="17 Feb 2026" />

- [Feature] Added Core Directories health check — verifies essential Joomla directories like `/images` exist and are accessible ([#31](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/31))
- [Feature] Added Index File health check — ensures `index.html` security files are present in key directories ([#32](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/32))
- [Internal] Standardized `die()` statements to `die;` for consistency ([#30](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/30))
- [Internal] Removed duplicate docblocks from `performCheck()` methods ([#29](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/29))

## Version 3.2

### [3.2.6](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.2.6) <Badge type="info" text="9 Feb 2026" />

- [Fix] Fixed dark mode button visibility for Joomla 5 ([#27](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/27))

### [3.2.5](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.2.5) <Badge type="info" text="7 Feb 2026" />

- [Feature] Added Yootheme plugin to website homepage ([#25](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/25))
- [Internal] Updated documentation and website

### [3.2.4](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.2.4) <Badge type="info" text="6 Feb 2026" />

- [Fix] Fixed spinner alignment in pending check badges ([#24](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/24))

### [3.2.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.2.3) <Badge type="info" text="6 Feb 2026" />

- [Feature] Add Community Plugins page and toolbar button for discovering third-party extensions ([PR #21](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/21))
- [Feature] Add YOOtheme Pro Health Checker plugin listing to community plugins ([PR #23](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/23))
- [Feature] Add safe HTML formatting support for health check descriptions ([#14](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/14))
- [Feature] Add docsUrl and actionUrl properties to health check results for linking to documentation and Joomla admin pages
- [Feature] Refactor action_url to support conditional display with visual buttons ([#17](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/17), [PR #19](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/19))
- [Feature] Add cache buster to AJAX requests to prevent stale cached responses ([#9](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/9), [PR #10](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/10))
- [Feature] Add installer scripts to clean up obsolete files on update ([#4](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/4), [PR #8](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/8))
- [Feature] Add LLMs.txt support for AI discoverability
- [Fix] Fix missing brute force protection translation key ([#2](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/2), [PR #3](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/3))
- [Fix] Fix PasswordExpiryCheck false positive on fresh Joomla installs
- [Fix] Fix ActionLogsEnabledCheck false negative and remove bogus UserActionsLogCheck ([#5](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/5))
- [Fix] Fix Page Cache check to detect browser caching setting correctly
- [Fix] Fix PasswordPolicyCheck to read from com_users component params
- [Fix] Fix null pointer access in database health checks
- [Fix] Fix HealthCheckInterface documentation ([PR #15](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/15))
- [Fix] Add missing translation for Media Manager Thumbnails check ([#16](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/16))
- [Fix] Fix conflicting recommendations between health checks ([#20](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/20))
- [Fix] Fix formatting recommendations ([#13](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/13))
- [Fix] Add alt text to logo images for accessibility
- [Internal] Remove deprecated database.backup_age core check ([#6](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/6), [PR #7](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/7))
- [Internal] Remove redundant LegacyExtensionsCheck ([#11](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/11), [PR #12](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/12))
- [Internal] Remove bogus UserActionsLogCheck phantom check ([#5](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/5))
- [Internal] Add defensive permission checks to MySitesGuru plugin event handlers
- [Internal] Comprehensive documentation rebuild and user guide updates
- [Internal] Numerous code quality improvements, unit tests, and CI/CD enhancements

## Version 3.1

### [3.1.5](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.1.5) <Badge type="info" text="5 Feb 2026" />

- [Feature] Refactored action_url system to support conditional display with visual buttons, improving the user interface for actionable health check results ([#17](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/17), [#19](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/19))
- [Internal] Rebuilt documentation for v3.1.5 release

### [3.1.4](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.1.4) <Badge type="info" text="4 Feb 2026" />

- [Fix] Added missing translation for Media Manager Thumbnails check ([#16](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/16))
- [Internal] Fixed HealthCheckInterface documentation ([#15](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/15))
- [Internal] Updated test coverage badge in README

### [3.1.3](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.1.3) <Badge type="info" text="4 Feb 2026" />

- [Internal] Rebuilt documentation

### [3.1.2](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.1.2) <Badge type="info" text="4 Feb 2026" />

- [Security] Added defensive permission checks to MySitesGuru plugin event handlers to prevent unauthorized access
- [Internal] Updated documentation

### [3.1.1](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.1.1) <Badge type="info" text="30 Jan 2026" />

- [Feature] Added safe HTML formatting support for health check descriptions, allowing basic formatting like `<code>`, `<strong>`, and `<em>` tags in check results ([#14](https://github.com/mySites-guru/HealthCheckerForJoomla/pull/14), [#13](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/13))
- [Internal] Build process now auto-commits minified assets during release
- [Internal] Removed deprecated waitlist functionality and D1 database bindings from website
- [Internal] Code style fixes and documentation updates

### [3.1.0](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.1.0) <Badge type="info" text="27 Jan 2026" />

- [Internal] Removed the Legacy Extensions health check, which was redundant and no longer performing reliably ([#11](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/11))

## Version 3.0

### [3.0.40](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.40) <Badge type="info" text="27 Jan 2026" />

- [Performance] Added cache buster to AJAX requests to prevent stale responses from browser or proxy caching ([#9](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/9))
- [Internal] Rebuilt documentation

### [3.0.39](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.39) <Badge type="info" text="27 Jan 2026" />

- Maintenance release

### [3.0.38](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.38) <Badge type="info" text="27 Jan 2026" />

- [Fix] Removed deprecated `database.backup_age` check that relied on the obsolete `*_ak_stats` table ([#6](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/6))
- [Fix] Added installer scripts to clean up obsolete files when updating to a new version, including proper removal of `security.user_actions_log` ([#4](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/4), [#5](https://github.com/mySites-guru/HealthCheckerForJoomla/issues/5))
- [Internal] Release notes now link to related GitHub issues, with automatic comments posted on closed issues

### [3.0.37](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.37) <Badge type="info" text="27 Jan 2026" />

- [Fix] #2 Added missing translation key for brute force protection check
- [Internal] Consolidated website build scripts
- [Internal] Updated documentation

### [3.0.36](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.36) <Badge type="info" text="25 Jan 2026" />

- [Fix] Fixed PasswordExpiryCheck false positive on fresh Joomla installations
- [Fix] Fixed ActionLogsEnabledCheck false negative detection
- [Fix] Fixed Page Cache check to properly detect browser caching configuration
- [Fix] Fixed PasswordPolicyCheck to correctly read settings from com_users component params
- [Fix] Removed bogus UserActionsLogCheck that was reporting incorrect results
- [Feature] Added docsUrl and actionUrl properties to health check results, allowing checks to link to documentation and remediation actions
- [Feature] Added SEO meta tags to documentation pages
- [Fix] Added alt text to provider and category logo images for improved accessibility
- [Fix] Added alt text to dynamically rendered logo images
- [Internal] Documented getDocsUrl() and getActionUrl() methods in developer API reference
- [Internal] Updated documentation to reflect 129 checks (down from 130 after UserActionsLogCheck removal)
- [Internal] Changed GitHub toolbar button to link to CONTRIBUTING.md

### [3.0.35](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.35) <Badge type="info" text="23 Jan 2026" />

- [Fix] Fixed UnusedModulesCheck displaying object data instead of module names in warning messages
- [Feature] Added logo support for Akeeba Backup, Admin Tools, and mySites.guru provider plugins
- [Internal] Documentation and website updates

### [3.0.34](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.34) <Badge type="info" text="23 Jan 2026" />

- [Internal] Improved XML file formatting for better readability
- [Fix] Fixed broken documentation links (Thanks Marc)
- [Internal] Website updates and section simplification
- [Internal] Documentation rebuild

### [3.0.33](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.33) <Badge type="info" text="23 Jan 2026" />

- [Fix] Fixed detection of plugins using filesystem check rather than database query
- [Security] Removed debug code from source files
- [Internal] Removed hard-coded statistics
- [Internal] Improved code quality and expanded unit test coverage
- [Internal] Documentation rebuild

### [3.0.32](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.32) <Badge type="info" text="23 Jan 2026" />

- [Fix] Fixed HttpFactory::getHttp method for improved HTTP client handling
- [Fix] Added missing translation strings
- [Internal] Deprecated curl_close() call removed for PHP 8.0+ compatibility
- [Internal] Code quality improvements via Rector
- [Internal] Expanded unit test coverage with HTTP client mocking
- [Internal] Documentation rebuild

### [3.0.31](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.31) <Badge type="info" text="23 Jan 2026" />

- Maintenance release

### [3.0.30](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.30) <Badge type="info" text="23 Jan 2026" />

- [Internal] Fixed release script URL generation to correctly reference download package filenames
- [Internal] Updated documentation and website files

### [3.0.29](https://github.com/mySites-guru/HealthCheckerForJoomla/releases/tag/v3.0.29) <Badge type="info" text="23 Jan 2026" />

- Maintenance release


