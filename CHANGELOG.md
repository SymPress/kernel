# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html)
where applicable.

## 1.1.26 — 2026-12-23

- Pass hook arguments by position only, as `do_action()` requires. Current PHPStan and WordPress stubs report this.

## 1.1.25 — 2026-12-23

- Fail container compilation when a REST route sets `host`, `schemes` or `condition`. WordPress ignores them, so the route answered without the restriction. Move such checks to the permission callback.

## 1.1.24 — 2026-12-23

- Answer REST requests with status 400 when body or query contradict a path parameter, e.g. `/items/5?id=7`. The permission callback could check one value while the controller received the other. If a route changes a value that is also in its path, use a different name for the new value.

## 1.1.23 — 2026-12-23

- Write logs next to the private cache when `var/log` lies in the webroot, as in a classic WordPress install where the project directory is served itself. Check `var/log` there and delete old log files. `APP_LOG_DIR` stays as configured.

## 1.1.22 — 2026-12-18

- Update affected Symfony components in the lock file to 8.1.15. Require patched HTTP, routing and expression components and exclude affected ErrorHandler releases.

## 1.1.21 — 2026-12-04

- Clean up initialized services after a container-ready hook or bundle boot fails. Bundles that started booting are shut down in reverse order, and the original boot error reaches the caller. Retrying removes callbacks from the failed boot.
- Honor optional reset method tags on shutdown-aware services and invoke equivalent callbacks once.

## 1.1.20 — 2026-12-03

- Load registered extensions without explicit configuration in `lint:container` and `container:dump --format=php`, like the runtime build does. Since 1.1.18 both could report missing services (for example `maker.file_manager` from MakerBundle) for a container that boots fine.

## 1.1.19 — 2026-11-28

- Update the locked Symfony components to 8.1.12 for the November 25 security advisories.

## 1.1.18 — 2026-11-23

- Stop recompiling on every request when more than 32 bundle sets are live (multisite). Warm hits refresh the bundle-set metadata mtime at most hourly (not for a read-only prewarmed cache), and metadata beyond the 32-set cap is evicted only after 30 days without use. Before, the oldest set by creation time was evicted, so each recompile evicted another live set.
- Treat a symlinked implicit `var/cache/<env>/kernel` directory as untrusted and use the private fallback. Before, `resolve()` returned the symlink and every request failed with HTTP 500 after a full compile. An explicit `APP_CACHE_DIR` whose `kernel` entry is a symlink now fails in `CachePath::resolve()` with the existing diagnostic.
- Require `config/bundles.php` once per boot. A cold boot used to require it twice, so a file that declares a function or class failed with "Cannot redeclare". `BundleDiscovery` accepts the loaded configuration as an optional trailing constructor argument.
- On multisite, refuse to activate a "Network: true" plugin package from a site admin's package page, as core's `plugins.php` does. Activation also requires the `activate_plugin` meta capability for the entry.
- After a warm cache hit, `container:dump` and `debug:container --parameters/--tag/--types/--env-vars` show a freshly configured builder instead of the bootstrap stub. `lint:container` now always compiles the configured container instead of reporting "valid" whenever a runtime container exists.
- Let Dependabot update the pinned GitHub Actions (CI only).

## 1.1.17 — 2026-11-16

- Stop failing the boot when another local user pre-creates the predictable temporary cache root (`<tmp>/sympress-kernel-<uid>-<hash>`) as a directory or symlink. The kernel still never adopts such a path; it reuses or atomically creates a randomly suffixed private sibling (mode 0700, owned by the PHP user) and logs the switch.

## 1.1.16 — 2026-11-16

- Keep compiled-container metadata per bundle set in `meta_<bundle-set>.json` instead of one shared `meta.json`. On multisite, sites with different SymPress plugins or themes no longer overwrite each other's metadata, so requests alternating between them stop recompiling the container under the exclusive lock. Cleanup keeps every generation that metadata still references and caps metadata at 32 bundle sets. The legacy `meta.json` is ignored and removed; the first request after the upgrade compiles once per bundle set.
## 1.1.15 — 2026-11-15

- Trust a kernel cache directory only when the PHP process user owns it and no parent up to the project (or up to `/` outside the project) is group/world-writable without the sticky bit. Compiled containers and `discovery-packages.json` must be owned by the same user. A local user who can write to `var/cache` can no longer plant a `kernel/` directory whose PHP the kernel executes. An untrusted implicit cache moves to the private fallback; an explicit `APP_CACHE_DIR` below a shared parent now fails with a diagnostic.

## 1.1.14 — 2026-11-06

- Require the patched Symfony Config, Filesystem, HttpFoundation, HttpKernel, Routing and Yaml components from the 8.1.11 security release.
- Rebuild the production kernel cache after upgrading so compiled route tables include the fix for CVE-2026-118516.

## 1.1.13 — 2026-10-24

- Qualify native Symfony 8.2 service shutdown in the WordPress App lifecycle, with final cleanup, error continuation and shutdown-aware autoconfiguration. The native path stays inactive on Symfony 8.1 and Service Contracts 3.7.
- Finish shutting down every bundle and clear the kernel state when a bundle shutdown throws, then rethrow the first failure.

