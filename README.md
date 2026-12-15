# NASA Transits

Reading data from **NASA JPL Horizons API**.

## Planet positions

`TransitClient::getPositions()` returns the `result` text field from the JPL Horizons JSON response. That text contains an observer ephemeris for geocentric ecliptic longitude and latitude (quantity `31`). Supply start and end times as `DateTimeInterface` values; they are converted to UTC before being sent to Horizons. The end time must be later than the start time. The period is a positive whole number of minutes, hours, days, months, or years (for example, `1 hour`).

Supported astrological bodies are Sun, Moon, Mercury, Venus, Mars, Jupiter, Saturn, Uranus, Neptune, and Pluto. The returned ecliptic-of-date coordinates are not converted to a sidereal zodiac.

The client uses injected PSR-18 and PSR-17 implementations and validates HTTP status, JSON syntax, and the expected Horizons response shape:

```php
$ephemeris = $transitClient->getPositions(
    new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
    new DateTimeImmutable('2026-01-02T00:00:00+00:00'),
    'Pluto',
    '1 hour',
);
```

## End-to-end test

The live Horizons test is opt-in. Run it in the project container with:

```sh
make e2e-test
```
