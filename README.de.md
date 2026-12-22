# PeriodicStatistics

Deutsch | [English](README.md)

IP-Symcon-Bibliothek von Ueli Schweizer / Cassanis Automation.

| Modul | Beschreibung |
|---|---|
| [PeriodicStatistics](PeriodicStatistics/README.de.md) | Minimum, Maximum, Durchschnitte, Differenz und Integral numerischer Variablen pro frei definierbarem Zeitfenster |

## Voraussetzungen

IP-Symcon ab Version 8.1.

## Installation

Über den Module Store oder im Module Control mit der URL
`https://github.com/wowbagger60/PeriodicStatistics`.

## Entwicklung

Der Faktor für das Integral ist mit einem PHP-Test abgedeckt:

```
php tests/integral-factor.test.php
```

Der Test simuliert die Symcon-Funktionen und ersetzt keinen Test im echten
Symcon.

## Unterstützung

Dieses Modul ist kostenlos. Schenkungen als Unterstützung für den Autor werden
gerne angenommen: PayPal an ueli.schweizer@cassanis.fr

## Lizenz

MIT, siehe [LICENSE](LICENSE).
