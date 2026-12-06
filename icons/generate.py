#!/usr/bin/env python3
"""Erzeugt das Nextcloud-Theme "neutron": Dateityp-Icons, App-Icons, Menü-Icons
und CSS für die Bedien-Icons. Aufruf: python3 generate.py <lucide-ordner> <ausgabe-ordner>"""
import os, re, sys, urllib.parse

LUCIDE, OUT = sys.argv[1], sys.argv[2]


def inner(name):
    """Inhalt (Pfade, Kreise …) eines Lucide-Icons ohne <svg>-Hülle."""
    s = open(os.path.join(LUCIDE, name + ".svg"), encoding="utf-8").read()
    m = re.search(r"<svg[^>]*>(.*)</svg>", s, re.S)
    return re.sub(r"\s+", " ", m.group(1)).strip()


def write(rel, svg):
    p = os.path.join(OUT, rel)
    os.makedirs(os.path.dirname(p), exist_ok=True)
    with open(p, "w", encoding="utf-8") as f:
        f.write(svg)


def line_icon(name, color, sw=1.75):
    """Reines Linien-Icon im Lucide-Stil (24er Raster)."""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" '
            f'fill="none" stroke="{color}" stroke-width="{sw}" stroke-linecap="round" '
            f'stroke-linejoin="round">{inner(name)}</svg>\n')


def glyph(name, cx, cy, size, sw_px=1.6, color="#fff"):
    """Lucide-Glyph zentriert bei (cx, cy) in Pixelgröße `size` (32er Raster)."""
    k = size / 24
    return (f'<g transform="translate({cx - size / 2:.2f} {cy - size / 2:.2f}) scale({k:.4f})" '
            f'fill="none" stroke="{color}" stroke-width="{sw_px / k:.2f}" '
            f'stroke-linecap="round" stroke-linejoin="round">{inner(name)}</g>')


# ---------- Dateityp-Icons ----------
PAGE = "M9.5 2h11.2L28 9.3V26a4 4 0 0 1-4 4H9.5a4 4 0 0 1-4-4V6a4 4 0 0 1 4-4z"
FOLD = "M20.7 2v4.8a2.5 2.5 0 0 0 2.5 2.5H28z"


def page_icon(color, gname):
    g = glyph(gname, 16.75, 18.5, 12.5) if gname else ""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32">'
            f'<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1">'
            f'<stop offset="0" stop-color="#fff" stop-opacity=".18"/>'
            f'<stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient></defs>'
            f'<path d="{PAGE}" fill="{color}"/><path d="{PAGE}" fill="url(#g)"/>'
            f'<path d="{FOLD}" fill="#fff" fill-opacity=".38"/>{g}</svg>\n')


def folder_icon(gname=None, light=False):
    back, f1, f2 = ("#b9a8ff", "#d6cdff", "#c3b5ff") if light else ("#5b38f0", "#9b82ff", "#7b5cff")
    g = glyph(gname, 16, 19, 10.5, 1.7) if gname else ""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32">'
            f'<defs><linearGradient id="f" x1="0" y1="0" x2="0" y2="1">'
            f'<stop offset="0" stop-color="{f1}"/><stop offset="1" stop-color="{f2}"/></linearGradient></defs>'
            f'<path d="M3 8a3 3 0 0 1 3-3h6.2a2 2 0 0 1 1.4.6L16 8h10a3 3 0 0 1 3 3v13a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3z" fill="{back}"/>'
            f'<path d="M3 13a3 3 0 0 1 3-3h20a3 3 0 0 1 3 3v11a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3z" fill="url(#f)"/>'
            f'{g}</svg>\n')


FILETYPES = {
    "application-pdf": ("#e5484d", "scroll-text"),
    "x-office-document": ("#3e7bfa", "align-left"),
    "x-office-spreadsheet": ("#2fa46a", "table-2"),
    "x-office-presentation": ("#f08a24", "presentation"),
    "x-office-drawing": ("#f59e0b", "pen-tool"),
    "x-office-form": ("#7c3aed", "clipboard-list"),
    "x-office-form-template": ("#7c3aed", "clipboard-list"),
    "image": ("#8a6eff", "image"),
    "video": ("#d6409f", "play"),
    "audio": ("#0ea5a5", "music"),
    "text": ("#6b7280", "align-left"),
    "text-code": ("#475569", "code"),
    "text-calendar": ("#f43f5e", "calendar"),
    "text-vcard": ("#0ea5e9", "contact"),
    "font": ("#6366f1", "type"),
    "package-x-generic": ("#a16207", "archive"),
    "application": ("#64748b", "app-window"),
    "file": ("#94a3b8", None),
    "link": ("#3e7bfa", "link"),
    "location": ("#22a06b", "map-pin"),
    "mindmap": ("#8b5cf6", "network"),
    "whiteboard": ("#f59e0b", "shapes"),
}
for name, (color, g) in FILETYPES.items():
    write(f"core/img/filetypes/{name}.svg", page_icon(color, g))

