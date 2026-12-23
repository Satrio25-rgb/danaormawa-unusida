#!/usr/bin/env python3
"""Pangkas font Material Symbols agar hanya berisi ikon yang dipakai proyek.

Butuh: pip install fonttools brotli
Pakai: python scripts/subset-icons.py <font-lengkap.woff2>
Font lengkap bisa diambil dari riwayat git:
  git show f0ab5b0:public/vendor/fonts/material-symbols-12.woff2 > full.woff2
"""
import re
import sys
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "public/vendor/fonts/material-symbols-subset.woff2"
# Ikon yang namanya dirakit saat runtime (tidak tertulis utuh di kode) ditaruh di sini.
EXTRA = set()


def candidates():
    """Semua string berkutip dan teks elemen yang mungkin berupa nama ikon."""
    names = set(EXTRA)
    for folder in ("app", "resources", "config", "routes", "database"):
        for path in (ROOT / folder).rglob("*"):
            if path.suffix in (".php", ".js"):
                text = path.read_text(encoding="utf-8")
                names.update(re.findall(r"""['"`]([a-z0-9_]+)['"`]""", text))
                names.update(re.findall(r">\s*([a-z0-9_]+)\s*<", text))
    return names


font = TTFont(sys.argv[1], recalcTimestamp=False)
char_of = {glyph: chr(code) for code, glyph in font.getBestCmap().items()}
wanted = candidates()
found = set()

# Buang semua ligatur selain yang dibutuhkan, supaya subsetter tidak ikut membawanya.
for lookup in font["GSUB"].table.LookupList.Lookup:
    for st in lookup.SubTable:
        st = getattr(st, "ExtSubTable", st)
        if not hasattr(st, "ligatures"):
            continue
        for first, ligs in list(st.ligatures.items()):
            keep = []
            for lig in ligs:
                name = "".join(char_of.get(g, "?") for g in [first, *lig.Component])
                if name in wanted:
                    keep.append(lig)
                    found.add(name)
            if keep:
                st.ligatures[first] = keep
            else:
                del st.ligatures[first]

options = subset.Options()
options.flavor = "woff2"
options.layout_features = ["*"]
subsetter = subset.Subsetter(options)
subsetter.populate(text="abcdefghijklmnopqrstuvwxyz0123456789_")
subsetter.subset(font)

# Sumbu yang dipakai app.css: FILL 0-1, wght 400-500, GRAD 0, opsz 24.
font = instancer.instantiateVariableFont(font, {"wght": (400, 500), "GRAD": 0, "opsz": 24})
font.flavor = "woff2"
font.recalcTimestamp = False
font.save(OUT)
OUT.with_name("icons.txt").write_text("\n".join(sorted(found)) + "\n", encoding="utf-8")
print(f"{len(found)} ikon -> {OUT.relative_to(ROOT)} ({OUT.stat().st_size / 1024:.0f} KB)")
print(" ".join(sorted(found)))
