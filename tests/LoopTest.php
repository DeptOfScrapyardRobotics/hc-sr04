<?php

use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Outcome;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04DistanceEvent;

it('mails each distance, triggered at once and again by its timer', function (): void {
    $mail = [];
    $loop = testLoop($mail);
    [$sonar, $fake] = sensor(60);
    $sonar->attach($loop, 'bin', 0.06);

    $loop->run();
    $loop->run();

    expect($mail)->toHaveCount(2)
        ->and($mail[0])->toBeInstanceOf(HCSR04DistanceEvent::class)
        ->and($mail[0]->name())->toBe('bin.distance')
        ->and($mail[0]->reading->millimetres)->toEqualWithDelta(500.3, 0.1)
        ->and($fake->triggers)->toBe(2);
});

it('is woken by the echo', function (): void {
    $mail = [];
    $loop = testLoop($mail);
    [$sonar, $fake] = sensor();
    $fake->echo_us = null;
    $sonar->attach($loop);
    $loop->at(0.02, fn () => $fake->hear(1_000));

    $loop->run();

    expect($mail[0]->reading->echo_us)->toBe(1_000.0)
        ->and($fake->triggers)->toBe(1);
});

it('mails a sensor that does not answer, and one that hears nothing, without throwing', function (bool $answers, HCSR04Outcome $outcome): void {
    $mail = [];
    $loop = testLoop($mail);
    [$sonar, $fake] = sensor(60);
    [$fake->answers, $fake->echo_us] = [$answers, null];
    $sonar->attach($loop, interval_s: 0.06);

    $loop->run();

    expect($mail[0]->reading->outcome)->toBe($outcome)
        ->and($mail[0]->reading->millimetres)->toBeNull();
})->with([
    'silent' => [false, HCSR04Outcome::SILENT],
    'nothing in reach' => [true, HCSR04Outcome::OUT_OF_REACH],
]);

it('mails an echo pin stuck high', function (): void {
    $mail = [];
    $loop = testLoop($mail);
    [$sonar, $fake] = sensor();
    $fake->echo->drive(true, hrtime(true));
    $sonar->attach($loop);

    $loop->run();

    expect($mail[0]->reading->outcome)->toBe(HCSR04Outcome::STUCK_HIGH)
        ->and($fake->triggers)->toBe(0);
});

it('leaves the loop on detach', function (): void {
    $mail = [];
    $loop = testLoop($mail);
    [$sonar, $fake] = sensor(60);
    $sonar->attach($loop, interval_s: 0.06);
    $loop->run();
    $sonar->close();
    $loop->at(0.15, fn () => $loop->stop());

    $loop->run();

    expect($mail)->toHaveCount(1)
        ->and($fake->triggers)->toBe(1)
        ->and($loop->registry->wakeables())->not->toHaveKey('hc-sr04');
});

it('carries an event across as data', function (): void {
    [$sonar] = sensor();
    $event = new HCSR04DistanceEvent('bin', $sonar->measure(), hrtime(true));

    expect(HCSR04DistanceEvent::fromData($event->toData()))->toEqual($event)
        ->and($event->uuid())->toStartWith('bin.distance.');
});
