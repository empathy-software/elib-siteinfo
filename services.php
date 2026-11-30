<?php

use Empathy\ELib\Blog\Util;
use Empathy\ELib\Settings\SiteInfo;
use Empathy\ELib\VCache;


return [
    'SiteInfo' => function (\DI\Container $c) {
        return new SiteInfo();
    },
    'SiteInfoSettings' =>  array('title', 'keywords', 'description'),

    'CacheEnabled' => true,
    'Cache' => function (\DI\Container $c) {
        // Prefer CACHE_HOST (platform sets cache{{ stack_id }}). On shared
        // nginx-proxy, bare service name "cache" collides across stacks.
        // Fallback: compose hostname app / app-{id} → cache / cache-{id}.
        $cacheHost = getenv('CACHE_HOST') ?: '';
        if ($cacheHost === '') {
            $hostname = gethostname() ?: '';
            if (preg_match('/^app(-.+)?$/', $hostname, $m)) {
                $cacheHost = 'cache' . ($m[1] ?? '');
            } else {
                $cacheHost = 'cache';
            }
        }
        return new VCache($cacheHost, 11211, null, $c->get('CacheEnabled'));
    }
];
