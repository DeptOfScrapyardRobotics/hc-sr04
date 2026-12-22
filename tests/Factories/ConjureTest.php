<?php

use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Exception;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Providers\HCSR04ServiceProvider;
use GeneralPurposeIO\Contracts\Digital\LineBias;

/** The provider's config with the app's gpio entry over it, and the provider booted onto the bench's catalog. */
function conjureBench(array $gpio = []): array
{
    $bench = fakeBench(['circuits' => ['hc-sr04' => ['configs' => ['gpio' => ['driver' => 'fake', 'device' => 'gpiochip0', 'trig' => 22, 'echo' => 24, ...$gpio]]]]]);
    $provider = new HCSR04ServiceProvider($bench['app']);
    $provider->register();
    $provider->boot();

    return $bench;
}

it('conjures a booted sensor from config, connecting its device once and echo with a pull-down', function (): void {
    $bench = conjureBench(['temperature_c' => 5.5, 'max_range_mm' => 2_000, 'cycle_ms' => 80]);

    $sonar = $bench['app']->make('circuit')->conjure('hc-sr04');

    expect($sonar)->toBeInstanceOf(HCSR04::class)
        ->and($sonar->hasBooted())->toBeTrue()
        ->and($bench['digital']->opened)->toBe(['gpiochip0'])
        ->and($bench['digital']->outputs)->toHaveKey('gpiochip0:22')
        ->and($bench['digital']->biases)->toBe(['gpiochip0:24' => LineBias::PULL_DOWN])
        ->and([$sonar->settings()->temperature_c, $sonar->settings()->max_range_mm, $sonar->settings()->cycle_ms])->toBe([5.5, 2_000, 80]);
});

it('shares a pin device the app already connected, and leaves the sensor unbooted when the config says so', function (): void {
    $bench = conjureBench(['boot_now' => false]);
    $bench['app']->make('gpio.digital')->driver('fake')->connectTo('gpiochip0')->register();

    $sonar = $bench['app']->make('circuit')->conjure('hc-sr04');

    expect($bench['digital']->opened)->toBe(['gpiochip0'])
        ->and($sonar->hasBooted())->toBeFalse();
});

it('refuses one pin for both, and settings it cannot take, before it touches a pin', function (array $gpio): void {
    $bench = conjureBench($gpio);

    expect(fn () => $bench['app']->make('circuit')->conjure('hc-sr04'))->toThrow(HCSR04Exception::class)
        ->and($bench['digital']->opened)->toBe([]);
})->with([
    'one pin' => [['echo' => 22]],
    'a short cycle' => [['cycle_ms' => 30]],
]);
