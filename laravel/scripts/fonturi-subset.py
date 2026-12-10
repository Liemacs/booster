"""
Subseturile fonturilor site-ului (Poppins 400 / 500 / 600 și Caveat 400, SIL OFL 1.1), din fișierele
„latin" și „latin-ext" ale Google Fonts. Pentru fiecare stil: <nume>-latin (latina de bază, Latin-1 și
punctuația tipografică) și <nume>-ro (doar ă ș ț și perechile lor cu sedilă, 1–2 KB).

python fonturi-subset.py <dosarul cu fișierele descărcate> <dosarul de ieșire>
(cere pachetele fonttools și brotli; se rulează doar când se schimbă fonturile)
"""
import os
import sys

from fontTools import subset

src, out = sys.argv[1], sys.argv[2]
os.makedirs(out, exist_ok=True)

RO = 'ăĂșȘțȚşŞţŢ'
LATIN = (
    [*range(0x20, 0x7F), *range(0xA0, 0x100)]
    + [0x2010, 0x2011, 0x2012, 0x2013, 0x2014, 0x2018, 0x2019, 0x201A, 0x201C, 0x201D, 0x201E,
       0x2020, 0x2021, 0x2022, 0x2026, 0x2030, 0x2032, 0x2033, 0x2039, 0x203A, 0x2044,
       0x20AC, 0x2116, 0x2122, 0x2212, 0x2190, 0x2191, 0x2192, 0x2193, 0x25CF]
)


def build(source, target, unicodes):
    options = subset.Options()
    options.flavor = 'woff2'
    options.layout_features = ['*']
    options.name_IDs = [0, 1, 2, 3, 4, 5, 6, 13, 14]
    font = subset.load_font(source, options)
    subsetter = subset.Subsetter(options)
    subsetter.populate(unicodes=unicodes)
    subsetter.subset(font)
    subset.save_font(font, target, options)


for style in ['poppins-400', 'poppins-500', 'poppins-600', 'caveat-400']:
    build(f'{src}/{style}-latin.woff2', f'{out}/{style}-latin.woff2', LATIN)
    build(f'{src}/{style}-latin-ext.woff2', f'{out}/{style}-ro.woff2', [ord(letter) for letter in RO])
