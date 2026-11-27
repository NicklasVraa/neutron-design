#!/usr/bin/env python3
"""Ordnet jedem Material-Design-Icon (MDI) ein Lucide-Icon zu – vorausberechnet.

Aufruf:
  python3 match.py              -> mdi-lucide.json + match-report.md
  python3 match.py --test       -> nur Qualitätstest gegen die kuratierten Paare

Stufen:
  kuratiert       aus generate.py (MDI) und mdi-map.json
  sicher          gleicher Name / Wortschatz-Treffer für den ganzen Namen,
                  ggf. nach Entfernen reiner Stil-Zusätze (-outline, -variant …)
  wahrscheinlich  Teile weggelassen, MDI-Alias oder Lucide-Schlagwort
  keine           nichts Passendes – Original bleibt
"""
import ast, json, os, random, re, sys

HERE = os.path.dirname(os.path.abspath(__file__))
VENDOR = os.path.join(HERE, "vendor")
LUCIDE_DIR = os.path.join(VENDOR, "lucide-0.460.0")
MDI_META = os.path.join(VENDOR, "mdi-7.4.47", "meta.json")

# Reine Stil-Zusätze: ändern das Motiv nicht
STYLE = ["outline", "variant", "sharp", "rounded"]
# Form-Zusätze: MDI hängt sie an, Lucide stellt sie voran (play-circle -> circle-play)
SHAPE = {"circle": "circle", "box": "square", "square": "square"}
# Zusätze am Ende: MDI-Wort -> mögliche Lucide-Endungen (in dieser Reihenfolge probieren)
MODS = {
    "off": ["off", "x"], "remove": ["x", "minus"], "minus": ["minus"], "plus": ["plus"],
    "add": ["plus"], "check": ["check"], "alert": ["warning", "alert"], "edit": ["pen", "pen-line"],
    "upload": ["up"], "download": ["down"], "question": ["search"], "search": ["search"],
    "magnify": ["search"], "lock": ["lock"], "cog": ["cog"], "settings": ["cog"], "clock": ["clock"],
    "heart": ["heart"], "star": ["heart"], "sync": ["sync"], "arrow-up": ["up"], "arrow-down": ["down"],
    "open": ["open"], "multiple": [], "network": ["git-2"],
}
# Beim Kürzen nicht als Ergebnis zulassen: allein ohne Aussage
WEAK = {"view", "text", "format", "set", "auto", "new", "progress", "location", "triangle",
        "arrow", "badge", "send", "content", "google", "language", "weather", "alphabetical",
        "plus", "minus", "check", "x", "triangle-alert", "circle-help", "info"}
# Diese Zusätze kehren die Bedeutung um – dann nie kürzen (credit-card-off ≠ credit-card)
NEGATE = {"off", "remove", "minus", "cancel", "close", "strikethrough", "lock", "hidden", "disabled"}
# Bewusst nicht ersetzt (wie bisher)
IGNORE = re.compile(r"^(checkbox-|radiobox-|loading$)")
# Gleicher Name, andere Bedeutung in Lucide
FALSE_FRIENDS = {"delete"}            # Lucide "delete" = Rücktaste


def load_curated():
    src = open(os.path.join(HERE, "generate.py"), encoding="utf-8").read()
    m = re.search(r"^MDI = (\{.*?^\})", src, re.S | re.M)
    cur = dict(ast.literal_eval(m.group(1)))
    for k, v in json.load(open(os.path.join(HERE, "mdi-map.json"), encoding="utf-8")).items():
        cur.setdefault(k, v)
    return cur


LUCIDE = {f[:-4] for f in os.listdir(os.path.join(LUCIDE_DIR, "icons")) if f.endswith(".svg")}
TAGS = json.load(open(os.path.join(LUCIDE_DIR, "tags.json"), encoding="utf-8"))
SYN = {k: v for k, v in json.load(open(os.path.join(HERE, "synonyms.json"), encoding="utf-8")).items()
       if not k.startswith("_")}
META = json.load(open(MDI_META, encoding="utf-8"))
ALIASES = {m["name"]: m.get("aliases", []) for m in META}


def translate(words):
    """MDI-Wortfolge -> Lucide-Wortfolge über den Wortschatz (längste Folge zuerst)."""
    out, i = [], 0
    while i < len(words):
        for j in range(len(words), i, -1):
            key = "-".join(words[i:j])
            if key in SYN:
                out += SYN[key].split("-")
                i = j
                break
        else:
            out.append(words[i])
            i += 1
    return out


def variants(words):
    """Schreibweisen eines Namens: wie er ist, und mit vorangestellter Form."""
    yield words
    if len(words) > 1 and words[-1] in SHAPE:
        yield [SHAPE[words[-1]]] + words[:-1]


def forms(name):
    """Schreibweisen eines MDI-Namens: vollständig, ohne Stil-Zusätze, ohne „format-“,
    mit getrennter Ziffer (header1 -> header-1)."""
    words = name.split("-")
    seqs, w = [words], words[:]
    while len(w) > 1 and w[-1] in STYLE:
        w = w[:-1]
        seqs.append(w[:])
    out = []
    for w in seqs:
        out.append(w)
        if w[0] == "format" and len(w) > 1:      # Lucide kennt kein "format-"
            out.append(w[1:])
    res = []
    for w in out:
        res.append(w)
        m = re.match(r"^(.*?)(\d)$", w[-1])
        if m and m.group(1):
            res.append(w[:-1] + [m.group(1), m.group(2)])
    return res


