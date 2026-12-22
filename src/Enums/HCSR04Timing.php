<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Enums;

/** The sensor's timing from its datasheet, and how often a wait looks. */
enum HCSR04Timing
{
    /** The trigger pulse, at least. */
    case TRIGGER;

    /** From one trigger to the next, at least, so an old echo is not taken for a new one. */
    case SHORTEST_CYCLE;

    /** How long the echo pin may sit high before it is called stuck. Sensors that hear nothing hold it for up to 200 ms. */
    case STUCK;

    /** How often a wait looks again. An edge carries its own time, so this costs no accuracy. */
    case POLL;

    /** How soon a loop tries again while the echo pin is still high. */
    case RETRY;

    public function microseconds(): int
    {
        return match ($this) {
            self::TRIGGER => 10,
            self::SHORTEST_CYCLE => 60_000,
            self::STUCK => 1_000_000,
            self::POLL => 500,
            self::RETRY => 10_000,
        };
    }
}
