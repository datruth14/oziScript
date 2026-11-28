# Production release checklist

Copy this into your release notes and complete every item before tagging a
release. CI proves the code; the device section requires human sign-off.

## 1. Commit and CI

| Item | Required | Result |
|---|---|---|
| Commit SHA | exact commit being released | `________` |
| CI workflow | green on that SHA | ☐ |
| Lint + helper tests | pass | ☐ |
| PHPUnit | pass | ☐ |
| Coverage gate | ≥ 80% | ☐ |
| HTTP smoke test | pass | ☐ |

Last verified framework release gate:

- Commit: `4189ece`
- Run: `46162151609`
- Result: 33 tests, 96 assertions, 91.06% coverage (163/179 statements)

Re-run locally with:

```bash
composer install
php tests/run.php
vendor/bin/phpunit --coverage-clover=build/coverage/clover.xml --coverage-text
php tests/check_coverage.php build/coverage/clover.xml 80
bash tests/smoke.sh
```

## 2. Deployment configuration

| Item | Result |
|---|---|
| `.env` is present, gitignored, and contains no committed secrets | ☐ |
| `APP_SERVER_URL` is HTTPS | ☐ |
| `SESSION_DRIVER=redis` for multi-instance deployments | ☐ |
| `RATE_LIMIT_PATH` points to shared storage (or a Redis-backed limiter is used) | ☐ |
| `API_ALLOWED_ORIGINS` lists exact production origins | ☐ |
| Nginx denies `/cores/`; Apache uses `cores/.htaccess` | ☐ |
| Native builds use the configured package id, version and version code | ☐ |

## 3. Security and data checks

| Item | Result |
|---|---|
| Login and role checks work in the deployed environment | ☐ |
| Mutating `/bk/*` and `/api/*` requests reject missing/invalid `csrf_token` | ☐ |
| Rate limiting returns HTTP 429 after the configured threshold | ☐ |
| Error envelopes include `request_id` and leak no stack traces or secrets | ☐ |
| Structured logs are written and retained | ☐ |
| Transactions roll back on failure | ☐ |
| Migrations were applied; rollback was tested in staging | ☐ |

## 4. Physical-device sign-off

Emulators and simulators do not count for this section. See
[native-build-validation.md](native-build-validation.md).

| Target | Device / OS | App version | Bridge features | Offline sync | Tester | Date | Result |
|---|---|---|---|---|---|---|---|
| Android APK / Capacitor | | | ☐ | ☐ | | | ☐ |
| iOS | | | ☐ | ☐ | | | ☐ |
| macOS desktop | | | ☐ | ☐ | | | ☐ |
| Windows desktop | | | ☐ | ☐ | | | ☐ |
| Linux desktop | | | ☐ | ☐ | | | ☐ |

Pre-flight command:

```bash
php ozi build check <platform> <device-id>
```

## 5. Final approval

Release is allowed only when:

1. CI is green on the exact SHA above.
2. Coverage is at or above the gate.
3. Every deployment and security box is checked.
4. Every shipped native target has a physical-device sign-off.

Approved by: ____________________  Date: ______________
