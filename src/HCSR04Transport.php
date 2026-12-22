<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Timing;
use GeneralPurposeIO\Contracts\Digital\DigitalEdgeEvent;
use GeneralPurposeIO\Contracts\Digital\DigitalInTransport;
use GeneralPurposeIO\Contracts\Digital\DigitalOutTransport;
use GeneralPurposeIO\Contracts\Digital\WakesOnEdges;
use Voyager\Contracts\IOPools\Wake;

/** The sensor's two pins: trig, which starts a measurement, and echo, which is high for as long as sound travelled. */
class HCSR04Transport
{
    public function __construct(
        protected readonly DigitalOutTransport $trig,
        protected readonly DigitalInTransport $echo,
    ) {}

    /** The trigger pulse. */
    public function trigger(): void
    {
        $this->trig->high();
        usleep(HCSR04Timing::TRIGGER->microseconds());
        $this->trig->low();
    }

    /** Rests trig low, where a measurement starts from. */
    public function rest(): void
    {
        $this->trig->low();
    }

    public function echoHigh(): bool
    {
        return $this->echo->read();
    }

    /** @return list<DigitalEdgeEvent> every echo edge not read yet, oldest first */
    public function edges(): array
    {
        return $this->echo->pollEdges(true, true);
    }

    /** @return list<Wake> what turns ready on an echo edge; none when the pin is only sampled */
    public function wakes(): array
    {
        return $this->echo instanceof WakesOnEdges ? $this->echo->wakes() : [];
    }

    /** @throws HCSR04Exception when the echo pin's driver does not time its edges */
    public function ensureTimed(): void
    {
        if ($this->wakes() === []) {
            throw HCSR04Exception::echoIsSampled();
        }
    }

    public function close(): void
    {
        $this->trig->close();
        $this->echo->close();
    }
}