FOLDERS = {
    "folder": None, "folder-shared": "users", "folder-public": "link",
    "folder-external": "hard-drive", "folder-encrypted": "lock",
    "folder-starred": "star",
}
for name, g in FOLDERS.items():
    write(f"core/img/filetypes/{name}.svg", folder_icon(g))
write("core/img/filetypes/folder-drag-accept.svg", folder_icon("plus", light=True))

# ---------- App-Icons (Kopfzeile weiß, -dark schwarz) ----------
APPS = {
    "apps/dashboard/img/dashboard": "layout-dashboard",
    "apps/files/img/app": "folder",
    "apps/office/img/app": "file-text",
    "apps/photos/img/photos": "image",
    "apps/mail/img/mail": "mail",
    "apps/calendar/img/calendar": "calendar",
    "apps/contacts/img/app": "contact",
    "apps/spreed/img/app": "messages-square",
    "apps/circles/img/circles": "users",
    "apps/activity/img/activity": "activity",
    "apps/integration_immich/img/app": "aperture",
    "apps/photos/img/app": "image",
    "apps/user_status/img/app": "circle-user",
    "apps/deck/img/deck": "square-kanban",
    "apps/notes/img/notes": "notebook-pen",
    "apps/tasks/img/tasks": "list-checks",
    "apps/fulltextsearch/img/fulltextsearch": "search",
}
for base, icon in APPS.items():
    write(base + ".svg", line_icon(icon, "#fff"))
    write(base + "-dark.svg", line_icon(icon, "#222"))

# ---------- Menü-Icons (dunkel, werden im Dunkelmodus von Nextcloud invertiert) ----------
MENU = {
    "core/img/actions/add.svg": "plus",
    "apps/settings/img/personal.svg": "user",
    "apps/settings/img/admin.svg": "settings",
    "apps/settings/img/users.svg": "users",
    "apps/settings/img/help.svg": "life-buoy",
    "apps/firstrunwizard/img/info.svg": "info",
    "apps/appstore/img/app-dark.svg": "blocks",
    "apps/theming/img/accessibility-dark.svg": "accessibility",
    "core/img/actions/logout.svg": "log-out",
    # Seitenleiste der Einstellungen – Persönlich
    "core/img/actions/user.svg": "user",
    "core/img/actions/timezone.svg": "languages",
    "apps/settings/img/password.svg": "lock",
    "apps/notifications/img/notifications-dark.svg": "bell",
    "core/img/clients/phone.svg": "smartphone",
    "core/img/actions/share.svg": "share-2",
    "apps/dav/img/schedule.svg": "calendar-clock",
    "apps/workflowengine/img/app-dark.svg": "workflow",
    "apps/privacy/img/app-dark.svg": "shield",
    "apps/richdocuments/img/app-dark.svg": "file-text",
    # Seitenleiste der Einstellungen – Administration
    "apps/settings/img/library_add_check.svg": "sliders-horizontal",
    "apps/support/img/section.svg": "life-buoy",
    "core/img/actions/settings-dark.svg": "settings",
    "core/img/actions/password.svg": "lock",
    "apps/theming/img/app-dark.svg": "palette",
    "apps/settings/img/ai.svg": "sparkles",
    "core/img/places/contacts.svg": "contact",
    "apps/app_api/img/app-dark.svg": "plug",
    "core/img/actions/user-admin.svg": "user-cog",
    "apps/survey_client/img/app-dark.svg": "chart-pie",
    "apps/logreader/img/app-dark.svg": "scroll-text",
    "apps/serverinfo/img/app-dark.svg": "server",
    # Aktivitäts-App
    "apps/activity/img/focused-filter.svg": "focus",
    "core/img/actions/checkmark.svg": "check",
    "core/img/places/calendar.svg": "calendar",
    # vom Prüf-Skript gefunden (Einstellungsabschnitte)
    "apps/activity/img/notifications-dark.svg": "bell",
    "core/img/apps/circles.svg": "users",
    "core/img/apps/richdocuments.svg": "file-text",
    "apps/dav/img/calendar.svg": "calendar",
}
for rel, icon in MENU.items():
    write(rel, line_icon(icon, "#222"))

# ---------- Einzelne helle Icons (Original ist weiß) ----------
WHITE = {
    "apps/settings/img/settings.svg": "settings",
}
for rel, icon in WHITE.items():
    write(rel, line_icon(icon, "#fff"))

