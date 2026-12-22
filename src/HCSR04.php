<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use DeptOfScrapyardRobotics\Sensors\HCSR04\Concerns\ConjuresHCSR04;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Outcome;
use DeptOfScrapyardRobotics\Sensors\HCSR04\Enums\HCSR04Timing;
use GeneralPurposeIO\Contracts\Digital\SignalEdge;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;
use GeneralPurposeIO\IntegratedCircuits\Bootable;
use Voyager\Contracts\IOPools\Loop as LoopInterface;

/**
 * The HC-SR04 ultrasonic distance sensor on two GPIO pins.
 *
 * measure() takes one measurement and waits for it. trigger() and collect() are its two halves, neither of which
 * waits, and attach() does both on an event loop and mails each distance. The time of an echo is taken from its edges'
 * own timestamps, so a busy process reads the same distance as an idle one.
 */
class HCSR04 extends Bootable implements Sensor
{
    use ConjuresHCSR04;

    /** When the last trigger was sent; null before the first. */
    private int|float|null $triggered_ns = null;

    private bool $pending = false;

    /** When the echo of the measurement under way rose. */
    private int|float|null $rose_ns = null;

    private ?HCSR04Watch $watch = null;

    public function __construct(
        protected readonly HCSR04Transport $transport,
        protected readonly HCSR04Settings $settings = new HCSR04Settings,
        bool $boot_now = false,
    ) {
        parent::__construct($boot_now);
    }

    public function transport(): HCSR04Transport
    {
        return $this->transport;
    }

    public function settings(): HCSR04Settings
    {
        return $this->settings;
    }

    /**
     * One measurement, waited for: up to a cycle for the sensor to rest since the last one, and up to a cycle for the
     * echo. One already under way is the one waited for.
     *
     * @throws HCSR04Exception when the sensor is not booted or does not answer, or its echo pin is stuck high
     */
    public function measure(): HCSR04Reading
    {
        $give_up = hrtime(true) + (HCSR04Timing::STUCK->microseconds() + $this->settings->cycle_ms * 1_000) * 1_000;

        while (! $this->pending && ! $this->trigger()) {
            if (hrtime(true) >= $give_up) {
                throw HCSR04Exception::stuckHigh();
            }

            usleep(HCSR04Timing::POLL->microseconds());
        }

        while (is_null($reading = $this->collect())) {
            usleep(HCSR04Timing::POLL->microseconds());
        }

        return $reading->outcome === HCSR04Outcome::SILENT ? throw HCSR04Exception::silent() : $reading;
    }

    /**
     * Starts a measurement, and says whether it did. It does not while the sensor rests between two, or while the echo
     * pin is still high from the last.
     *
     * @throws HCSR04Exception when the sensor is not booted
     */
    public function trigger(): bool
    {
        if (! $this->hasBooted()) {
            throw HCSR04Exception::notBooted();
        }

        if ($this->restingFor() > 0 || $this->transport->echoHigh()) {
            return false;
        }

        $this->transport->edges();
        [$this->triggered_ns, $this->pending, $this->rose_ns] = [hrtime(true), true, null];
        $this->transport->trigger();

        return true;
    }

    /** Whether a measurement is under way. */
    public function measuring(): bool
    {
        return $this->pending;
    }

    /** Microseconds until the sensor may be triggered again; 0 when it may be now. */
    public function restingFor(): int
    {
        if (is_null($this->triggered_ns)) {
            return 0;
        }

        return max(0, (int) ceil(($this->triggered_ns + $this->settings->cycle_ms * 1_000_000 - hrtime(true)) / 1_000));
    }

    /**
     * The measurement under way once it is finished: when the echo fell, or a cycle after the trigger when it did not.
     * Null until then, and when none is under way. Never waits.
     */
    public function collect(): ?HCSR04Reading
    {
        if (! $this->pending) {
            return null;
        }

        // looked at before the edges, so an echo in time is never called late
        $over = $this->restingFor() === 0;

        foreach ($this->transport->edges() as $edge) {
            if ($edge->edge === SignalEdge::RISING) {
                $this->rose_ns ??= $edge->timestamp;
            } elseif (! is_null($this->rose_ns)) {
                $this->pending = false;

                return HCSR04Reading::fromPulse(($edge->timestamp - $this->rose_ns) / 1_000, $this->settings);
            }
        }

        if (! $over) {
            return null;
        }

        $this->pending = false;

        return new HCSR04Reading(is_null($this->rose_ns) ? HCSR04Outcome::SILENT : HCSR04Outcome::OUT_OF_REACH);
    }

    /**
     * Puts the sensor on $loop under $name: it is triggered every $interval_s, or every cycle when that is longer, the
     * echo wakes the loop, and each measurement is mailed as <name>.distance. Nothing is thrown on the loop for a
     * sensor that does not answer; its mail says so.
     *
     * @throws HCSR04Exception when the sensor is not booted
     */
    public function attach(LoopInterface $loop, string $name = 'hc-sr04', float $interval_s = 0.1): HCSR04Watch
    {
        $this->detach();

        return $this->watch = (new HCSR04Watch($this, $name, $loop, $interval_s))->start();
    }

    /** Takes the sensor off its loop. */
    public function detach(): void
    {
        $this->watch?->stop();
        $this->watch = null;
    }

    /** Takes the sensor off its loop and releases both pins. */
    public function close(): void
    {
        $this->detach();
        $this->transport->close();
    }

    /** @throws HCSR04Exception when the echo pin's driver does not time its edges */
    protected function _boot(): void
    {
        $this->transport->ensureTimed();
        $this->transport->rest();
    }
}
