<?php

namespace Kdjfs\LoginLegalLinks;

use Kirby\Cms\App;

/**
 * Tells which generation of Kirby the plugin runs on.
 *
 * Kirby 6 replaced the array definition of a field type by a class and moved
 * the login view into a controller. The plugin keeps one code path for each,
 * and this is the single place that decides between them.
 */
final class KirbyVersion
{
    /**
     * Checks whether Kirby 6 or newer is running.
     *
     * @return bool True for Kirby 6 and newer, false for Kirby 5
     */
    public static function isSixOrNewer(): bool
    {
        return version_compare(App::version() ?? '0', '6.0.0-alpha', '>=');
    }
}
