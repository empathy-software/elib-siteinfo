<?php

declare(strict_types=1);

namespace Empathy\ELib\Settings;

use Empathy\MVC\DI;

/**
 * SEO / site settings from the `setting` table.
 *
 * Vendor resolution (in order):
 * 1. Explicit {@see forVendor()}
 * 2. Admin stash `vendor` (logged-in vendor operator)
 * 3. Optional DI `SiteInfoVendorResolver` callable (e.g. Host → tenant)
 *
 * Per-key fallback: vendor-scoped row → global (`vendor_id IS NULL`).
 */
class SiteInfo
{
    private int $forcedVendorId = 0;

    private bool $vendorForced = false;

    /** @var list<string> */
    private array $settings;

    public function __construct()
    {
        $raw = DI::getContainer()->get('SiteInfoSettings');
        $this->settings = is_array($raw) ? array_values($raw) : [];
    }

    /**
     * Immutable-ish clone scoped to a vendor (0 = global rows only).
     */
    public function forVendor(int $vendorId): self
    {
        $clone = clone $this;
        $clone->forcedVendorId = max(0, $vendorId);
        $clone->vendorForced = true;

        return $clone;
    }

    public function resolveVendorId(): int
    {
        if ($this->vendorForced) {
            return $this->forcedVendorId;
        }

        try {
            $vendor = DI::getContainer()->get('Stash')->get('vendor');
            if (is_array($vendor) && isset($vendor['id']) && (int) $vendor['id'] > 0) {
                return (int) $vendor['id'];
            }
        } catch (\Throwable) {
            //
        }

        try {
            $c = DI::getContainer();
            if ($c->has('SiteInfoVendorResolver')) {
                $resolver = $c->get('SiteInfoVendorResolver');
                if (is_callable($resolver)) {
                    $id = (int) $resolver();
                    if ($id > 0) {
                        return $id;
                    }
                }
            }
        } catch (\Throwable) {
            //
        }

        return 0;
    }

    /** Cache key segment for VCache (global or per-vendor). */
    public function cacheKey(): string
    {
        $id = $this->resolveVendorId();

        return $id > 0 ? 'site_info_'.$id : 'site_info';
    }

    public function loadSettings()
    {
        $vendorId = $this->resolveVendorId();
        $settings = new \stdClass();
        foreach ($this->settings as $name) {
            $value = $this->loadOne((string) $name, $vendorId);
            if (($value === null || $value === '') && $vendorId > 0) {
                $value = $this->loadOne((string) $name, 0);
            }
            $settings->{$name} = $value ?? '';
        }

        return $settings;
    }

    public function getSettings()
    {
        return $this->settings;
    }

    public function getAll()
    {
        return $this->loadSettings();
    }

    private function loadOne(string $name, int $vendorId): ?string
    {
        $sql = 'name = ?';
        $params = [$name];
        if ($vendorId > 0) {
            $sql .= ' AND vendor_id = ?';
            $params[] = $vendorId;
        } else {
            $sql .= ' AND vendor_id IS NULL';
        }

        $setting = \R::findOne('setting', $sql, $params);
        if ($setting === null) {
            return null;
        }
        $value = $setting->value ?? null;

        return is_string($value) || is_numeric($value) ? (string) $value : null;
    }
}
