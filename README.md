# HC-SR04
### Drive HC-SR04 ultrasonic distance sensors over GPIO with PHP

## Installation

```bash

composer require dept-of-scrpyard-robotics/hc-sr04

```

## Usage Example

```php

use GPIO\Common\GPIO;
use GPIO\Digital\DigitalPinBus;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04;

$output = GPIO::digitalOut('posix')->pin(24)->name('trig')->defaultState(false);
$input = GPIO::digitalIn('posix')->pin(22)->name('echo')->withEvents(true,true)->timeout(-1);
    
/** @var DigitalPinBus $bus */
$bus = $input->createWith(4, [$output]);

$sensor = new HCSR04(echo: $bus->getPin('echo'), trig: $bus->getPin('trig'));

// Returns a measurement in mm;
$mm = $sensor->distance();

```
