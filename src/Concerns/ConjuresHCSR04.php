<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Concerns;

use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Exception;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Settings;
use DeptOfScrapyardRobotics\Sensors\HCSR04\HCSR04Transport;
use GeneralPurposeIO\Contracts\Digital\LineBias;
use Voyager\Vessel\ControlPanel;

/**
 * The gpio() factory the circuit catalog calls. Its parameters are the keys of a config/circuits/hc-sr04.php entry, so
 * app('circuit')->conjure('hc-sr04') builds a wired, booted sensor from the app's config alone. A pin device that is
 * not connected yet is connected here; one the app already connected is shared as it is.
 */
trait ConjuresHCSR04
{
    /**
     * The echo input asks for a pull-down, so an unwired pin reads as a sensor that does not answer.
     *
     * @param  float  $temperature_c  -40 to 85
     * @param  int  $max_range_mm  20 to 4000
     * @param  int  $cycle_ms  60 to 1000
     */
    public static function gpio(
        string $driver,
        string|int $device,
        int $trig,
        int $echo,
        float $temperature_c = 20,
        int $max_range_mm = 4_000,
        int $cycle_ms = 60,
        bool $boot_now = true,
    ): static {
        $settings = new HCSR04Settings($temperature_c, $max_range_mm, $cycle_ms);

        if ($trig === $echo) {
            throw HCSR04Exception::samePin($trig);
        }

        $pins = ControlPanel::getInstance()->make('gpio.digital')->driver($driver);
        $output = $pins->output($device, $trig) ?? $pins->connectTo($device)->register()->output($device, $trig);
        $input = $pins->input($device, $echo, LineBias::PULL_DOWN);

        return new static(new HCSR04Transport(
            $output ?? throw HCSR04Exception::notConnected($driver, $device, $trig),
            $input ?? throw HCSR04Exception::notConnected($driver, $device, $echo),
        ), $settings, $boot_now);
    }
}