def exact_candidates(name):
    """Kandidaten, die das Motiv vollständig erhalten (Stufe „sicher“)."""
    for words in forms(name):
        for w in variants(words):
            yield "-".join(translate(w))         # Wortschatz zuerst (school -> graduation-cap)
            if "-".join(w) not in FALSE_FRIENDS:
                yield "-".join(w)
            if len(w) > 1 and w[-1] in SHAPE:
                yield "-".join(translate(w[:-1]))
        # Zusatz am Ende in Lucide-Schreibweise (account-off -> user-x, folder-edit -> folder-pen)
        for n in (2, 1):
            if len(words) > n:
                mod, base = "-".join(words[-n:]), translate(words[:-n])
                if mod == "multiple":            # email-multiple -> mails
                    yield "-".join(base) + "s"
                for end in MODS.get(mod, []):
                    yield "-".join(base + end.split("-"))


def match(name):
    """-> (lucide, stufe, regel)"""
    for c in exact_candidates(name):
        if c and c in LUCIDE:
            return c, "sicher", "name" if c == name else "regel"

    words = [w for w in name.split("-") if w not in STYLE]
    # Teile von hinten weglassen (calendar-arrow-left -> calendar-arrow -> calendar)
    for n in range(len(words) - 1, 0, -1):
        part = words[:n]
        if NEGATE & set(words[n:]):
            break
        for w in variants(part):
            for c in ("-".join(translate(w)), "-".join(w)):
                if c in LUCIDE and c not in WEAK and not (c in FALSE_FRIENDS and w == part):
                    return c, "wahrscheinlich", "gekuerzt"
    # MDI-Aliase
    for alias in ALIASES.get(name, []):
        for c in exact_candidates(alias):
            if c and c in LUCIDE:
                return c, "wahrscheinlich", "alias:" + alias
    return None, "keine", "-"


def build_table(curated):
    table = {}
    for m in META:
        name = m["name"]
        if IGNORE.match(name):
            continue
        if name in curated:
            table[name] = [curated[name], "kuratiert", "kuratiert"]
        else:
            table[name] = list(match(name))
    return table


def quality(curated):
    """Kuratierte Paare ohne Kuratierung neu berechnen und vergleichen."""
    rows = []
    for name, want in sorted(curated.items()):
        if IGNORE.match(name):
            continue
        got, level, rule = match(name)
        direct = name in SYN or "-".join(w for w in name.split("-") if w not in STYLE) in SYN
        rows.append((name, want, got, level, rule, direct))
    return rows


def report_quality(rows):
    total = len(rows)
    ok = [r for r in rows if r[1] == r[2]]
    lines = [f"Kuratierte Paare: {total}",
             f"  gleich wie kuratiert: {len(ok)} ({100 * len(ok) // total} %)"]
    for level in ("sicher", "wahrscheinlich", "keine"):
        rs = [r for r in rows if r[3] == level]
        good = [r for r in rs if r[1] == r[2]]
        lines.append(f"  {level:15} {len(rs):4}  davon gleich: {len(good)}")
    indep = [r for r in rows if not r[5]]
    lines.append(f"  ohne direkten Wortschatz-Eintrag: {len(indep)}, davon gleich: "
                 f"{sum(1 for r in indep if r[1] == r[2])}")
    return lines


def main():
    curated = load_curated()
    rows = quality(curated)
    q = report_quality(rows)
    print("\n".join(q))
    if "--test" in sys.argv:
        for r in rows:
            if r[1] != r[2]:
                print(f"  ≠ {r[0]:40} kuratiert={r[1]:24} regel={str(r[2]):24} {r[3]}/{r[4]}")
        return

    table = build_table(curated)
    json.dump(table, open(os.path.join(HERE, "mdi-lucide.json"), "w", encoding="utf-8"),
              ensure_ascii=False, separators=(",", ":"), sort_keys=True)
    stats = {}
    for _, level, _ in table.values():
        stats[level] = stats.get(level, 0) + 1

    random.seed(7)
    md = ["# Zuordnungsbericht Material Design → Lucide", "",
          f"MDI 7.4.47: {len(table)} Icons (ohne Checkbox/Radio/Laden), Lucide 0.460.0: {len(LUCIDE)}", "",
          "| Stufe | Anzahl |", "|---|---|"]
    md += [f"| {k} | {stats.get(k, 0)} |" for k in ("kuratiert", "sicher", "wahrscheinlich", "keine")]
    md += ["", "## Qualitätstest (kuratierte Paare ohne Kuratierung neu berechnet)", "", "```"] + q + ["```", ""]
    md += ["### Abweichungen", "", "| MDI | kuratiert | Regel ergibt | Stufe/Regel |", "|---|---|---|---|"]
    md += [f"| {r[0]} | {r[1]} | {r[2]} | {r[3]}/{r[4]} |" for r in rows if r[1] != r[2]]
    for level in ("sicher", "wahrscheinlich", "keine"):
        names = sorted(n for n, v in table.items() if v[1] == level)
        sample = sorted(random.sample(names, min(60, len(names))))
        md += ["", f"## Stichprobe „{level}“ ({len(sample)} von {len(names)})", "",
               "| MDI | Lucide | Regel |", "|---|---|---|"]
        md += [f"| {n} | {table[n][0] or '–'} | {table[n][2]} |" for n in sample]
    open(os.path.join(HERE, "match-report.md"), "w", encoding="utf-8").write("\n".join(md) + "\n")
    print("Tabelle:", stats, "-> mdi-lucide.json, match-report.md")


if __name__ == "__main__":
    main()
