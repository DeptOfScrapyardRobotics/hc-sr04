<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Timing;

/** How the sensor is used, checked here. */
final readonly class HCSR04Settings
{
    /**
     * @param  float  $temperature_c  of the air, -40 to 85: sound is 0.18 percent faster for each degree
     * @param  int  $max_range_mm  an echo from farther is out of reach, 20 to 4000
     * @param  int  $cycle_ms  the least time from one trigger to the next, and how long an echo is waited for; 60, the
     *                         least the maker advises, to 1000
     *
     * @throws HCSR04Exception when the sensor cannot do it
     */
    public function __construct(
        public float $temperature_c = 20,
        public int $max_range_mm = 4_000,
        public int $cycle_ms = 60,
    ) {
        $shortest = intdiv(HCSR04Timing::SHORTEST_CYCLE->microseconds(), 1_000);

        match (true) {
            ! ($temperature_c >= -40 && $temperature_c <= 85) => throw HCSR04Exception::unsupported('temperature_c', $temperature_c, '-40 to 85'),
            $max_range_mm < 20 || $max_range_mm > 4_000 => throw HCSR04Exception::unsupported('max_range_mm', $max_range_mm, '20 to 4000'),
            $cycle_ms < $shortest || $cycle_ms > 1_000 => throw HCSR04Exception::unsupported('cycle_ms', $cycle_ms, "{$shortest} to 1000"),
            default => null,
        };
    }

    /** The speed of sound in dry air at this temperature, in millimetres per microsecond. */
    public function speedOfSound(): float
    {
        return 0.3313 * sqrt(1 + $this->temperature_c / 273.15);
    }
}
