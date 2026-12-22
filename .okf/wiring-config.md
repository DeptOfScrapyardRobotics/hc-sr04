---
type: Module
title: Wiring config
description: circuits.hc-sr04 keys, the pins, the gpio() factory, provider merge, publish tag.
resource: config/
tags: [config, conjure, catalog]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-22T16:00:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresHCSR04.php
    title: ConjuresHCSR04
  - id: provider
    resource: src/Providers/HCSR04ServiceProvider.php
    title: HCSR04ServiceProvider
---

# Keys

`config/hc-sr04.php` has `default_config` and `configs.gpio`, whose keys are exactly `gpio()`'s parameters[^factory]:

| Key | Default | Takes |
|---|---|---|
| `driver`, `device` | `'none'`, `''` | the digital driver and its device |
| `trig`, `echo` | `0`, `1` | two different pins of the device |
| `temperature_c` | `20` | -40 to 85 |
| `max_range_mm` | `4000` | 20 to 4000 |
| `cycle_ms` | `60` | 60 to 1000 |
| `boot_now` | `true` (not in the file) | whether conjuring boots it |

A value the sensor cannot take throws before a pin is touched.

# Provider

`register()` merges the file under `circuits.hc-sr04`. `boot()` publishes it under the `hc-sr04-config` tag to `config/circuits/hc-sr04.php`, and, when `circuit` is bound, catalogs `hc-sr04`.[^provider]

# Factory

`gpio()` resolves `gpio.digital` from the container, shares a device the app already connected, or connects it. Echo is asked for with `LineBias::PULL_DOWN`, so an unwired pin reads as a sensor that does not answer. On a Raspberry Pi 5 the header's pins are on device 0 (`pinctrl-rp1`).

Echo is a 5 V signal: a divider or level shifter brings it down for a 3.3 V input.

# Related

* [overview](/overview.md) · [measuring](/measuring.md)

[^factory]: ConjuresHCSR04
[^provider]: HCSR04ServiceProvider
