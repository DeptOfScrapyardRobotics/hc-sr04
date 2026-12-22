---
type: Guide
title: Measuring
description: Trigger and echo, the cycle and its rest, the four outcomes, the event loop and its mail, and what the sensor on fnk did.
resource: src/HCSR04.php
tags: [distance, echo, timing, event-loop, mail]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-22T16:00:00Z }
sources:
  - id: base
    resource: src/HCSR04.php
    title: HCSR04
  - id: watch
    resource: src/HCSR04Watch.php
    title: HCSR04Watch
  - id: settings
    resource: src/HCSR04Settings.php
    title: HCSR04Settings
  - id: datasheet
    resource: https://cdn.sparkfun.com/datasheets/Sensors/Proximity/HCSR04.pdf
    title: HC-SR04 datasheet, Elecfreaks
---

# One measurement

Trig high for at least 10 us sends eight pulses at 40 kHz; echo then goes high for as long as the sound travelled, there and back.[^datasheet] `trigger()` drops old edges and sends the pulse. `collect()` pairs the echo's rising and falling edges by their timestamps.[^base] Distance is `echo_us × speed of sound / 2`, with `0.3313 × √(1 + t / 273.15)` mm/us.[^settings]

It ends when echo falls, or `cycle_ms` after the trigger.

| Outcome | When |
|---|---|
| `ECHO` | echo rose and fell, within `max_range_mm` |
| `OUT_OF_REACH` | it fell later than `max_range_mm` stands for, or was still high when the cycle was over |
| `SILENT` | it never rose |
| `STUCK_HIGH` | on the loop only: it has kept the sensor from being triggered for a second; `measure()` throws `stuckHigh` |

# The rest

The maker advises 60 ms or more from trigger to trigger, so an old echo is not heard as a new one.[^datasheet] `trigger()` answers false until `cycle_ms` has passed, and while echo is high. `restingFor()` gives what is left in microseconds.

# On the event loop

`attach($loop, $name = 'hc-sr04', $interval_s = 0.1)` triggers at once and then every interval, or every cycle when that is longer.[^watch] The echo pin's edges wake the loop; the next tick ends a measurement no echo ended. Each is mailed as `<name>.distance`. While echo is still high the timer tries again every 10 ms, and mails `STUCK_HIGH` once a second. Nothing is thrown for a sensor that does not answer.

`measure()` called while one is under way waits for that one.

# Live reference

The sensor on fnk, 2026-12-22, facing something about half a metre away, at the default 20 degrees.

| | |
|---|---|
| `measure()`, first | 6 ms |
| `measure()`, ten in a row | one every 60 ms; 492 to 518 mm after the first at 558 |
| Echo read 50 ms after it fell | 504.4 mm: reading late costs nothing |
| `trigger()` straight after a measurement | false, 54 ms left |
| On the loop, every 60 ms, 3 s | 50 mailed, all `ECHO`; 470 to 513 mm, median 496 |
| Echo configured on a pin nothing is wired to | `measure()` throws `silent`; on the loop `SILENT` is mailed every interval |

# Related

* [wiring config](/wiring-config.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^base]: HCSR04
[^watch]: HCSR04Watch
[^settings]: HCSR04Settings
[^datasheet]: HC-SR04 datasheet
