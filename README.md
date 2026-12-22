# hc-sr04

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/hc-sr04.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/hc-sr04)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/hc-sr04.svg)](LICENSE)

Measure distance with the HC-SR04 ultrasonic sensor from PHP over two GPIO pins, using the ScrapyardIO GPIO framework.

Describe the wiring in a config file, ask the circuit catalog for the sensor, and call `measure()`. Or put it on your event loop and get each distance as mail.

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components `gpio/digital` and `gpio/integrated-circuits`
- `microscrap/scrapyard-linux` (driver `native`) on a Raspberry Pi or other Linux board

The echo pin has to be one whose driver times its edges, as the Linux kernel does. A pin on an FTDI board such as the FT232H is only sampled, too rarely to time an echo, and the sensor refuses to boot on one.

## Wiring

The sensor runs on 5 V, and its echo pin is a 5 V signal. Put a voltage divider or a level shifter between it and a 3.3 V input such as a Raspberry Pi's. A 3.3 V output drives trig as it is.

## Installation

```bash
composer require dept-of-scrapyard-robotics/hc-sr04
php computer vendor:publish --tag=hc-sr04-config
```

The service provider is discovered automatically. It merges a wiring config under `circuits.hc-sr04` and registers the sensor with the circuit catalog. Publishing writes `config/circuits/hc-sr04.php`, with `driver => 'none'` until you fill in your bench.

## Quick start

Trig on GPIO 22 and echo on GPIO 24 of a Raspberry Pi 5:

```php
// config/circuits/hc-sr04.php
return [
    'default_config' => 'gpio',
    'configs' => [
        'gpio' => [
            'driver' => 'native',
            'device' => 0,
            'trig' => 22,
            'echo' => 24,
        ],
    ],
];
```

```php
$sonar = app('circuit')->conjure('hc-sr04');

$reading = $sonar->measure();
$reading->millimetres;     // 500.2
$reading->centimetres();   // 50.02
$reading->inches();        // 19.69
```

## Measuring

`measure()` sends a trigger and waits for the echo, a few milliseconds for something near. The sensor rests between two measurements, 60 ms from one trigger to the next, and `measure()` waits that out too when you call it again sooner.

The distance is `null` when nothing echoed, and `$reading->outcome` says what happened:

| Outcome | |
|---|---|
| `ECHO` | something answered; the only one with a distance |
| `OUT_OF_REACH` | nothing echoed, or only from past `max_range_mm` |
| `SILENT` | the sensor did not answer its trigger |
| `STUCK_HIGH` | the echo pin has sat high for a second |

`measure()` throws for the last two, which mean the wiring or the supply is wrong.

The time comes from the kernel's timestamps on the echo's edges, so a busy process measures the same distance as an idle one.

### On an event loop

```php
$sonar->attach($loop, 'bin', 0.1);
```

The sensor is triggered every 0.1 seconds, the echo wakes the loop, and each measurement is mailed as an `HCSR04DistanceEvent` named `bin.distance`. Nothing waits and nothing is thrown there: all four outcomes arrive as mail.

```php
$event->reading->millimetres;
$event->reading->outcome;
```

`detach()` takes it off the loop again.

### Step by step

`measure()` is made of two halves that never wait, for a loop of your own:

```php
$sonar->trigger();               // true, or false while the sensor rests or its echo is still high
$reading = $sonar->collect();    // null until the measurement is finished
$sonar->restingFor();            // microseconds until it can be triggered again
```

## Settings

Each is a key of the config, and a parameter of `HCSR04Settings`:

| Key | Default | |
|---|---|---|
| `temperature_c` | `20` | the air's, -40 to 85; it sets the speed of sound, 0.18 percent a degree |
| `max_range_mm` | `4000` | an echo from farther is out of reach, 20 to 4000 |
| `cycle_ms` | `60` | the least time from one trigger to the next, 60 to 1000 |

The maker rates the sensor for 20 mm to 4 m, within 15 degrees of straight ahead, against a flat surface of half a square metre or more.

## Errors

Everything throws `HCSR04Exception`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`: a pin the driver does not give, one pin named for both, a sampled echo pin, a setting out of range, measuring before `boot()`, and from `measure()`, a sensor that does not answer.

## Upgrading from 0.6

| 0.6 | 0.12 |
|---|---|
| `distance($unit)` | `measure()->millimetres`, `->centimetres()`, `->inches()` |
| `HCSR04::gpio($device, $trig_pin, $echo_pin, $adapter)` | `app('circuit')->conjure('hc-sr04')`, or `HCSR04::gpio($driver, $device, $trig, $echo)` |
| `HCSR04::fromDigitalPins($echo, $trig)` | `new HCSR04(new HCSR04Transport($trig, $echo), boot_now: true)` |
| `echo_timeout_ms`, `settle_us` | `cycle_ms` |
| a throw when nothing echoes | an `OUT_OF_REACH` reading |
| catalog slug `hcsr04` | `hc-sr04` |

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against a fake sensor on fake pins, so it needs no hardware.

## Security

See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
