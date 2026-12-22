# PeriodicStatistics

[Deutsch](README.de.md) | English

IP-Symcon library by Ueli Schweizer / Cassanis Automation.

| Module | Description |
|---|---|
| [PeriodicStatistics](PeriodicStatistics/README.md) | Minimum, maximum, averages, difference and integral of numeric variables per freely definable time window |

## Requirements

IP-Symcon 8.1 or later.

## Installation

Via the Module Store, or in Module Control with the URL
`https://github.com/wowbagger60/PeriodicStatistics`.

## Development

The factor for the integral is covered by a PHP test:

```
php tests/integral-factor.test.php
```

The test simulates the Symcon functions and does not replace a test in the real
Symcon.

## Support

This module is free of charge. Donations to support the author are gratefully
accepted: PayPal to ueli.schweizer@cassanis.fr

## License

MIT, see [LICENSE](LICENSE).
