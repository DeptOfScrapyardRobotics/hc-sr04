<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support;

/**
 * The sensor as the one on fnk answers: when trig falls after a pulse, echo rises, and falls again after the time
 * sound took. The edges carry that time themselves, so no test waits for it.
 */
final class FakeHCSR04
{
    public readonly FakeTrigPin $trig;

    public readonly FakeEchoPin $echo;

    /** How long the next echo is high; null leaves it high until the test ends it. */
    public ?int $echo_us = 2_915;

    /** Whether it answers its trigger at all. */
    public bool $answers = true;

    public int $triggers = 0;

    private bool $armed = false;

    private int|float $rose_ns = 0;

    public function __construct()
    {
        $this->trig = new FakeTrigPin(22);
        $this->echo = (new FakeEchoPin(24))->boundTo('gpio0');
        $this->trig->wired = function (bool $level): void {
            if ($level) {
                $this->armed = true;
            } elseif ($this->armed) {
                $this->armed = false;
                $this->triggers++;
                $this->answers && $this->answer();
            }
        };
    }

    /** Ends an echo left high, $echo_us after it rose. */
    public function hear(int $echo_us): void
    {
        $this->echo->drive(false, $this->rose_ns + $echo_us * 1_000);
    }

    private function answer(): void
    {
        $this->rose_ns = hrtime(true);
        $this->echo->drive(true, $this->rose_ns);

        if (! is_null($this->echo_us)) {
            $this->hear($this->echo_us);
        }
    }
}
