<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04\Tests\Support;

use GeneralPurposeIO\Contracts\Digital\LineBias;
use GeneralPurposeIO\Digital\DigitalIOConnectionDriver;
use GeneralPurposeIO\Digital\DigitalIOConnectionFactory;

/** Hands out one fake pin per device and pin; a device named 'ftdi' gives sampled pins. */
final class FakeDigitalIOConnectionDriver extends DigitalIOConnectionDriver
{
    /** @var list<string|int> every device connectTo() opened */
    public array $opened = [];

    /** @var array<string, FakeEchoPin> */
    public array $inputs = [];

    /** @var array<string, FakeTrigPin> */
    public array $outputs = [];

    /** @var array<string, LineBias> */
    public array $biases = [];

    protected function newConnection(int|string $device): DigitalIOConnectionFactory
    {
        $this->opened[] = $device;

        return new FakeDigitalIOConnectionFactory($device, $this);
    }

    protected function getInputTransport(string|int $device, int $pin, LineBias $bias = LineBias::AS_IS, bool $active_low = false): FakeEchoPin
    {
        $this->biases["{$device}:{$pin}"] = $bias;

        return $this->inputs["{$device}:{$pin}"] ??= new FakeEchoPin($pin, $device !== 'ftdi');
    }

    protected function getOutputTransport(string|int $device, int $pin): FakeTrigPin
    {
        return $this->outputs["{$device}:{$pin}"] ??= new FakeTrigPin($pin);
    }

    protected function closeConnection(mixed $handle): void {}
}
