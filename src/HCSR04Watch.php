<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Outcome;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Timing;
use Voyager\Contracts\IOPools\Loop as LoopInterface;
use Voyager\Contracts\IOPools\LoopResources\Timer;
use Voyager\Contracts\IOPools\LoopResources\Wakeable;
use Voyager\Contracts\IOPools\Pumpable;

/**
 * A sensor on a loop. A timer triggers it, the echo's edges wake the loop, and each finished measurement is mailed. A
 * measurement no echo ended is finished by the next tick of the timer. While the echo pin is still high the timer tries
 * again shortly, and after a second of that mails STUCK_HIGH, once a second.
 */
final class HCSR04Watch implements Pumpable, Wakeable
{
    /** @var list<HCSR04DistanceEvent> */
    private array $mail = [];

    private ?Timer $timer = null;

    /** Since when the echo pin has kept the sensor from being triggered. */
    private int|float|null $held_since_ns = null;

    public function __construct(
        private readonly HCSR04 $sensor,
        public readonly string $name,
        private readonly LoopInterface $loop,
        private readonly float $interval_s = 0.1,
    ) {}

    /** Triggers the sensor at once, and from then on by the timer. */
    public function start(): static
    {
        $this->tick();
        $this->loop->resource($this->name, $this);

        return $this;
    }

    public function stop(): void
    {
        $this->timer?->cancel();
        $this->timer = null;
        $this->loop->forget($this->name);
    }

    public function wakes(): array
    {
        return $this->sensor->transport()->wakes();
    }

    public function woke(array $fired): void
    {
        $this->collect();

        // edges after a measurement ended, such as a late fall, are nobody's: left unread they would wake the loop again
        $this->sensor->measuring() || $this->sensor->transport()->edges();
    }

    public function pump(): array
    {
        [$mail, $this->mail] = [$this->mail, []];

        return $mail;
    }

    private function tick(): void
    {
        $this->collect();

        if ($this->sensor->trigger()) {
            $this->held_since_ns = null;
            $next_s = max($this->interval_s, $this->sensor->settings()->cycle_ms / 1_000);
        } elseif (($resting = $this->sensor->restingFor()) > 0) {
            $next_s = $resting / 1_000_000;
        } else {
            $this->held();
            $next_s = HCSR04Timing::RETRY->microseconds() / 1_000_000;
        }

        $this->timer = $this->loop->at($next_s, $this->tick(...));
    }

    private function held(): void
    {
        $now = hrtime(true);
        $this->held_since_ns ??= $now;

        if ($now - $this->held_since_ns >= HCSR04Timing::STUCK->microseconds() * 1_000) {
            $this->held_since_ns = $now;
            $this->post(new HCSR04Reading(HCSR04Outcome::STUCK_HIGH));
        }
    }

    private function collect(): void
    {
        if (! is_null($reading = $this->sensor->collect())) {
            $this->post($reading);
        }
    }

    private function post(HCSR04Reading $reading): void
    {
        $this->mail[] = new HCSR04DistanceEvent($this->name, $reading, hrtime(true));
    }
}
