<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use Fabricate\Contracts\Circuits\CircuitException;

class HCSR04Exception extends CircuitException
{
    public static function echoTimedOut(): static
    {
        return new static("Timed out waiting for the echo pin's response");
    }
}
