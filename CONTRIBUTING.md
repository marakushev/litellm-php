# Contributing

Requires PHP 8.2+, Composer 2 and the extensions required by PHPUnit/Symfony (`ctype`, `dom`, `json`, `mbstring`, `xml`, `xmlwriter`; `curl` recommended).

```sh
composer install
composer check
```

`composer check` runs PHPUnit, PHPStan level 6 and PSR-12 checks. Use `vendor/bin/phpcbf` to fix mechanical style issues. No test in the default suite needs credentials or calls an external model. See [testing](docs/testing.md) for the opt-in Proxy integration suite.

Keep the standalone client independent of Symfony's container and kernel. Add protocol regression tests for changed request/response behavior and container tests for Bundle configuration. Do not commit credentials, `vendor/`, local env files or cache directories. Preserve unknown response fields and avoid logging message bodies or keys.

Use conventional, descriptive commit messages. No commit, release or publication is performed by the development scripts.
