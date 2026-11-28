# Native build validation

`php ozi build apk|ios|android|mac|windows|linux` scaffolds or packages a
native target. A scaffold is **not** a release build. Before shipping, run the
pre-flight check and complete the physical-device checklist.

## 1. Pre-flight check

```bash
php ozi build check                    # all targets
php ozi build check apk                # one target
php ozi build check apk <device-id>    # require a specific physical Android device
```

The command verifies:

- app name, version, version code, package id and `server_url` in
  `system_files/config/app.php`;
- required local tools (Java/ADB, Xcode/CocoaPods, Node/npm as appropriate);
- `server_url` is absolute and compatible with `allow_http`;
- connected physical devices when `adb` or `xcrun` can report them. Emulator
  IDs (`emulator-*`) are rejected.

It always prints the manual checklist because no CLI can fully verify a real
device, store submission or OS permission prompt.

## 2. Required physical-device checklist

Use a real phone/tablet/desktop, not only a simulator or emulator:

1. Install the signed build and confirm it opens without developer-only flags.
2. Load the configured `server_url` over HTTPS. Confirm no mixed-content or
   cleartext errors when `allow_http` is false.
3. Exercise login, roles and a CSRF-protected write (e.g. a todo create/update).
4. Confirm rate limiting returns HTTP 429 after the configured threshold and
   recovers after the window.
5. Exercise each `OziDevice` feature your app uses: battery, vibrate, clipboard,
   share, toast, notifications, storage, external links and network status.
6. Go offline, confirm the PWA/offline fallback, restore connectivity and
   confirm pending data syncs.
7. Check `system_files/logs/app.log` for structured errors and confirm error
   envelopes contain a `request_id` but no stack traces or secrets.
8. Record device model, OS version, app version, tester and date in your release
   notes. Do not release until every box is checked.

## 3. Platform notes

- **Android APK (WebView)**: requires Java, Android SDK and `adb`. Test on at
  least one physical phone and one tablet if the app is responsive.
- **iOS**: requires macOS, Xcode and CocoaPods. Test on a physical iPhone and
  iPad; simulator results are not sufficient for permissions or push.
- **Android Capacitor**: requires Node/npm plus the Android SDK.
- **Electron (mac/windows/linux)**: test on a physical desktop per target OS,
  including offline launch and auto-update if enabled.

CI can run lint, unit tests, in-memory SQLite tests, coverage and HTTP smoke
tests. It cannot run the physical-device checklist; that sign-off belongs to
the release process. Record it in
[release-checklist.md](release-checklist.md).
