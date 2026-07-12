<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use Exception;

class HCSR04Exception extends Exception
{
    public static function gpioConnectionNotSet(): static
    {
        return new static('GPIO Connection not set');
    }

    public static function echoTimedOut(): static
    {
        return new static("Timed out waiting for the echo pin's response");
    }
}
