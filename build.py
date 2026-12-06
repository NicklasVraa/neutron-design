#!/usr/bin/env python3
"""Builds the Nextcloud app "neutron_theme" (Neutron Design).

Sources: app/ (PHP, templates, JS, l10n), design/neutron.css, icons/ (generator + Lucide/MDI data).
Result:  build/neutron_theme/ and build/neutron_theme.tar.gz
Usage:   python3 build.py
"""
import base64, os, re, shutil, subprocess, sys, tarfile

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = HERE
SRC = os.path.join(HERE, "app")
CSS_SRC = os.path.join(HERE, "design", "neutron.css")
PALETTES = os.path.join(HERE, "design", "palettes")
GEN = os.path.join(HERE, "icons")
BUILD = os.path.join(HERE, "build")
THEME = os.path.join(BUILD, "_icons")
APP = os.path.join(BUILD, "neutron_theme")
# Platzhalter für den Web-Pfad von img/ – setzt die App zur Laufzeit ein
# (ImagesCssController), weil Apps in /apps, /custom_apps oder anderswo liegen können.
IMG_WEB = "__NEUTRON_IMG__"
# Teile, die nur bei Neutron-Violett als Primärfarbe gelten, stehen zwischen diesen
# Markierungen und landen in css/neutron-violet.css (siehe E1 in plan-appstore.md).
VIOLET = re.compile(r"/\* @violett-start \*/(.*?)/\* @violett-ende \*/", re.S)
violet_parts = [open(os.path.join(PALETTES, "violet.css"), encoding="utf-8").read().strip()]


def split_violet(text):
    violet_parts.extend(m.strip() for m in VIOLET.findall(text))
    return VIOLET.sub("", text)


def out(rel):
    p = os.path.join(APP, rel)
    os.makedirs(os.path.dirname(p), exist_ok=True)
    return p


shutil.rmtree(BUILD, ignore_errors=True)
shutil.copytree(SRC, APP)

# ---------- Icons erzeugen (Lucide -> Neutron-Icons und Icon-CSS) ----------
subprocess.run([sys.executable, os.path.join(GEN, "generate.py"), os.path.join(GEN, "vendor", "lucide-0.460.0", "icons"), THEME],
               check=True, stdout=subprocess.DEVNULL)

# ---------- Grund-Design: Schrift als eigene Datei ----------
css = open(CSS_SRC, encoding="utf-8").read()
m = re.search(r'url\("data:font/woff2;base64,([A-Za-z0-9+/=]+)"\)', css)
if not m:
    raise SystemExit("eingebettete Inter-Schrift nicht gefunden")
with open(out("fonts/inter.woff2"), "wb") as f:
    f.write(base64.b64decode(m.group(1)))
css = css[:m.start()] + 'url("../fonts/inter.woff2")' + css[m.end():]
css = css.replace(', eingebettet ----------', ' ----------', 1)
css = css.replace('   Für die App "Custom CSS" (theming_customcss)\n', '   Teil der App "Neutron-Design" (neutron_theme)\n', 1)
css = split_violet(css)
with open(out("css/neutron.css"), "w", encoding="utf-8") as f:
    f.write(open(os.path.join(PALETTES, "default.css"), encoding="utf-8").read() + "\n" + css)

# Optional palettes are colour definitions only; no layout or icon rules.
for filename in sorted(os.listdir(PALETTES)):
    if filename.endswith(".css") and filename not in ("default.css", "violet.css"):
        shutil.copyfile(os.path.join(PALETTES, filename), out("css/neutron-palette-" + filename))

# ---------- Icon-CSS ----------
icons = open(os.path.join(THEME, "core/css/server.css"), encoding="utf-8").read()
icons = icons.replace("url(../img/", "url(../img/core/")
icons = split_violet(icons)
with open(out("css/neutron-icons.css"), "w", encoding="utf-8") as f:
    f.write(icons)

# ---------- Bilder ----------
shutil.copytree(os.path.join(THEME, "core/img"), os.path.join(APP, "img/core"))
for app in sorted(os.listdir(os.path.join(THEME, "apps"))):
    src = os.path.join(THEME, "apps", app, "img")
    if os.path.isdir(src):
        shutil.copytree(src, os.path.join(APP, "img/apps", app))
# Nicht Teil der App (Branding/Einstellungen der jeweiligen Instanz):
# Willkommensdatei (skeleton) und Neutron-App-Icons bleiben im privaten Paket.
for fn in ("manifest.json", "neutron-app-192.png", "neutron-app-512.png"):
    p = os.path.join(APP, "img/core", fn)
    if os.path.exists(p):
        os.remove(p)

