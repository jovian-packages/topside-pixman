<?php

namespace Jovian\Graphics\Pixman\Providers;

use Surface\Muxing\PixelMuxerManager;
use Voyager\NutsAndBolts\ServiceProvider;
use Jovian\Graphics\Pixman\Muxing\PixmanConverter;

class PixmanServiceProvider extends ServiceProvider
{
    /**
     * Adds this library's driver to topside's manager, for config.muxing.drivers to name.
     */
    public function register(): void
    {
        $this->callAfterResolving(
            PixelMuxerManager::class,
            fn(PixelMuxerManager $muxers) => $muxers->extend('pixman', fn() => new PixmanConverter()),
        );
    }
}
