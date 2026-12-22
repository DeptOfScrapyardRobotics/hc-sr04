---
type: Runbook
title: Hardware smoke
description: The HC-SR04 on fnk, through sketches in a bench app booted with the real providers.
tags: [hardware, smoke, raspberry-pi, gpio]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-22T16:00:00Z }
sources:
  - id: base
    resource: src/HCSR04.php
    title: HCSR04
---

# Rule

The Pest suite stays hardware-free. The sensor is proven by a sketch in a scratch or bench app, never committed here.

# Bench

| Board | Trig | Echo | Driver |
|---|---|---|---|
| Raspberry Pi `fnk` | GPIO 22, digital device 0 | GPIO 24, digital device 0 | `native` (`microscrap/scrapyard-linux`) |

# The app

A Venusian app with the framework, `microscrap/scrapyard-linux` and this package, and the published `config/circuits/hc-sr04.php` naming `native`, device 0 and both pins.

1. Conjure, then `measure()` ten times, timed: one a cycle, agreeing within a few centimetres.
2. `trigger()` straight after: false. Once rested, `trigger()`, then `collect()` 50 ms late: the same distance.
3. `attach(app(Loop::class))` at 60 ms for three seconds: 50 mails.
4. Echo configured on an unwired pin: `measure()` throws, the loop mails `SILENT`.
5. A hand moved in front of the sensor: the distance follows it.

Expected numbers: [measuring](/measuring.md#live-reference).

# Related

* [measuring](/measuring.md) · [wiring config](/wiring-config.md)