## 1.1.12 — 2026-10-24

- Keep the per-file source manifest of each container generation in `sources_<key>.json` next to `meta.json`, so warm requests no longer parse one entry per kernel and bundle source file. Older metadata that still embeds `source_resources` stays readable; the immutable policy never reads the sidecar.
- Read the immutable cache policy once per fingerprinter and document the per-request cost of mutable warm hits: immutable release snapshots should set `SYMPRESS_KERNEL_IMMUTABLE_CACHE=1` together with a build ID.
- Resolve the kernel configuration and cache path once per boot and pass the resolved cache directory to bundle discovery. `BundleDiscovery` and `KernelPackageManifestCache` accept it as an optional trailing constructor argument.
- Skip the `composer.json` probe for packages restored from the discovery manifest; the manifest fingerprints already validated those files.
- Dispatch frontend routes through matcher tables compiled with the container instead of one regular expression per route on every request. Routes with a `condition` keep the runtime matcher. `RouteLoader` gains an optional fourth constructor argument.
- Carry package-manager notices in a short-lived per-user transient instead of the `kernel-package-message` query argument, so a crafted link cannot place arbitrary text in an admin notice.
- Load bundle XLIFF files with `LIBXML_NONET`.
- Document that `WpContext` flags are request-derived and never an authorization check.

## 1.1.11 — 2026-10-23

- Check for a regular file before reading resource metadata, so a missing resource such as `symfony_register_bundles` no longer leaves a suppressed `stat()` warning in PHP's `error_get_last()`. WordPress no longer adds the `php-error` admin body class and shifts the sidebar by 2em. Fingerprint formats are unchanged.

## 1.1.10 — 2026-10-16

- Require Symfony YAML 8.1.6 or newer to exclude the inline lexer recursion issue CVE-2026-109413.
- Require Symfony HttpFoundation 8.1.9 or newer for the CVE-2026-108082 header parser fix and its whitespace-separator correction.
- Verify dependency version boundaries, bounded expression and YAML parsing, and header splitting without changing trusted configuration inputs.

## 1.1.9 — 2026-10-15

- Require Symfony ExpressionLanguage 8.1.9 or newer to exclude releases affected by CVE-2026-109449.

## 1.1.8 — 2026-10-09

- Require maintained Symfony Routing and YAML 8.1 or newer, excluding the vulnerable 8.0 releases covered by the May 2026 advisories.
- Require Symfony DependencyInjection 8.1.8 or newer so environment placeholders reused after an earlier extension discards them remain resolvable in compiled containers.
- Verify environment resolution through container creation and cached-container reload with two extensions sharing an overridden environment value.
- Document the native Symfony 8.2 compile-time environment log and add a synthetic availability probe that outputs names and configuration paths only. Stable dependencies remain unchanged; the feature requires the future upstream API.

## 1.1.7 — 2026-10-06

- Isolate native compiler-pass state when rebuilding a runtime container after
  newly discovered resources change its identity. Doctrine event listeners and
  other passes now populate the final container instead of retaining definitions
  from the discarded first candidate.

## 1.1.6 — 2026-10-06 (withdrawn)

- An accidental duplicate of the v1.1.5 source, created before a fetch completed.
  Immutable repository tags retain it for audit. Use v1.1.7 for the compiler fix.

## 1.1.5 — 2026-10-05

- Store container metadata and discovery descriptors as atomic private JSON, so unchanged readers retain OPcache entries while CLI publications remain visible to existing FPM workers with timestamp validation disabled. Ignore and rebuild legacy PHP metadata without executing it.
- Restore automatic private-cache fallback outside served directories for classic WordPress webroots and cold read-only projects; reject pre-created symlinks, foreign owners and writable shared cache roots.

## 1.1.4 — 2026-10-03

- Fail unsafe explicit APP_CACHE_DIR settings with deployment guidance and migrate implicit legacy caches once into visible durable project storage shared by CLI/PHP-FPM.
- Refresh mutable metadata/discovery OPcache reads after atomic replacement while retaining immutable build-ID cache behavior.
- Admit the stable SYMPRESS_PROJECT_DIR cache identity as a safe environment parameter without changing active release discovery.

## 1.1.3 — 2026-10-02

- Default mutable cache validation to mtime/size metadata; keep content hashing as an explicit `SYMPRESS_KERNEL_CONTENT_HASHES=1` mode. Warm container and discovery reads retain OPcache entries.
- Verify upgrade from group-writable caches without executing or modifying prior metadata, discovery or container artifacts.

## 1.1.2 — 2026-10-02

- Validate consumed configuration content once per mutable warm request while preserving same-timestamp edits, imported resources and the explicit immutable build-ID policy.
- Boot existing installations with group-writable compiled-cache directories through a fresh private generation without executing or chmod-adopting prior PHP cache artifacts.

### Added

- Bridge `App::enableDebug()` and `App::disableDebug()` to an optional profiler service.

### Changed

- Split package-manager actions, package-manager rendering, kernel configuration, runtime container cache, and core service registration into focused collaborators.
- Adopt shared SymPress QA tooling and PHP 8.5 package constraints.

### Fixed

- Normalize mixed metadata, route, hook, environment, and WordPress context inputs before using them as typed kernel state.