# ---------- CSS für Bedien-Icons (Material Design -> Lucide) ----------
MDI = {
    "close": "x", "magnify": "search", "plus": "plus", "dots-horizontal": "ellipsis",
    "dots-vertical": "ellipsis-vertical", "dots-grid": "grip", "cog": "settings",
    "cog-outline": "settings", "chevron-down": "chevron-down", "chevron-right": "chevron-right",
    "chevron-left": "chevron-left", "chevron-up": "chevron-up", "folder": "folder",
    "folder-outline": "folder", "dock-left": "panel-left", "pencil": "pencil",
    "pencil-outline": "pencil", "trash-can-outline": "trash-2", "tray-arrow-down": "download",
    "tray-arrow-up": "upload", "open-in-new": "external-link", "content-copy": "copy",
    "link": "link", "star-outline": "star", "favorite": "star", "email-outline": "mail",
    "phone-outline": "phone", "map-marker-outline": "map-pin", "comment-outline": "message-square",
    "paperclip": "paperclip", "account-multiple-outline": "users", "account-multiple": "users",
    "account-group-outline": "users", "account-outline": "user", "check": "check",
    "view-grid-outline": "layout-grid", "view-module": "layout-grid", "image": "image",
    "image-multiple-outline": "images", "folder-multiple-image": "images", "camera-outline": "camera",
    "video-outline": "video", "calendar-today-outline": "calendar", "calendar-range": "calendar-range",
    "tag-outline": "tag", "share-variant-outline": "share-2", "map-outline": "map", "play": "play",
    "chart-pie-outline": "chart-pie", "qrcode-scan": "scan-qr-code", "book-account-outline": "book-user",
    "timelapse": "timer", "arrow-u-left-top": "undo-2", "arrow-u-right-top": "redo-2",
    "emoticon-outline": "smile", "table": "table", "code-brackets": "code",
    "format-list-bulleted": "list", "format-bold": "bold", "format-italic": "italic",
    "format-underline": "underline", "format-strikethrough": "strikethrough",
    # --- Ergänzung: überall ---
    "bell": "bell", "bell-outline": "bell", "help-circle": "circle-help",
    "information": "info", "information-outline": "info", "alert": "triangle-alert",
    "eye": "eye", "arrow-up": "arrow-up", "arrow-down": "arrow-down",
    "undo": "undo", "undo-variant": "undo", "web": "globe",
    # Dateien / Texteditor
    "format-size": "a-large-small", "format-color-highlight": "highlighter",
    # Aktivität, Kalender, Kontakte
    "chart-box-outline": "chart-column", "poll": "chart-no-axes-column",
    "playlist-check": "list-checks", "cake-variant-outline": "cake",
    "badge-account-horizontal-outline": "id-card",
    # Fotos
    "account-box-multiple-outline": "square-user", "plus-box-multiple-outline": "copy-plus",
    "package-variant": "package",
    # Immich
    "image-frame": "frame", "image-outline": "image", "play-circle-outline": "circle-play",
    "heart-outline": "heart", "archive-outline": "archive", "lock-outline": "lock",
    "view-gallery-outline": "gallery-horizontal-end", "face-woman-shimmer-outline": "scan-face",
    "telescope": "telescope", "view-grid": "layout-grid", "view-quilt": "layout-panel-left",
    # Einstellungen
    "minus-box": "square-minus", "palette-outline": "palette",
    "app-api": "plug", "unfold-less-horizontal": "chevrons-down-up", "connection": "cable",
    "domain": "building-2", "cloud-circle-outline": "cloud", "school-outline": "graduation-cap",
    "crowd": "users-round", "minus-circle-outline": "circle-minus",
    "sort": "arrow-up-down", "sort-descending": "arrow-down-wide-narrow",
    "file-document-plus-outline": "file-plus",
    # System-Info
    "monitor": "monitor", "database": "database", "update": "refresh-cw", "gauge": "gauge",
    "chip": "cpu", "memory": "memory-stick", "harddisk": "hard-drive", "lan": "network",
    "account-group": "users", "thermometer": "thermometer", "language-php": "file-code",
    "flash": "zap",
}


# Vollständige Zuordnung aller im App-Code verwendeten Icons (mdi-map.json).
# Handgepflegte Einträge oben haben Vorrang. Checkboxen, Optionsfelder und
# der Lade-Kreisel bleiben bewusst im Original.
import json as _json
_MAP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "mdi-map.json")
if os.path.exists(_MAP):
    for _k, _v in _json.load(open(_MAP, encoding="utf-8")).items():
        MDI.setdefault(_k, _v)


# Gefüllte Material-Varianten, deren Füllung einen Zustand zeigt (Favorit, Gefällt mir,
# Status-Punkt). Ihre Lucide-Gegenstücke werden gefüllt statt nur umrandet gezeichnet.
FILLED = {"star", "favorite", "heart", "circle", "pin", "bookmark", "flag"}


