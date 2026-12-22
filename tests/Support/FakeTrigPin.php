<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support;

use Closure;
use GeneralPurposeIO\Digital\DigitalOutputTransport;

/** The trig pin, which tells the sensor each level it is given. */
final class FakeTrigPin extends DigitalOutputTransport
{
    public bool $state = false;

    /** @var (Closure(bool): void)|null */
    public ?Closure $wired = null;

    public function read(): bool
    {
        return $this->state;
    }

    public function write(bool $state): bool
    {
        $this->state = $state;
        $this->wired?->__invoke($state);

        return $state;
    }

    protected function release(): void {}
}
