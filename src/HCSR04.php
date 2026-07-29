<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use DeptOfScrapyardRobotics\Sensors\HCSR04\Concerns\HCSR04API;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Physics;
use Exception;
use Fabricate\Contracts\Circuits\Attributes\IntegratedCircuit;
use Fabricate\Contracts\Circuits\IntegratedCircuit as CircuitContract;
use Fabricate\Contracts\NutsAndBolts\BootSequence;
use Fabricate\Contracts\Sensors\Enums\DistanceUnit;
use Fabricate\Contracts\Sensors\Interfaces\Rangefinder;
use GeneralPurposeIO\Digital\Bus\PosixDigitalIOBus;
use GeneralPurposeIO\Digital\DigitalIO;
use GeneralPurposeIO\Digital\DigitalInputPin;
use GeneralPurposeIO\Digital\DigitalOutputPin;

#[IntegratedCircuit('GPIO')]
class HCSR04 implements CircuitContract, BootSequence, Rangefinder
{
    use HCSR04API;

    /**
     * @throws Exception
     */
    public function __construct(
        protected DigitalInputPin $echo,
        protected DigitalOutputPin $trig,
        protected int $echo_timeout_ms,
        protected int $settle_us,
        bool $boot_now = false,
    ) {
        if ($boot_now) {
            $this->boot();
        }
    }

    /**
     * @throws HCSR04Exception
     */
    public function distance(DistanceUnit $unit): float
    {
        $this->fire();
        $this->wait();

        $microseconds = ($this->end_time - $this->start_time) / 1_000; // ns -> us

        // Sound travels to the target and back, so halve the round-trip distance.
        $mm = ($microseconds * (float) HCSR04Physics::SPEED_OF_SOUND_MM_PER_US->value) / 2;
        usleep($this->settle_us);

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

    public function close(): void
    {
        // Echo/trig usually share one digital bus/driver — close once.
        $this->trig->close();
    }

    /**
     * @throws Exception
     */
    public static function gpio(
        string|int $digital_device,
        int $trig_pin,
        int $echo_pin,
        ?string $digital_adapter = null,
        int $echo_timeout_ms = 1000,
        int $settle_us = 60_000,
        bool $boot_now = true,
    ): static {
        $bus = DigitalIO::adapter($digital_adapter)
            ->device($digital_device)
            ->bus();

        $trig = $bus->output($trig_pin);
        $echo = $bus instanceof PosixDigitalIOBus
            ? $bus->input(
                pin: $echo_pin,
                rising_events: true,
                falling_events: true,
            )
            : $bus->input($echo_pin);

        return static::fromDigitalPins($echo, $trig, $echo_timeout_ms, $settle_us, $boot_now);
    }

    /**
     * @throws Exception
     */
    public static function fromDigitalPins(
        DigitalInputPin $echo,
        DigitalOutputPin $trig,
        int $echo_timeout_ms = 1000,
        int $settle_us = 60_000,
        bool $boot_now = true,
    ): static {
        return new static($echo, $trig, $echo_timeout_ms, $settle_us, $boot_now);
    }
}
