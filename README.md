# Stargazer

A desktop app for exploring NASA's open APIs: the Astronomy Picture of the Day and NASA's Image and Video Library, in native windows on macOS and Linux.

Stargazer is written in PHP on the [Venusian](https://venusian.projectsaturnstudios.com/docs) framework. It draws with AppKit or Raven on macOS, and with GTK 4, Qt 6 or Raven on Linux, and plays video and audio on each of them.

## What's inside

| Page | NASA source | What you get |
| --- | --- | --- |
| Discover | APOD | The newest day's story up front; open it to read it, see the picture in HD and zoom in, or play the day's video |
| Picture of the Day | APOD | Browse the archive by date or by a range of dates, and open any day as a story |
| Search | NASA Image and Video Library | Search NASA's photo, video and audio archive; open a result to zoom into it or play it, favorite it, save it, or download the original |
| My Library | | What you favorited and saved, kept on disk, so it opens with no connection |

Settings holds your time zone, your NASA API key, and the open source credits. With no connection, an offline page stands in for the pages that need NASA.

## NASA API key

With no key of its own, Stargazer runs in demo mode on NASA's shared `DEMO_KEY`, which allows only a few requests an hour. Sign up for a free key at [api.nasa.gov](https://api.nasa.gov/) and save it under Settings, NASA API Key. Stargazer sends it to api.nasa.gov with each request, and nowhere else.

## Run from source

Stargazer 0.11 resolves the Venusian and Jovian packages from checkouts beside it (`composer.json`'s path repositories: `../../venusian/*`, `../../jovian/*` and `../../projectsaturnstudios/venusian-stargazer`). You need PHP 8.4 or newer, Composer, and the PHP extension of the toolkit you run (`appkit`, `gtk`, `qt` or `raven`); video and audio on GTK and on Raven under Linux also need `gstreamer`.

Pick the toolkit with its env file in `env/` (`macos-appkit.env`, `macos-raven.env`, `linux-gtk.env`, `linux-qt.env` or `linux-raven.env`), then set up and start:

```bash
cp env/macos-appkit.env .env
composer run setup
php computer migrate
php stargazer
```

`composer run setup` installs the dependencies, generates `APP_KEY` in your `.env`, and creates the SQLite database that `php computer migrate` fills.

## Tests

```bash
composer test
```

## License

Stargazer is free software: you can redistribute it and modify it under the terms of the [GNU General Public License v3.0](LICENSE). Anyone who distributes Stargazer, modified or not, must give recipients the complete source under the same license.

[LICENSE-EXCEPTION](LICENSE-EXCEPTION) adds a permission under GPL section 7 that lets Stargazer be shipped compiled together with the PHP runtime and its extensions.

Stargazer uses NASA's public APIs and imagery. It is not affiliated with or endorsed by NASA.

Made by Project Saturn Studios, LLC.
