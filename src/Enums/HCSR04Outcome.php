<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Enums;

/** How one measurement ended. Only ECHO has a distance. */
enum HCSR04Outcome: string
{
    /** Something answered within reach. */
    case ECHO = 'echo';

    /** The sensor heard nothing back, or nothing within max_range_mm. */
    case OUT_OF_REACH = 'out_of_reach';

    /** The echo pin never rose: the sensor itself did not answer. */
    case SILENT = 'silent';

    /** The echo pin has sat high for a second, so nothing can be measured. */
    case STUCK_HIGH = 'stuck_high';
}
