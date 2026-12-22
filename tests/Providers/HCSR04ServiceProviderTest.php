<?php

use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Providers\HCSR04ServiceProvider;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('registers the wiring config under the circuits tree, keeping what the app set', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository(['circuits' => ['hc-sr04' => ['default_config' => 'bench']]]));

    (new HCSR04ServiceProvider($app))->register();

    expect($app->make('config')->get('circuits.hc-sr04.default_config'))->toBe('bench')
        ->and($app->make('config')->get('circuits.hc-sr04.configs.gpio'))->toBe([
            'driver' => 'none', 'device' => '', 'trig' => 0, 'echo' => 1, 'temperature_c' => 20, 'max_range_mm' => 4_000, 'cycle_ms' => 60,
        ]);
});

it('publishes the config into config/circuits under the hc-sr04-config tag', function (): void {
    $app = new ConfigPathVessel('/app/config');
    $app->registerInstance('config', new Repository);

    $provider = new HCSR04ServiceProvider($app);
    $provider->register();
    $provider->boot();

    expect(ServiceProvider::pathsToPublish(HCSR04ServiceProvider::class, 'hc-sr04-config'))
        ->toBe([dirname(__DIR__, 2).'/config/hc-sr04.php' => '/app/config/circuits/hc-sr04.php']);
});

it('adds the chip to the circuit catalog when one is bound, and boots without one', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository);
    $app->registerInstance('circuit', $catalog = new CircuitRegistry);
    $bare = new ConfigPathVessel;
    $bare->registerInstance('config', new Repository);

    foreach ([$app, $bare] as $vessel) {
        $provider = new HCSR04ServiceProvider($vessel);
        $provider->register();
        $provider->boot();
    }

    expect($catalog->listCircuits())->toBe(['hc-sr04' => HCSR04::class])
        ->and($bare->isBound('circuit'))->toBeFalse();
});
