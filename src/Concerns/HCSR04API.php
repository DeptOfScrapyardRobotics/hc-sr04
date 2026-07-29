<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Concerns;

use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Exception;
use Fabricate\Contracts\NutsAndBolts\BootScaffolding;
use GeneralPurposeIO\Contracts\Digital\SignalEdge;

trait HCSR04API
{
    use BootScaffolding;

    protected int|float $start_time = 0;

    protected int|float $end_time = 0;

    protected function _boot(): void
    {
        $this->trig->low();
        $this->drainEchoFifo();
    }

    protected function fire(): void
    {
        $this->drainEchoFifo();
        $this->trig->high();
        usleep(10);
        $this->trig->low();
    }

    /**
     * @throws HCSR04Exception
     */
    protected function wait(): void
    {
        $this->start_time = $this->waitForEdge(SignalEdge::RISING);
        $this->end_time = $this->waitForEdge(SignalEdge::FALLING);
    }

    /**
     * Drop stale edge events so rising/falling stay paired across measurements.
     */
    protected function drainEchoFifo(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $edge = $this->echo->listen(
                rising_events: true,
                falling_events: true,
                timeout_ms: 0,
            );

            if (is_null($edge)) {
                return;
            }
        }
    }

    /**
     * @throws HCSR04Exception
     */
    private function waitForEdge(SignalEdge $wanted): int|float
    {
        while (true) {
            $edge = $this->echo->listen(
                rising_events: true,
                falling_events: true,
                timeout_ms: $this->echo_timeout_ms,
            );

            if (is_null($edge)) {
                throw HCSR04Exception::echoTimedOut();
            }

            if ($edge->edge === $wanted) {
                return $edge->timestamp;
            }
        }
    }
}
