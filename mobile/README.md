# TrivCash Android app (Flutter)

Flutter (Dart 3, Material 3) client for [trivcash.com](https://trivcash.com): travel price
comparison, cashback on eligible partner links, and a free AI trip planner. TrivCash never
sells bookings. Users book and pay on partner sites, which always open in the system browser.

The app follows the REST contracts in [`../docs/04-MOBILE-API.md`](../docs/04-MOBILE-API.md) and
[`../docs/09-TOOLS-API.md`](../docs/09-TOOLS-API.md) (free travel tools).

> **Not compiled yet.** This source was written in an environment without the Flutter/Dart
> SDK or internet access, so `flutter create`, `flutter pub get`, `dart analyze` and the tests
> have not been run. Run the steps below and fix anything `flutter analyze` reports before
> the first release.

## Requirements

- Flutter 3.27 or newer (Dart 3.6+)
- Android SDK with a device or emulator (Android 6.0 / API 23+ recommended)

## First-time setup

Only `lib/`, `test/`, `pubspec.yaml`, `analysis_options.yaml` and
`android/app/src/main/AndroidManifest.xml` are checked in. Generate the remaining Android
platform files (Gradle files, `MainActivity`, launcher icons, styles) with:

```bash
cd mobile
flutter create --platforms=android --org com.trivcash --project-name trivcash .
flutter pub get
```

`flutter create` keeps existing files (it does not overwrite without `--overwrite`), so the
checked-in `AndroidManifest.xml`, `pubspec.yaml` and `lib/` stay as they are. It also creates
`test/widget_test.dart` only if it does not exist, so the model tests are kept.

The application id becomes `com.trivcash.trivcash`. The manifest has no `package` attribute;
the namespace comes from `android/app/build.gradle(.kts)`.

## Run

```bash
flutter run --dart-define=API_BASE_URL=https://trivcash.com/api/v1
```

`API_BASE_URL` defaults to `https://trivcash.com/api/v1` (see `lib/core/config.dart`). Point it
at staging or a local backend as needed. An Android emulator reaches the host machine at
`10.0.2.2`. The manifest disables cleartext HTTP, so use HTTPS (or temporarily allow cleartext
for local debugging only).

In non-production backends `/auth/otp/send` returns `debug_code`; the app shows it in a
SnackBar so you can sign in without a real SMS/email.

## Tests and analysis

```bash
flutter analyze
flutter test
```

`test/widget_test.dart` and `test/tools_test.dart` contain pure-Dart parsing tests for the models
(no network).

## Release build (Play Store)

1. Create an upload keystore (once, keep it out of git):

   ```bash
   keytool -genkey -v -keystore ~/trivcash-upload.jks -keyalg RSA -keysize 2048 \
     -validity 10000 -alias upload
   ```

2. Create `android/key.properties` (ignored by `.gitignore`):

   ```properties
   storePassword=<password>
   keyPassword=<password>
   keyAlias=upload
   storeFile=/home/<you>/trivcash-upload.jks
   ```

3. In `android/app/build.gradle(.kts)` load `key.properties`, add a `release` signing config
   that uses it, and set `buildTypes.release.signingConfig` to it (see
   [Flutter: Build and release an Android app](https://docs.flutter.dev/deployment/android)).

4. Bump `version:` in `pubspec.yaml` and `Env.appVersion` in `lib/core/config.dart` (the app
   compares it with `min_app_version` from `/app/config`), then build:

   ```bash
   flutter build appbundle --release --dart-define=API_BASE_URL=https://trivcash.com/api/v1
   ```

   Upload `build/app/outputs/bundle/release/app-release.aab` to Play Console.

## Project layout

```
lib/
  main.dart              ProviderScope + SharedPreferences bootstrap
  app.dart               MaterialApp.router, theme, session-expired SnackBar
  router.dart            go_router: splash, auth, public routes, 6-tab shell, login redirect
  theme.dart             brand colours, Material 3 theme
  core/                  config (dart-define), Dio client + ApiException, storage, formatting, URL launch
  models/                hand-written fromJson models (no code generation)
  repositories/          one class per API area
  state/                 Riverpod providers (auth notifier with session restore, config, data)
  screens/               UI by feature
  widgets/               shared UI (cards, list states, paginated list, deal cards)
test/widget_test.dart    model parsing tests
test/tools_test.dart     tools / home fares parsing tests
android/app/src/main/AndroidManifest.xml
```

## Free travel tools

The **Tools** tab (`/tools`, between Planner and Trips) lists all tools from `GET /tools`,
grouped by `meta.groups`, with group chips and a search box. `/tools/:slug` loads
`GET /tools/{slug}` and renders by `kind`:

| kind | In the app |
|---|---|
| `partner` | Form from `fields` → `POST /tools/{slug}/partners` → partner links + sponsored |
| `search`, `packages` | Form → existing search results screen (`/search/results`, category = `search_category`) |
| `calculator` | Native UI per `engine`: `currency`, `budget`, `split`, `packing`, `cab_fare` |
| `data` | Filters → `GET /tools/{slug}/data`; "No verified entries yet" + official sources when empty |
| `alerts` | Sign-in, list/create/delete `/tools/price-alerts`; partner links while `live_ready` is false |
| `planner` / `organizer` | Opens the Planner tab / Trips |
| `photo` | Opens `web_url` in the browser (the photo never leaves the device) |
| `concierge` | Form → `POST /tools/concierge` → reference number |

Every tool shows its quick answer, how-to steps, FAQs, official sources (opened in the browser),
disclaimer and related tools. Cab fares and budgets are labelled "Estimate"; exchange rates show
source and date and are marked as reference rates. Code: `lib/models/tool.dart`,
`lib/repositories/tools_repository.dart`, `lib/screens/tools/`.

Home adds "Fares right now" (`GET /home/fares`, cached fares labelled "Recent fare"), an
exchange-rate card (`fx`, shown as `1 USD = ₹x` by inverting the INR-based rates) and a preview
grid of popular tools.

## Behaviour required by the API contract

- Every `go_url` / `click_url` (and every other outbound link) opens with
  `LaunchMode.externalApplication`; there is no WebView in the app.
- Cashback is shown only when `cashback_eligible` is `true`; otherwise the UI says
  "No cashback on this option".
- The search `meta.disclaimer` and the planner `disclaimer` are shown exactly as returned.
- Sponsored listings always show their `label`.
- Costs from the planner are labelled "Estimated".
- No payments happen in the app. "Partner with us" opens `links.partner_apply` in the browser;
  KYC is completed on the website (`https://trivcash.com/dashboard/kyc`).
- A 401 on an authenticated request clears the stored token and sends the user to login.
- Error screens show the API `request_id` so users can quote it to support.