# ---------- Bild-Ersetzung per CSS ----------
# Nextcloud 35 bindet Icons auf zwei Arten ein:
#   <img src=".../apps/<app>/img/<datei>">              (Einstellungen, Konto-Menü)
#   style="--app-icon-url: url(.../apps/<app>/img/…)"   (App-Menü in der Kopfzeile)
# Für jedes Neutron-Bild gibt es eine Regel pro Art. Die Pfadangabe beginnt mit
# "/img/" bzw. "apps/", damit "app.svg" nicht zu "app-dark.svg" passt.
rules = ["/* Neutron-Design: Nextcloud-Bilder durch Neutron-Bilder ersetzen (erzeugt von build-app.py) */"]
violet_rules = []
for base, _, files in sorted(os.walk(os.path.join(APP, "img"))):
    for fn in sorted(files):
        if not fn.endswith(".svg"):
            continue
        rel = os.path.relpath(os.path.join(base, fn), os.path.join(APP, "img")).replace(os.sep, "/")
        part = rel.split("/")
        if len(part) == 1:                         # eigenes App-Symbol (img/app.svg), kein Ersatz
            continue
        if part[0] == "core":                      # core/<ordner>/<datei>
            nc = "/core/img/" + "/".join(part[1:])
        else:                                      # apps/<app>/<datei>
            nc = f"apps/{part[1]}/img/" + "/".join(part[2:])
        url = f"url(../img/{rel})"
        # In einer CSS-Variablen wird url() dort aufgelöst, wo Nextcloud sie
        # verwendet, nicht hier. Daher dort der Web-Pfad der App (zur Laufzeit gesetzt).
        abs_url = f"url({IMG_WEB}/{rel})"
        target = violet_rules if "/filetypes/folder" in nc else rules   # violette Ordner nur bei Violett
        target.append(f'img[src*="{nc}"] {{ content: {abs_url}; }}')
        target.append(f"[style*='{nc}\"'], [style*='{nc}?'] {{ --app-icon-url: {abs_url} !important; }}")
# neutron-images.css und neutron-violet.css werden über eine Route ausgeliefert,
# die __NEUTRON_IMG__ durch den echten Pfad ersetzt (ImagesCssController).
with open(out("css/neutron-images.css"), "w", encoding="utf-8") as f:
    f.write("\n".join(rules) + "\n")
violet_css = ["/* Neutron-Design: abgestimmte Violett-Palette – nur geladen, wenn die Primärfarbe #6D4AFF ist */"]
violet_css += [p.replace("url(../img/", f"url({IMG_WEB}/") for p in violet_parts] + violet_rules
with open(out("css/neutron-violet.css"), "w", encoding="utf-8") as f:
    f.write("\n".join(violet_css) + "\n")

# ---------- JS: Dateityp-Liste einsetzen ----------
ftypes = sorted(fn[:-4] for fn in os.listdir(os.path.join(APP, "img/core/filetypes")) if fn.endswith(".svg"))
js = open(os.path.join(SRC, "js/neutron.src.js"), encoding="utf-8").read()
js = js.replace("__FILETYPES__", "[" + ", ".join(f"'{t}'" for t in ftypes) + "]")
with open(out("js/neutron.js"), "w", encoding="utf-8") as f:
    f.write(js)
os.remove(os.path.join(APP, "js/neutron.src.js"))

# Manifest: erzeugt die App zur Laufzeit aus Name und Farbe der Instanz (ManifestController).
import json

shutil.rmtree(THEME)

# ---------- Daten für die Selbstheilung (siehe plan-selbstheilung.md) ----------
# mdi-lucide.json: {mdi: [lucide, stufe]} für alle MDI-Icons (vorausberechnet von match.py)
# lucide.json:     {lucide: innerer SVG-Inhalt} für alle Lucide-Icons, ohne Hülle
subprocess.run([sys.executable, os.path.join(GEN, "match.py")], check=True, stdout=subprocess.DEVNULL)
table = json.load(open(os.path.join(GEN, "mdi-lucide.json"), encoding="utf-8"))
with open(out("data/mdi-lucide.json"), "w", encoding="utf-8") as f:
    json.dump({k: v[:2] for k, v in table.items()}, f, separators=(",", ":"), sort_keys=True)
LUCIDE_ICONS = os.path.join(GEN, "vendor", "lucide-0.460.0", "icons")
inner_svg = {}
for fn in sorted(os.listdir(LUCIDE_ICONS)):
    if fn.endswith(".svg"):
        s = open(os.path.join(LUCIDE_ICONS, fn), encoding="utf-8").read()
        m = re.search(r"<svg[^>]*>(.*)</svg>", s, re.S)
        inner_svg[fn[:-4]] = re.sub(r"\s+", " ", m.group(1)).strip()
with open(out("data/lucide.json"), "w", encoding="utf-8") as f:
    json.dump(inner_svg, f, separators=(",", ":"), sort_keys=True)

# ---------- Übersetzungen: l10n/<sprache>.json -> zusätzlich .js für die Oberfläche ----------
for fn in sorted(os.listdir(os.path.join(APP, "l10n"))):
    if fn.endswith(".json"):
        d = json.load(open(os.path.join(APP, "l10n", fn), encoding="utf-8"))
        with open(os.path.join(APP, "l10n", fn[:-5] + ".js"), "w", encoding="utf-8") as f:
            f.write('OC.L10N.register(\n    "neutron_theme",\n    ' + json.dumps(d["translations"], ensure_ascii=False, indent=1)
                    + ',\n' + json.dumps(d["pluralForm"]) + ');\n')

# ---------- Paket ----------
def clean(ti):
    ti.uid = ti.gid = 0
    ti.uname = ti.gname = "root"
    return None if os.path.basename(ti.name).startswith((".", "._")) else ti

with tarfile.open(os.path.join(BUILD, "neutron_theme.tar.gz"), "w:gz") as t:
    t.add(APP, arcname="neutron_theme", filter=clean)

n = sum(len(f) for _, _, f in os.walk(APP))
size = os.path.getsize(os.path.join(BUILD, "neutron_theme.tar.gz"))
print(f"fertig: {n} Dateien, Paket {size // 1024} KB -> {os.path.relpath(BUILD, ROOT)}/neutron_theme.tar.gz")
