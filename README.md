# NASA Transits

Reading data from **NASA JPL Horizons API**.

## Target body positions

`TransitClient::getRawTransits()` returns the `result` text field from the JPL Horizons JSON response. That text contains an observer ephemeris for ecliptic longitude and latitude (quantity `31`) from the Earth geocentric center (`500@399`). Supply start and end times as `DateTimeInterface` values; they are converted to UTC before being sent to Horizons. The end time must be later than the start time. The period is a positive whole number of minutes, hours, days, months, or years (for example, `1 hour`).

Supported astrological target bodies are Sun, Moon, Mercury, Venus, Mars, Jupiter, Saturn, Uranus, Neptune, and Pluto. The returned ecliptic-of-date coordinates are not converted to a sidereal zodiac.

The optional `center` and `quantities` arguments override the geocentric center and quantity defaults. The public classes are in the `AlinPop\NasaTransits` namespace, and target body names resolve through `TargetBody::fromName()`.

The client uses injected PSR-18 and PSR-17 implementations. It sends `AlinPop/NasaTransits library` as the default `User-Agent`. For automated use, set the constructor's `userAgent` argument to your application's product name, version, and contact information, as required by the [NASA API Fair Use Policy](https://ssd-api.jpl.nasa.gov/).

| Target body | Horizons ID |
| --- | --- |
| Sun | `10` |
| Moon | `301` |
| Mercury | `199` |
| Venus | `299` |
| Mars | `499` |
| Jupiter | `599` |
| Saturn | `699` |
| Uranus | `799` |
| Neptune | `899` |
| Pluto | `999` |

Here is a sample code using the Guzzle library as an http client:

```php
<?php declare(strict_types=1);

use AlinPop\NasaTransits\TransitClient;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;

include __DIR__ . '/vendor/autoload.php';

$httpClient = new Client([
    'connect_timeout' => 10,
    'timeout' => 30,
]);

$transitClient = new TransitClient(
    $httpClient,
    new HttpFactory(),
    new HttpFactory(),
    userAgent: 'MyEphemerisApp/1.2 (+mailto:maintainer@example.org)',
);
$utc = new \DateTimeZone('UTC');
$startTime = new \DateTimeImmutable('2012-12-12 07:40:00', $utc);
$endTime = new \DateTimeImmutable('2012-12-12 10:40:00', $utc);

$data = $transitClient->getRawTransits($startTime, $endTime, 'Moon', '1 hour');

echo $data;
```

## Exceptions

`getRawTransits()` uses dedicated exception types so callers can distinguish invalid input from failures returned by or encountered while contacting Horizons:

- `InvalidTransitRequestException` extends PHP's `InvalidArgumentException` for invalid dates, target names, periods, and empty overrides.
- `HorizonsApiException` represents a non-success HTTP status or an error payload reported by Horizons. `getStatusCode()` returns the HTTP status when one was received, or `null` for a JSON API error.
- `HorizonsConnectionException` represents a PSR-18 client failure and retains the original exception as its previous exception.
- `HorizonsResponseException` represents invalid JSON or an unexpected response shape.

The three Horizons exceptions extend `NasaTransitsException`, which is the common base for library runtime failures.

## End-to-end test

The live Horizons test is opt-in. Run it in the project container with:

```sh
make e2e-test
```

Run the normal unit suite and static analysis with:

```sh
make test
make phpstan
```

# License

This library’s source code is licensed under the MIT License. Ephemeris data is retrieved from
the NASA/JPL Horizons System; the MIT License does not apply to that data.
See the [Horizons documentation](https://ssd-api.jpl.nasa.gov/doc/horizons.html)
for information about the service.

## NASA API Service - Fair Use Policy
 - You agree to limit requests to those reasonably necessary for your application or use case. Automated processes must not make unnecessarily frequent, repetitive, or redundant requests. Where practical, applications should cache and reuse results rather than repeatedly requesting unchanged or predictably changing data.
 - You agree to submit only one API request at a time (no simultaneous requests).
 - You agree to configure automated processes to appropriately handle errors, rate limits, and service unavailability, including by backing off or reducing request rates rather than repeatedly retrying failed requests.
 - Applications making automated connections must provide a valid, application-specific User-Agent request header that includes correct product name, version, and contact information.
 - JPL may rate-limit, throttle, or block access that places an unreasonable load on the service or is inconsistent with this Fair Use Policy. If these restrictions affect a legitimate use, please contact us for assistance; we may be able to suggest a more efficient way to obtain the needed data.
 - You may not embed these APIs in your website (per NASA CORS policy).
 - You understand that API data formats can change without notice.
 - You should always check the version field in the API output to detect any change (in which case, you should come back to this site to see what, if anything, in the data format/output changed).
 - You understand that there is no guarantee any particular API will be available indefinitely.
 - You understand that this service is made available on a best effort basis.
