# Neutron Design

A calm, modern look for all of Nextcloud: rounded shapes, the Inter typeface,
Lucide icons and smooth motion, in light and dark.

Neutron Design is a Nextcloud app (`neutron_theme`). It restyles the whole
interface – every app, the settings and the login page – while your logo, name and
primary colour stay yours (*Administration → Theming*).

![Neutron Design](screenshots/hero.jpg)

![Files in Neutron Design, light](screenshots/files-light.jpg)

| Dark | Calendar |
|---|---|
| ![Files, dark](screenshots/files-dark.jpg) | ![Calendar, dark](screenshots/calendar-dark.jpg) |

## Features

- **One look across all apps** – rounded panels, consistent spacing and navigation.
- **Your colour** – follows the instance's primary colour. Neutron violet
  (`#6D4AFF`) comes with finely tuned shades and can be set with one click.
- **Optional colour palettes** – choose Nord under *Administration → Theming →
  Neutron Design*. The default scheme follows the existing primary colour;
  Nord changes interface colours without modifying the instance's branding.
- **Light and dark** – follows each user's choice, including system setting and
  high contrast.
- **Inter typeface, bundled** – nothing is loaded from external servers.
- **Lucide icons** – interface, app, settings and file-type icons in one line-icon set.
- **Fills its own gaps** – icons of newly installed apps are matched to Lucide
  offline; uncertain matches are listed for review under *Administration → Theming*.
- **Calm motion** – soft transitions; none at all with *reduced motion*.
- **Installable** – the web app manifest covers the whole instance.
- **English and German** (informal and formal).

## Requirements

Nextcloud 35.

## Installation

From the Nextcloud App Store (once published), or manually:

```bash
python3 build.py
# copy build/neutron_theme into your Nextcloud's custom_apps/ (or apps/) folder
occ app:enable neutron_theme
```

## Building

```bash
python3 build.py
```

Requires Python 3. The build

1. generates the Neutron icons from Lucide (`icons/generate.py`),
2. pre-computes a Material Design → Lucide table for all MDI icons (`icons/match.py`),
3. assembles the app into `build/neutron_theme/` and `build/neutron_theme.tar.gz`.

| Path | Content |
|---|---|
| `app/` | App sources: PHP, templates, JavaScript, translations (`l10n/`) |
| `design/neutron.css` | Shared design (layout, semantic colour references, motion, Inter) |
| `design/palettes/` | Default colour roles, tuned violet shades and optional palettes |
| `icons/` | Icon generator, curated mappings (`mdi-map.json`), vocabulary (`synonyms.json`) |
| `icons/vendor/` | Lucide 0.460.0 (ISC) and Material Design Icons metadata 7.4.47 (Apache 2.0), build-time only |

After changing JavaScript or routes, raise `<version>` in `app/appinfo/info.xml`
and run `occ upgrade`; CSS changes are picked up automatically.

## Colour palettes

Shared component styles use `--pn-*` colour roles and Nextcloud's existing
colour variables. `design/palettes/default.css` provides the base values;
`violet.css` preserves the primary-colour-dependent violet treatment. Other
palette files are packaged automatically and loaded when selected in the
admin settings. Register a new palette in `Settings::PALETTES` and supply
light, dark and system-mode colour values only; do not duplicate component
selectors. Unspecified roles retain the base values.

Nord uses the [Nord palette](https://www.nordtheme.com/docs/colors-and-palettes/),
with darker light-mode accent and status shades for legibility. High-contrast
and forced-colours modes do not load Nord colours; they retain the existing
base treatment. Native branding and file-type icon colours remain unchanged.

## Commands

```bash
occ neutron:pruefen               # check icon coverage now
occ neutron:pruefen --test-luecke # simulate a gap (tests the notification)
```

## Contributing

Issues and pull requests are welcome. New icon mappings belong in
`icons/mdi-map.json` (curated) – please describe where the icon appears.

## Licence

AGPL-3.0-or-later, see [LICENSE](LICENSE).

Third-party: Lucide icons (ISC), Inter typeface (SIL Open Font License 1.1),
Material Design Icons metadata (Apache 2.0, build-time only). See [NOTICE.md](NOTICE.md).
