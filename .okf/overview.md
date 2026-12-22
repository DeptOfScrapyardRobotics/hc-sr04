---
type: Module
title: Package
description: HC-SR04 ultrasonic distance driver for scrapyard-io/framework 0.12 — identity, requires, classes, errors.
resource: src/
tags: [overview, sensor, gpio, ultrasonic, hc-sr04]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-22T16:00:00Z }
sources:
  - id: base
    resource: src/HCSR04.php
    title: HCSR04
  - id: settings
    resource: src/HCSR04Settings.php
    title: HCSR04Settings
  - id: exception
    resource: src/HCSR04Exception.php
    title: HCSR04Exception
---

# Identity

`dept-of-scrapyard-robotics/hc-sr04` 0.12.0, namespace `DeptOfScrapyardRobotics\Sensors\HCSR04\`, catalog slug `hc-sr04`. Requires `gpio/contracts`, `gpio/integrated-circuits` ^0.12.0 and `venusian-voyager/contracts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel` ^0.12.0. `gpio/digital` (the pins) and `venusian-voyager/io-pools` (the loop) are suggested.

# Classes

| Class | Role |
|---|---|
| `HCSR04` | `Bootable` + `Sensor`: `measure()`, `trigger()`, `collect()`, `measuring()`, `restingFor()`, `attach()`, `detach()`[^base] |
| `HCSR04Watch` | the sensor on a loop; see [measuring](/measuring.md) |
| `HCSR04DistanceEvent` | one finished measurement, a `NamedSignal` |
| `HCSR04Settings` | temperature, reach and cycle, checked, and the speed of sound[^settings] |
| `HCSR04Reading` | `outcome`, `millimetres`, `echo_us`, `centimetres()`, `inches()` |
| `HCSR04Transport` | the trig and echo pins |

# Errors

`HCSR04Exception` (→ `CircuitException`)[^exception]: `notConnected`, `samePin`, `echoIsSampled`, `notBooted`, `silent`, `stuckHigh`, `unsupported`.

# Related

* [measuring](/measuring.md) · [wiring config](/wiring-config.md)

[^base]: HCSR04
[^settings]: HCSR04Settings
[^exception]: HCSR04Exception
