<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Outcome;

/** One measurement. $millimetres is null unless something echoed, and $outcome says why. */
final readonly class HCSR04Reading
{
    /** @param  float|null  $echo_us  how long the echo pin was high, null when it did not rise and fall */
    public function __construct(
        public HCSR04Outcome $outcome,
        public ?float $millimetres = null,
        public ?float $echo_us = null,
    ) {}

    /** The distance an echo pulse stands for: sound goes there and back in it. */
    public static function fromPulse(float $echo_us, HCSR04Settings $settings): self
    {
        $millimetres = $echo_us * $settings->speedOfSound() / 2;

        return $millimetres > $settings->max_range_mm
            ? new self(HCSR04Outcome::OUT_OF_REACH, null, $echo_us)
            : new self(HCSR04Outcome::ECHO, $millimetres, $echo_us);
    }

    public function centimetres(): ?float
    {
        return is_null($this->millimetres) ? null : $this->millimetres / 10;
    }

    public function inches(): ?float
    {
        return is_null($this->millimetres) ? null : $this->millimetres / 25.4;
    }

    /** @return array{outcome: string, millimetres: float|null, echo_us: float|null} */
    public function toArray(): array
    {
        return ['outcome' => $this->outcome->value, 'millimetres' => $this->millimetres, 'echo_us' => $this->echo_us];
    }

    /** @param  array{outcome: string, millimetres: float|null, echo_us: float|null}  $data */
    public static function fromArray(array $data): self
    {
        return new self(HCSR04Outcome::from($data['outcome']), $data['millimetres'], $data['echo_us']);
    }
}
