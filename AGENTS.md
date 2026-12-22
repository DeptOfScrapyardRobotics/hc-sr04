# Agent guidelines — dept-of-scrapyard-robotics/hc-sr04

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport, loop and adapter semantics belong to `scrapyard-io/framework`'s and Venusian's bundles; point there, do not restate them here.

## Where this package sits

`ext-posi` → `microscrap/scrapyard-linux` → `scrapyard-io/framework` (protocol managers, transports, transactions, the circuit catalog) → **`dept-of-scrapyard-robotics/hc-sr04`** (sensor driver) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/hc-sr04` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Sensors\HCSR04\` → `src/`.
- **Requires split components only**: `gpio/contracts`, `gpio/integrated-circuits`, `venusian-voyager/contracts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework` or `venusian/framework`. `gpio/digital`, `venusian-voyager/io-pools` and the adapter are `suggest`.
- **Sensor = `Bootable` + `Sensor`** on two pins, held by `HCSR04Transport`. Boot rests trig low.
- **An echo is timed by its edges' own timestamps**, never by when PHP looked. A pin with no wake is sampled, and boot refuses it.
- **`trigger()` and `collect()` never wait**; `measure()` is those two in a wait, and `HCSR04Watch` is those two on a loop.
- **The rest between triggers is the package's**: `cycle_ms`, 60 at least as the maker advises. `trigger()` refuses with false, never a throw. It also refuses while echo is high, since some sensors hold it for 200 ms when they hear nothing.
- **A measurement ends when echo falls, or a cycle after its trigger.** Old edges are dropped at each trigger.
- **No distance is null with an outcome**, never a number. `measure()` throws for `SILENT` and a stuck pin; on the loop every outcome is mail.
- **Factories are the config shape.** `ConjuresHCSR04::gpio()` parameters are exactly a `circuits.hc-sr04.configs.*` entry's keys. A new config key = a new factory parameter, and the reverse. Values are checked before a pin is touched.
- **Config** merges under `circuits.hc-sr04`; publish tag `hc-sr04-config` → `config/circuits/hc-sr04.php`. The package default is `driver => 'none'`.
- **Exceptions** descend from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.
- Enums FULLY UPPERCASE cases. No class constants. `is_null($x)` over comparing with null.

## Verification

```bash
vendor/bin/pest            # FakeHCSR04 on FakeTrigPin and FakeEchoPin; no hardware
```

Run it as `.okf/runbooks/testing.md` describes, in a fresh copy with every dependency from Packagist, on PHP 8.4, 8.5 and 8.6 before every commit; CI runs the same three on Ubuntu 24.04. Suites stay hardware-free; `.okf/runbooks/hardware-smoke.md` has the live check.

Hardware truth: an HC-SR04 on the bench Raspberry Pi (`fnk`), trig on GPIO 22 and echo on GPIO 24. A distance is proven only by that sensor.
