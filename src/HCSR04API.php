<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use GPIO\Contracts\Digital\Enums\EdgeEvent;

trait HCSR04API
{
    protected function fire(): void
    {
        $this->trig->high();
        usleep(10);
        $this->trig->low();
    }

    /**
     * @throws HCSR04Exception
     */
    protected function wait(): void
    {
        $this->start_time = $this->waitForEdge(EdgeEvent::RISING);
        $this->end_time = $this->waitForEdge(EdgeEvent::FALLING);
    }

    /**
     * The echo pin already knows how to wait for its own edge events - a
     * timeout(-1) pin blocks indefinitely inside listen(), any other
     * timeout polls internally up to that many ms and returns null once it
     * gives up. So the sensor doesn't need its own poll/block mode or
     * deadline tracking; it just keeps asking for the next edge until it
     * sees the one it wants, or until listen() reports a timeout.
     *
     * @throws HCSR04Exception
     */
    private function waitForEdge(EdgeEvent $wanted): int|float
    {
        while (true) {
            $edge = $this->echo->listen();

            if (is_null($edge)) {
                throw HCSR04Exception::echoTimedOut();
            }

            if ($edge->event === $wanted) {
                return $edge->timestamp;
            }
        }
    }
}
