<?php

/*
| conjure('hc-sr04') builds the sensor from default_config, or the config named.
| Each key is a parameter of HCSR04::gpio(). trig and echo are pins of the device;
| echo is a 5 V signal and needs a divider or level shifter into a 3.3 V pin.
| temperature_c is the air's, which sets the speed of sound; max_range_mm is 20 to
| 4000; cycle_ms, 60 to 1000, is the least time between two measurements.
*/
return [
    'default_config' => 'gpio',
    'configs' => [
        'gpio' => [
            'driver' => 'none',
            'device' => '',
            'trig' => 0,
            'echo' => 1,
            'temperature_c' => 20,
            'max_range_mm' => 4_000,
            'cycle_ms' => 60,
        ],
    ],
];
