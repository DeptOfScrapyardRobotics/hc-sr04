---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/hc-sr04

HC-SR04 ultrasonic distance driver for `scrapyard-io/framework` 0.12. Two GPIO pins, conjured from config, timed by the echo's kernel timestamps, once or on the event loop.

Read this index first, open only concepts task needs. Every concept `status: draft` until human verifies.

# Concepts

* [Package](overview.md) - identity, requires, classes, errors.
* [Measuring](measuring.md) - trigger and echo, the cycle, outcomes, the event loop and its mail, live reference.
* [Wiring config](wiring-config.md) - circuits.hc-sr04 keys, the pins, the gpio() factory, provider merge, publish tag.

# Runbooks

* [Testing](runbooks/testing.md) - the suite from Packagist on PHP 8.4, 8.5 and 8.6, and the CI workflow.
* [Hardware smoke](runbooks/hardware-smoke.md) - the sensor on fnk, through sketches in a bench app.

# Log

* [log.md](log.md)
