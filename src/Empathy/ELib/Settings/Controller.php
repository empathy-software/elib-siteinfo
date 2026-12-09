<?php

declare(strict_types=1);

namespace Empathy\ELib\Settings;

use Empathy\ELib\AdminController;
use Empathy\MVC\DI;
use Empathy\MVC\Model;

/**
 * Admin SEO settings. Supports optional vendor scope when multi-vendor
 * VendorContext is available (soft dependency on elib-store).
 */
class Controller extends AdminController
{
    public function __construct($boot)
    {
        parent::__construct($boot);
        $vendor = $this->stash->get('vendor');
        if (is_array($vendor) && isset($vendor['id']) && (int) $vendor['id'] > 0) {
            $this->stash->store('vendorId', (int) $vendor['id']);
        }
    }

    public function clear_cache()
    {
        $cache = $this->stash->get('cache');
        if (is_object($cache) && method_exists($cache, 'clear')) {
            $cache->clear();
        }
        $this->redirect('admin/settings/cache');

        return false;
    }

    public function cache()
    {
        $cache = $this->stash->get('cache');
        $cache_data = is_object($cache) && method_exists($cache, 'getAllCacheData')
            ? $cache->getAllCacheData()
            : [];
        $this->assign('cache_data', $cache_data);
        $this->setTemplate('elib:admin/siteinfo/cache.tpl');
    }

    public function default_event(): void
    {
        $vendorId = $this->resolveEditVendorId();
        if ($vendorId > 0) {
            $this->stash->store('vendorId', $vendorId);
        } else {
            $this->stash->store('vendorId', null);
        }

        $service = DI::getContainer()->get('SiteInfo');
        $scoped = method_exists($service, 'forVendor')
            ? $service->forVendor($vendorId)
            : $service;
        $settings = $scoped->getSettings();

        if (isset($_POST['cancel'])) {
            $this->redirect('admin');

            return;
        }

        if (isset($_POST['save'])) {
            $vendorBean = null;
            if ($vendorId > 0) {
                $vendorBean = \R::load('vendor', $vendorId);
                if (!(isset($vendorBean->id) && (int) $vendorBean->id > 0)) {
                    $vendorBean = null;
                    $vendorId = 0;
                }
            }

            foreach ($settings as $s) {
                if (!isset($_POST[$s])) {
                    continue;
                }

                $sql = 'name = ?';
                $queryParams = [$s];
                if ($vendorId > 0) {
                    $sql .= ' AND vendor_id = ?';
                    $queryParams[] = $vendorId;
                } else {
                    $sql .= ' AND vendor_id IS NULL';
                }

                $setting = \R::findOne('setting', $sql, $queryParams);
                if ($setting) {
                    $setting->value = $_POST[$s];
                } else {
                    $setting = \R::dispense('setting');
                    $setting->name = $s;
                    $setting->value = $_POST[$s];
                }
                if ($vendorBean !== null && isset($vendorBean->id) && (int) $vendorBean->id > 0) {
                    $setting->vendor = $vendorBean;
                } else {
                    $setting->vendor_id = null;
                }
                \R::store($setting);
            }

            $this->clearSiteInfoCache();
            $qs = $vendorId > 0 ? '?vendor_id='.$vendorId : '';
            $this->redirect('admin/settings'.$qs);

            return;
        }

        $this->assign('settings', $scoped->loadSettings());
        $this->assign('settings_available', $settings);
        $this->assign('vendor_id', $vendorId);
        $this->assign('vendors', $this->vendorOptionsForUnscoped());
        $this->assign('is_unscoped_admin', $this->isUnscopedAdmin());
        $this->setTemplate('elib:admin/siteinfo/settings.tpl');
    }

    private function resolveEditVendorId(): int
    {
        $stashVendor = $this->stash->get('vendor');
        if (is_array($stashVendor) && isset($stashVendor['id']) && (int) $stashVendor['id'] > 0) {
            return (int) $stashVendor['id'];
        }

        if (!$this->isUnscopedAdmin()) {
            return 0;
        }

        if (isset($_POST['vendor_id']) && is_numeric($_POST['vendor_id'])) {
            return max(0, (int) $_POST['vendor_id']);
        }
        if (isset($_GET['vendor_id']) && is_numeric($_GET['vendor_id'])) {
            return max(0, (int) $_GET['vendor_id']);
        }

        return 0;
    }

    private function clearSiteInfoCache(): void
    {
        try {
            $cache = $this->stash->get('cache');
            if (!is_object($cache) || !method_exists($cache, 'clear')) {
                return;
            }
            $cache->clear();
        } catch (\Throwable) {
            //
        }
    }

    private function isUnscopedAdmin(): bool
    {
        $class = $this->vendorContextClass();
        if ($class === null || !method_exists($class, 'isUnscopedAdmin')) {
            return false;
        }

        try {
            return (bool) $class::isUnscopedAdmin();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function vendorOptionsForUnscoped(): array
    {
        if (!$this->isUnscopedAdmin()) {
            return [];
        }
        try {
            $c = DI::getContainer();
            if (!$c->has('VendorModel')) {
                return [];
            }
            $modelClass = $c->get('VendorModel');
            if (!is_string($modelClass) || !class_exists($modelClass)) {
                return [];
            }
            $v = Model::load($modelClass);

            return $v->getAllCustom(' ORDER BY COALESCE(display_name, name), name');
        } catch (\Throwable) {
            return [];
        }
    }

    private function vendorContextClass(): ?string
    {
        try {
            $c = DI::getContainer();
            if ($c->has('VendorContextClass')) {
                $class = $c->get('VendorContextClass');
                if (is_string($class) && class_exists($class)) {
                    return $class;
                }
            }
        } catch (\Throwable) {
            //
        }

        $default = 'Empathy\\ELib\\Vendor\\VendorContext';

        return class_exists($default) ? $default : null;
    }
}
