# Stargazer

A desktop app for looking at what NASA sees today: the picture of the day, the weather coming off the Sun, what is happening on Earth, and the dips in starlight that may be planets nobody has confirmed yet.

![Other Worlds in Stargazer: a planet crossing its star, over the light the TESS telescope recorded](art/screenshots/other-worlds.png)

Stargazer is written in PHP. It is not a web page in a window: the buttons, lists and text fields are your desktop's own, through AppKit on macOS and GTK 4 or Qt 6 on Linux. It is built on [VenusianPHP](https://github.com/VenusianPHP/framework) and its desktop toolkit, [Topside](https://github.com/VenusianPHP/topside).

## What's inside

| Page | What you can do |
|---|---|
| **Discover** | Open the app on today's picture, the space weather report, and a star with something unexplained crossing it. |
| **APOD Archive** | Go back through the Astronomy Picture of the Day to June 1995. Go to a date, keep favorites, and read the story behind each one. |
| **Space Weather** | See whether anything from the Sun is headed for Earth, and what it would affect. Look back through past storms, follow an event to hear what came of it, or change an eruption's values in the simulator and play it out. |
| **Earth** | See the wildfires, storms, volcanoes and ice under way now, on the whole Earth as NASA's EPIC camera saw it. Open one for the satellite's picture of that place. |
| **Other Worlds** | Measure a planet yourself, from its star's light. See below. |
| **My Library** | Keep what you find, with your own notes. The search field looks through NASA's images, videos and audio. |

![The Earth page: natural events under way, marked on a picture of the whole Earth](art/screenshots/earth.png)

### Measure a planet

When a planet passes in front of its star, the star dims a little. NASA's TESS telescope records that light, and anyone may use it. In Other Worlds you:

1. Mark two dips, to find how often something crosses the star.
2. Shape the planet that would cast that shadow.
3. Compare your measurement with what astronomers published, or, if nobody has settled that star yet, say what you think it is.

Stargazer keeps your answer. When astronomers settle a star you measured, the app tells you how you did.

## Install

Packages are on the [Releases page](https://github.com/venusian-scrapyard-presents/stargazer/releases).

Stargazer works as soon as it opens, on NASA's shared `DEMO_KEY`. That key allows only a few requests an hour, and the space weather history and following are locked with it. Get a free key of your own at [api.nasa.gov](https://api.nasa.gov) and save it under **Settings → NASA API Key**.

## Run it from source

You need a **thread-safe (ZTS)** PHP, 8.4.27 or newer or 8.5.12 or newer, with `parallel` and [Composer](https://getcomposer.org). Stargazer does its heavy work and its larger drawings on threads. It also needs these extensions for your desktop:

| Build | Extensions | Composer file |
|---|---|---|
| macOS, AppKit | `appkit` `avkit` `mindbrix` `box3d` `posi` `kqueue` | `composer.json` |
| Linux, GTK 4 | `gtk` `blend2d` `gstreamer` `box3d` `posi` `epoll` | `composer.gtk-linux.json` |
| Linux, Qt 6 | `qt` `blend2d` `gstreamer` `box3d` `posi` `epoll` | `composer.qt-linux.json` |

They come from [php-io-extensions](https://github.com/php-io-extensions):

- **macOS:** from the [Homebrew tap](https://github.com/php-io-extensions/homebrew-tap), as in `brew install php-io-extensions/tap/php8.4-zts-appkit`. `mindbrix` installs with [PIE](https://github.com/php/pie): `pie install php-io-extensions/mindbrix`.
- **Debian and Ubuntu:** from the [APT repository](https://github.com/php-io-extensions/apt), as in `sudo apt install php8.4-zts-gtk`, which has a thread-safe PHP too.

Install them for the same PHP that will run the app. PHP's own `curl`, `mbstring`, `openssl`, `pdo_sqlite` and `posix` are needed too.

### macOS

```bash
git clone https://github.com/venusian-scrapyard-presents/stargazer.git
cd stargazer
composer setup
php stargazer
```

### Linux

Name the Composer file for your toolkit. This is GTK; for Qt, use `composer.qt-linux.json`.

```bash
git clone https://github.com/venusian-scrapyard-presents/stargazer.git
cd stargazer
COMPOSER=composer.gtk-linux.json composer setup
```

Then change these lines in `.env`, with `qt` in place of `gtk` for Qt:

```dotenv
UI_TOOLKITS_DEFAULT_LIBRARY=gtk
DEFAULT_WINDOWING_ENGINE=gtk
DEFAULT_PAINTING_ENGINE=blend2d
DEFAULT_IMAGES_ENGINE=blend2d
MEDIA_PLAYER=gstreamer
```

```bash
php stargazer
```

`composer setup` installs the packages, writes `.env` with a key for the app, and makes an empty SQLite database. Stargazer fills in its tables when it starts.

Start the app from your desktop session. Over SSH, Qt does not get your desktop's theme or icons.

## Tests

```bash
composer test
```

The tests open no window and ask nothing of NASA.

## Contributing

Bug reports, ideas and pull requests are welcome, and so is using AI to work on them. There is one rule about who opens the pull request: you do. [CONTRIBUTING.md](CONTRIBUTING.md) has the details.

## Where the data comes from

| Source | Used for |
|---|---|
| [Astronomy Picture of the Day](https://apod.nasa.gov) | Discover, APOD Archive |
| [DONKI](https://ccmc.gsfc.nasa.gov/tools/DONKI/) | Space Weather |
| [EONET](https://eonet.gsfc.nasa.gov), [EPIC](https://epic.gsfc.nasa.gov), [GIBS](https://nasa-gibs.github.io/gibs-api-docs/) | Earth |
| [NASA Exoplanet Archive](https://exoplanetarchive.ipac.caltech.edu), [MAST](https://mast.stsci.edu) | Other Worlds |
| [NASA Image and Video Library](https://images.nasa.gov) | Search, My Library |

Some pictures, many of the Astronomy Pictures of the Day among them, belong to the people who took them. Check the credit before you use one.

Stargazer is not affiliated with NASA or endorsed by it.

## License

Copyright (C) 2026 Angel Gonzalez

Stargazer is free software under the [GNU General Public License, version 3](LICENSE), with an [added permission](LICENSE-EXCEPTION) to pass it on combined with PHP and its extensions, as the packages are. Whoever passes it on, changed or not, passes the source on with it under the same terms.

The icons in `assets/` include some from [Lucide](https://lucide.dev), under [their own license](assets/LICENSE-lucide.txt).
