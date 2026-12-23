# dashboard

A simple dashboard, designed to be used as a "new tab" page.

A private, self-hosted new-tab dashboard: clock and greeting, daily Unsplash
background, weather, sunrise/sunset, world clocks, quick links, focus timer,
notes, ambient sounds and a daily quote. Inspired by Momentum; not affiliated
with it. Plain PHP and SQLite, no build step.

## Requirements

- PHP 8 (tested on 8.2) with `pdo_sqlite` and `curl`
- Apache or LiteSpeed (for `.htaccess`)
- **HTTPS**. Sign-in cookies use `SameSite=None`, which browsers only accept over HTTPS.

## Install

1. Upload the contents of `public/` to your web root.
2. Upload `private/` **outside** the web root. It holds the database and secret key.
3. If your folders are not named `public` and `private` side by side, change the
   `require_once` line at the top of each PHP file in the web root and `api/`,
   and `DASH_PUBLIC_DIR` in `private/config.php`.
4. Set `DASH_APP_NAME` in `private/config.php`.
5. Open the site and **create your account straight away**: until an account
   exists, the first visitor can claim it.
6. In Settings, add an [Unsplash access key](https://unsplash.com/developers)
   and choose a weather location.

For ambient sounds, add MP3s as described in `public/assets/sounds/README.txt`.

## Firefox new tab extension

In `extension/`, set your address in `newtab.html`, and your own ID and name in
`manifest.json`. Load it from `about:debugging` to try it, or submit it to
addons.mozilla.org as unlisted to get a signed `.xpi`.

## Security notes

- Framing is limited to the site itself and Firefox extensions
  (`DASH_FRAME_ANCESTORS`).
- Ten failed sign-ins from one address block it for 15 minutes. Behind a reverse
  proxy, make sure PHP sees the real client address.
- Changing the password signs out every other session and remembered device.

## Third-party services

- Weather and location search: [Open-Meteo](https://open-meteo.com/). Check its
  terms: the free service is for non-commercial use. The dashboard shows the
  attribution it asks for.
- Photos: [Unsplash API](https://unsplash.com/documentation), subject to its guidelines.
