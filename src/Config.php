<?php

namespace GeneroWP\ImageResizer;

use Exception;
use GeneroWP\ImageResizer\Contracts\Resizer;
use GeneroWP\ImageResizer\Resizers\Cloudflare;

use function Env\env;

class Config
{
    public const FILTER_DEFAULT_SETTINGS = 'wp-image-resizer/config/default';
    public const FILTER_BREAKPOINTS = 'wp-image-resizer/config/breakpoints';
    public const FILTER_RESIZER = 'wp-image-resizer/config/resizer';

    public static function zone(): string
    {
        $zone = env('IMAGERESIZER_ZONE');
        if (! is_string($zone)) {
            throw new Exception('IMAGERESIZER_ZONE environment variable missing');
        }

        return $zone;
    }

    public static function hasZone(): bool
    {
        return is_string(env('IMAGERESIZER_ZONE'));
    }

    public static function enabled(): bool
    {
        if (is_admin() || env('IMAGERESIZER_DISABLED')) {
            return false;
        }

        // Without a zone there is nowhere to send images, so serve them
        // unresized rather than fatal. Outside local development that is a
        // misconfiguration worth seeing in the logs.
        if (! self::hasZone()) {
            if (! in_array(wp_get_environment_type(), ['local', 'development'], true)) {
                trigger_error('IMAGERESIZER_ZONE environment variable missing, images are served unresized', E_USER_WARNING);
            }

            return false;
        }

        return true;
    }

    /**
     * @return int[]
     */
    public static function breakpoints(): array
    {
        return apply_filters(self::FILTER_BREAKPOINTS, [
            ...range(50, 200, 50),
            ...range(200, 1000, 100),
            ...range(1000, 2000, 200),
        ]);
    }

    /**
     * @return array<string,int|string>
     */
    public static function defaultSettings(): array
    {
        return apply_filters(
            self::FILTER_DEFAULT_SETTINGS,
            self::resizer()->defaultSettings()
        );
    }

    public static function resizer(): Resizer
    {
        static $resizer = null;
        if (! $resizer) {
            $resizer = apply_filters(self::FILTER_RESIZER, new Cloudflare());
        }

        return $resizer;
    }
}
