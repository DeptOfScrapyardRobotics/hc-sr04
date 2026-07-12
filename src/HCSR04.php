<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use BareMetal\Sensors\Sensor;
use BareMetal\Contracts\Sensors\Distance\DistanceUnit;
use BareMetal\Contracts\Sensors\Distance\DistanceMeasurable;
use GPIO\Contracts\Digital\DigitalInputPin as DigitalInputInterface;
use GPIO\Contracts\Digital\DigitalOutputPin as DigitalOutputInterface;

class HCSR04 extends Sensor implements DistanceMeasurable
{
    use HCSR04API;

    private int|float $start_time = 0;
    private int|float $end_time = 0;

    public function __construct(
        protected DigitalInputInterface $echo,
        protected DigitalOutputInterface $trig
    ) {}

    /**
     * @throws HCSR04Exception
     */
    public function distance(DistanceUnit $unit = DistanceUnit::MM): float
    {
        $this->fire();
        $this->wait();

        $microseconds = ($this->end_time - $this->start_time) / 1_000; // ns -> us

        // Sound travels to the target and back, so halve the round-trip distance.
        $mm = ($microseconds * (float) HCSR04Physics::SPEED_OF_SOUND_MM_PER_US->value) / 2;
        usleep(60000);
        return match ($unit) {
            DistanceUnit::CM => $mm / 10.0,
            DistanceUnit::M => $mm / 1000.0,
            DistanceUnit::IN => $mm / 25.4,
            DistanceUnit::FT => $mm / 304.8,
            DistanceUnit::YD => $mm / 914.4,
            DistanceUnit::uM => $mm * 1_000.0,
            DistanceUnit::nM => $mm * 1_000_000.0,
            default => $mm,
        };
    }
}
