# Security Policy

## Supported versions

hc-sr04 is pre-1.0. No 0.x release receives security fixes or advisories; fixes land
in the next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Report it privately through GitHub: the **Report a vulnerability** button on this repository's
**Security** tab. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, the adapter and hardware in use, and steps to
reproduce. Reports are read and weighed for the release line in development; before 1.0 there is
no response-time commitment.

## Security model

hc-sr04 is plain PHP. It drives one GPIO pin and reads another through the transports
`scrapyard-io/framework` hands it, and holds no native code of its own. What a PHP process may
touch is decided below it: the adapter (`microscrap/scrapyard-linux` over ext-posi) and the
operating system's permissions on the GPIO device. Grant those through device groups or udev rules
scoped to the hardware, not by running PHP as root.

- **Configuration is trusted input.** `conjure()` connects whatever device and pins the
  `circuits.hc-sr04` config names. Keep that config under the app's control.
- **Readings are data.** A distance comes from the sensor, and from whatever else makes sound at
  40 kHz near it; an app that acts on it decides what it may do.

A report is in scope when this package drives a pin it was not given, or triggers the sensor more
often than its settings allow. Weaknesses in an adapter or extension belong to that package's own
policy.
