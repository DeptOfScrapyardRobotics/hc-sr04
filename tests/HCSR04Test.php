<?php

use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Outcome;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Exception;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Reading;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Settings;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Transport;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support\FakeEchoPin;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support\FakeTrigPin;

it('measures the distance its echo stands for', function (): void {
    [$sonar, $fake] = sensor();

    $reading = $sonar->measure();

    expect($reading->outcome)->toBe(HCSR04Outcome::ECHO)
        ->and($reading->echo_us)->toBe(2_915.0)
        ->and($reading->millimetres)->toEqualWithDelta(500.3, 0.1)
        ->and($reading->centimetres())->toEqualWithDelta(50.03, 0.01)
        ->and($reading->inches())->toEqualWithDelta(19.70, 0.01)
        ->and($fake->trig->state)->toBeFalse();
});

it('takes the speed of sound from the temperature', function (): void {
    expect((new HCSR04Settings(0))->speedOfSound())->toEqualWithDelta(0.3313, 0.0001)
        ->and((new HCSR04Settings(20))->speedOfSound())->toEqualWithDelta(0.3432, 0.0001)
        ->and(HCSR04Reading::fromPulse(2_915, new HCSR04Settings(0))->millimetres)->toEqualWithDelta(482.9, 0.1);
});

it('measures in two halves that do not wait', function (): void {
    [$sonar, $fake] = sensor();
    $fake->echo_us = null;

    expect($sonar->collect())->toBeNull()
        ->and($sonar->trigger())->toBeTrue()
        ->and($sonar->measuring())->toBeTrue()
        ->and($sonar->collect())->toBeNull();

    $fake->hear(1_000);

    expect($sonar->collect()->echo_us)->toBe(1_000.0)
        ->and($sonar->measuring())->toBeFalse()
        ->and($sonar->collect())->toBeNull();
});

it('refuses to be triggered while it rests, and while its echo is still high', function (): void {
    [$sonar, $fake] = sensor();

    expect($sonar->restingFor())->toBe(0)
        ->and($sonar->trigger())->toBeTrue()
        ->and($sonar->trigger())->toBeFalse()
        ->and($sonar->restingFor())->toBeGreaterThan(0);

    [$held, $fake] = sensor();
    $fake->echo->drive(true, hrtime(true));

    expect($held->restingFor())->toBe(0)
        ->and($held->trigger())->toBeFalse()
        ->and($fake->triggers)->toBe(0);
});

it('does not take an old echo for a new one', function (): void {
    [$sonar, $fake] = sensor();
    $fake->echo->drive(true, hrtime(true));
    $fake->echo->drive(false, hrtime(true));

    expect($sonar->measure()->echo_us)->toBe(2_915.0);
});

it('says when nothing echoed in reach', function (?int $echo_us): void {
    [$sonar, $fake] = sensor(60, 1_000);
    $fake->echo_us = $echo_us;

    $reading = $sonar->measure();

    expect($reading->outcome)->toBe(HCSR04Outcome::OUT_OF_REACH)
        ->and($reading->millimetres)->toBeNull()
        ->and($reading->centimetres())->toBeNull()
        ->and($reading->inches())->toBeNull();
})->with(['an echo from past max_range_mm' => 6_000, 'an echo that never fell' => null]);

it('throws from measure() for a sensor that does not answer', function (): void {
    [$sonar, $fake] = sensor(60);
    $fake->answers = false;

    expect(fn () => $sonar->measure())->toThrow(HCSR04Exception::class, 'did not answer its trigger');
});

it('refuses an echo pin that is only sampled, and measuring before boot', function (): void {
    $sampled = new HCSR04Transport(new FakeTrigPin(0), new FakeEchoPin(1, wakes_the_loop: false));
    $timed = new HCSR04Transport(new FakeTrigPin(0), new FakeEchoPin(1));

    expect(fn () => new HCSR04($sampled, boot_now: true))->toThrow(HCSR04Exception::class, 'sampled by its driver')
        ->and(fn () => (new HCSR04($timed))->measure())->toThrow(HCSR04Exception::class, 'not been booted');
});

it('refuses settings the sensor cannot take', function (array $settings): void {
    expect(fn () => new HCSR04Settings(...$settings))->toThrow(HCSR04Exception::class);
})->with([
    'too cold' => [['temperature_c' => -41]],
    'no temperature' => [['temperature_c' => NAN]],
    'too far' => [['max_range_mm' => 4_001]],
    'too often' => [['cycle_ms' => 59]],
]);

it('releases both pins on close', function (): void {
    [$sonar, $fake] = sensor();

    $sonar->close();

    expect($fake->trig->closed())->toBeTrue()
        ->and($fake->echo->closed())->toBeTrue();
});
