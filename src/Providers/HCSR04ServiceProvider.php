<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Providers;

use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04;
use Voyager\NutsAndBolts\ServiceProvider;

/**
 * The wiring config lives under the circuits tree: config('circuits.hc-sr04'), published to
 * config/circuits/hc-sr04.php, which the config loader keys the same way.
 */
class HCSR04ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/hc-sr04.php', 'circuits.hc-sr04');
    }

    public function boot(): void
    {
        $this->publishes([
            dirname(__DIR__, 2).'/config/hc-sr04.php' => $this->app->configPath('circuits/hc-sr04.php'),
        ], 'hc-sr04-config');

        // With the GPIO catalog installed, the sensor is conjurable by slug: app('circuit')->conjure('hc-sr04').
        if ($this->app->isBound('circuit')) {
            $this->app->make('circuit')->addCircuit('hc-sr04', HCSR04::class);
        }
    }
}
