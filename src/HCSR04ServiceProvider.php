<?php

namespace DeptOfScrapyardRobotics\Sensors\HCSR04;

use Fabricate\NutsAndBolts\MagicAliases\Circuit;
use Fabricate\NutsAndBolts\ServiceProvider;

class HCSR04ServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Circuit::addCircuit('hcsr04', HCSR04::class);
    }
}
