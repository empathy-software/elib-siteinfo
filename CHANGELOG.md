
# Changelog


## [4.2.0] - 2026-12-09

### Added

- Vendor-aware SEO: `SiteInfo::forVendor()`, `resolveVendorId()`, `cacheKey()`, and per-key fallback from vendor rows to global (`vendor_id IS NULL`).
- Optional DI `SiteInfoVendorResolver` callable for storefront Host → vendor mapping.
- Unscoped-admin vendor scope picker on SEO settings (soft dependency on `VendorContext` / `VendorModel`).
- Plugin caches under `site_info_{vendorId}` when scoped.

### Fixed

- Settings save loop used `break` when a POST key was missing; now `continue`.


## [4.1.5] - 2026-11-30

### Fixed

- Resolve Memcached via `CACHE_HOST` (or compose hostname `app` / `app-{stack}`) instead of rewriting `DB_SERVER`. Shared staging `mysql` + multi-stack `nginx-proxy` made the old `db-` → `cache-` mapping collide or miss Memcached entirely.


## [4.1.4] - 2026-03-31

### Fixed

- Return type


## [4.1.3] - 2026-03-22

### Fixed

- Fix method signatures
- Fix module gen types


## [4.1.2] - 2026-03-03

### Fixed

- Use tagged redbean version


## [4.1.1] - 2025-12-10

### Fixed

- Filter out blog image data in meta descriptions


## [4.1.0] - 2025-11-29

### Changed

- Upgrade to Bootstrap 5


## [4.0.0] - 2025-05-28

### Changed

- Bump ELib Base version

### Fixed

- Misc fixes


## [3.0.0] - 2025-05-23

### Changed

- Bump ELib Base version


## [2.0.0] - 2025-05-17

### Changed

- Bump `elib-base` version
