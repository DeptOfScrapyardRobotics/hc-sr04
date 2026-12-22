<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use Voyager\Contracts\Signals\NamedSignal;

/** One finished measurement, mailed as <source>.distance: hc-sr04.distance. $timestamp_ns is hrtime(true) when it was read. */
final readonly class HCSR04DistanceEvent implements NamedSignal
{
    public function __construct(
        public string $source,
        public HCSR04Reading $reading,
        public int|float $timestamp_ns,
    ) {}

    public function name(): string
    {
        return "{$this->source}.distance";
    }

    public function uuid(): string
    {
        $timestamp = is_float($this->timestamp_ns) ? sprintf('%.0f', $this->timestamp_ns) : $this->timestamp_ns;

        return "{$this->name()}.{$timestamp}";
    }

    public function toData(): array
    {
        return ['source' => $this->source, 'reading' => $this->reading->toArray(), 'timestamp_ns' => $this->timestamp_ns];
    }

    public static function fromData(array $data): static
    {
        return new static($data['source'], HCSR04Reading::fromArray($data['reading']), $data['timestamp_ns']);
    }
}
