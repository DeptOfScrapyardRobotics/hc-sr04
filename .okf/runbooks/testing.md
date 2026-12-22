---
type: Runbook
title: Testing
description: The suite on a fake sensor and fake pins, on the published 0.12 components; CI on Ubuntu, PHP 8.4, 8.5 and 8.6.
tags: [testing, pest, ci]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-22T16:00:00Z }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
  - id: composer
    resource: composer.json
    title: Package manifest
---

# Rule

`FakeHCSR04` answers a pulse on `FakeTrigPin` with an echo on `FakeEchoPin`, whose edges carry the time the test gave it; no hardware, and no test times the machine. A sensor under test has a cycle of a second, so none is over by accident; a test that needs one to be over gives 60 ms. `FakeEchoPin` has a stream that wakes a loop or, built with `wakes_the_loop: false`, none, as on an FT232H. Loop tests run a real `EventLoop` on the select backend and stop on their first mail.

4, 8.5 and 8.6. Composer resolves for the PHP that runs it, so each series gets its own copy.
* Afterwards delete `vendor/` and `composer.lock`: the repo keeps neither. A scratch copy keeps them out of it; make the copy from the working tree (rsync or cp), not `git archive`: `.gitattributes` export-ignores `tests/`, so an archive has no suite.

# CI

`.github/workflows/tests.yml` runs the suite on every branch push and pull request: Ubuntu 24.04, one job each for PHP 8.4, 8.5 and 8.6, from packages.sury.org. The suite talks to fakes, so another system or a thread-safe build would repeat the same result. On a push to `main` each job first looks for the development branch's successful run of the same commit, and skips its steps when there is one. No extension is installed: the suite needs none.

# Related

* [hardware smoke](/runbooks/hardware-smoke.md)
