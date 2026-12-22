<?php

/*
| Proven against FakeHCSR04, which answers on its echo pin as the sensor on fnk
| did. Nothing here touches a pin.
*/

use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Settings;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Transport;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support\FakeDigitalIOConnectionDriver;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support\FakeHCSR04;
use GeneralPurposeIO\Digital\DigitalOConnectionManager;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use Voyager\Config\Repository;
use Voyager\Contracts\IOPools\Loop as LoopInterface;
use Voyager\Contracts\IOPools\MailHandler;
use Voyager\IOPools\EventLoop;
use Voyager\IOPools\LoopWaiter;
use Voyager\IOPools\PromiseEngines\GuzzlePromiseEngine;
use Voyager\IOPools\ResourceRegistry;
use Voyager\IOPools\Waiter\StreamSelectWaiterBackend;
use Voyager\Vessel\ControlPanel;

/*
| A Venusian app's core defines config() over the container's config repository;
| CircuitRegistry::conjure() calls it. A package suite has no core, so this
| stands in for it the same way.
*/
if (! function_exists('config')) {
    function config(array|string|null $key = null, mixed $default = null): mixed
    {
        $config = ControlPanel::getInstance()->make('config');

        return match (true) {
            is_null($key) => $config,
            is_array($key) => $config->set($key),
            default => $config->get($key, $default),
        };
    }
}

/**
 * The shared container as an app sets it up: config, the circuit catalog, and the digital manager with a 'fake' driver.
 *
 * @return array{digital: FakeDigitalIOConnectionDriver, app: ConfigPathVessel}
 */
function fakeBench(array $config = []): array
{
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository($config));
    $app->registerInstance('circuit', new CircuitRegistry);
    ControlPanel::setInstance($app);

    $bench = ['digital' => new FakeDigitalIOConnectionDriver, 'app' => $app];
    $app->registerInstance('gpio.digital', (new DigitalOConnectionManager($app))->extend('fake', fn () => $bench['digital']));

    return $bench;
}

/**
 * A booted HCSR04 over a FakeHCSR04. Its cycle is a second unless the test gives another, so one is never over by
 * accident.
 *
 * @return array{HCSR04, FakeHCSR04}
 */
function sensor(int $cycle_ms = 1_000, int $max_range_mm = 4_000): array
{
    $fake = new FakeHCSR04;

    return [new HCSR04(new HCSR04Transport($fake->trig, $fake->echo), new HCSR04Settings(20, $max_range_mm, $cycle_ms), boot_now: true), $fake];
}

/**
 * A loop on the select backend, the way IOPools builds one, whose mail lands in $mail. The first delivery stops it:
 * a test waits on its mail, not on a moment. Five seconds with no mail stop it too, and the test then fails on the
 * mail it expected.
 *
 * @param  list<object>  $mail
 */
function testLoop(array &$mail): EventLoop
{
    $registry = new ResourceRegistry;
    $handler = new class($mail) implements MailHandler
    {
        public function __construct(private array &$mail) {}

        public function handOff(array $mail, LoopInterface $loop): void
        {
            array_push($this->mail, ...$mail);
            $loop->stop();
        }
    };

    $loop = new EventLoop($registry, new LoopWaiter($registry, new StreamSelectWaiterBackend, 1_000_000), new GuzzlePromiseEngine, $handler);
    $loop->at(5.0, fn () => $loop->stop());

    return $loop;
}

pest()->afterEach(function (): void {
    ControlPanel::setInstance(null);
})->in(__DIR__);
