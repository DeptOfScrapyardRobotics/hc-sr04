<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;

class HCSR04Exception extends CircuitException
{
    public static function notConnected(string $driver, string|int $device, int $pin): static
    {
        return new static("HC-SR04 could not get pin {$pin} from driver [{$driver}] on device [{$device}].");
    }

    public static function samePin(int $pin): static
    {
        return new static("HC-SR04 needs two pins; trig and echo are both {$pin}.");
    }

    public static function echoIsSampled(): static
    {
        return new static("HC-SR04 echo pin is sampled by its driver, too rarely to time an echo. Use a pin whose driver times its edges, such as a Linux GPIO line.");
    }

    public static function notBooted(): static
    {
        return new static('HC-SR04 has not been booted: call boot() first.');
    }

    public static function silent(): static
    {
        return new static('HC-SR04 did not answer its trigger. Check its 5 V supply, ground, and the trig and echo wiring.');
    }

    public static function stuckHigh(): static
    {
        return new static('HC-SR04 echo pin has sat high for a second. Check the echo wiring.');
    }

    public static function unsupported(string $setting, int|float $value, string $choices): static
    {
        $given = is_nan($value) ? 'NAN' : $value;

        return new static("HC-SR04 cannot take a {$setting} of {$given}: use {$choices}.");
    }
}