def mask_url(icon, filled=False):
    fill = "#000" if filled else "none"
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="{fill}" stroke="#000" '
           f'stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">{inner(icon)}</svg>')
    return "url(\"data:image/svg+xml," + urllib.parse.quote(svg, safe=" =:/'.,-") + "\")"


sel = ", ".join(f".material-design-icon.{m}-icon > svg" for m in MDI)
sel_path = ", ".join(f".material-design-icon.{m}-icon > svg > path" for m in MDI)
css = ["/* Neutron-Theme: Material-Design-Bedien-Icons durch Lucide (ISC) ersetzt */",
       f"{sel} {{ background-color: currentColor; -webkit-mask: var(--pn-i) center / 100% 100% no-repeat !important; "
       f"mask: var(--pn-i) center / 100% 100% no-repeat !important; }}",
       f"{sel_path} {{ fill: transparent !important; }}"]
for mdi, icon in MDI.items():
    css.append(f".material-design-icon.{mdi}-icon {{ --pn-i: {mask_url(icon, mdi in FILLED)}; }}")
css.append("/* App-Menü: Office-Schnellaktionen mit den Neutron-Dateityp-Icons */")
for action, ftype in {"documents": "x-office-document", "spreadsheets": "x-office-spreadsheet",
                      "presentations": "x-office-presentation", "drawings": "x-office-drawing"}.items():
    color = FILETYPES[ftype][0]
    css.append(f'.app-menu-actions a[href$="/apps/office/{action}"] .app-action-icon__img {{ '
               f'background-image: url(../img/filetypes/{ftype}.svg) !important; '
               f'background-size: contain !important; background-position: center !important; '
               f'background-repeat: no-repeat !important; }}')
    # „+“-Kreis in der Farbe des jeweiligen Dateityps, mit feinem Rand zur Trennung
    css.append(f'.app-menu-actions a[href$="/apps/office/{action}"] .app-action-icon__indicator {{ '
               f'background-color: {color} !important; '
               f'box-shadow: 0 0 0 2px var(--pn-panel, var(--color-main-background)) !important; }}')
css.append("/* Ordner in Dateiliste, Raster und „Empfohlen“: gefüllter Ordner in der Primärfarbe der Instanz */")
FOLDER_SEL = (".files-list__row-icon .material-design-icon.folder-icon > svg, "
              ".recommendation .material-design-icon.folder-icon > svg")
css.append(f"{FOLDER_SEL} {{ -webkit-mask: url(../img/filetypes/folder.svg) center / contain no-repeat !important; "
           "mask: url(../img/filetypes/folder.svg) center / contain no-repeat !important; "
           "background: linear-gradient(180deg, color-mix(in srgb, var(--color-primary-element) 70%, #fff), "
           "var(--color-primary-element)) !important; }")
css.append(f"{FOLDER_SEL.replace(', ', ' > path, ')} > path {{ fill: transparent !important; }}")
# Bei Neutron-Violett: das zweifarbige Original-Ordner-Icon (build-app.py -> neutron-violet.css)
css.append("/* @violett-start */")
css.append(f"{FOLDER_SEL} {{ -webkit-mask: none !important; mask: none !important; "
           "background: url(../img/filetypes/folder.svg) center / contain no-repeat !important; }")
css.append("/* @violett-ende */")
# Textdateien: Nextclouds Vorschau ist eine fast leere weiße Seite (grell im Dunkelmodus) -> Neutron-Text-Icon
TEXT_EXT = [".md", ".markdown", ".txt", ".log"]
rows = ", ".join(f'.files-list__row[data-cy-files-list-row-name$="{e}" i] .files-list__row-icon-preview' for e in TEXT_EXT)
recs = ", ".join(f'.recommendation[title$="{e}" i] .thumbnail' for e in TEXT_EXT)
css.append("/* Textdateien: Neutron-Text-Icon statt weißer Text-Vorschau */")
css.append(f"{rows} {{ content: url(../img/filetypes/text.svg); object-fit: contain !important; "
           "background: transparent !important; }")
css.append(f"{recs} {{ background-image: url(../img/filetypes/text.svg) !important; background-size: contain !important; "
           "background-position: center !important; background-repeat: no-repeat !important; background-color: transparent !important; }")
write("core/css/server.css", "\n".join(css) + "\n")

# ---------- Feste Zusatzdateien (Manifest, App-Icons, Vorlagen) ----------
import shutil
EXTRA = os.path.join(os.path.dirname(os.path.abspath(__file__)), "extra")
if os.path.isdir(EXTRA):
    shutil.copytree(EXTRA, OUT, dirs_exist_ok=True)

print("fertig:", sum(len(f) for _, _, f in os.walk(OUT)), "Dateien")
