#!/usr/bin/env python3
"""Generate the web app (PWA) icons from the brand mark.

Usage: python3 tools/generate_pwa_icons.py

Renders the gradient brand square + play mark into public/pwa/. Colours are
read from the TOP of this file so they can be matched with
Admin -> Settings -> General -> Brand colors; re-run after changing them.
"""

import os

from PIL import Image, ImageDraw, ImageFilter

BRAND_FROM = "#e11d48"  # primary_color
BRAND_TO = "#f97316"    # primary_color_to

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, "public", "pwa")


def hex_rgb(value):
    value = value.lstrip("#")
    return tuple(int(value[i:i + 2], 16) for i in (0, 2, 4))


def gradient(size):
    c1, c2 = hex_rgb(BRAND_FROM), hex_rgb(BRAND_TO)
    img = Image.new("RGB", (size, size))
    pixels = img.load()
    total = (size - 1) * 2
    for y in range(size):
        for x in range(size):
            t = (x + y) / total
            pixels[x, y] = tuple(round(c1[i] + (c2[i] - c1[i]) * t) for i in range(3))
    return img


def play_mask(size, scale=1.0, round_ratio=0.022):
    """Rounded play triangle mask (blur + threshold gives smooth corners)."""
    supersample = 4
    big = size * supersample
    mask = Image.new("L", (big, big), 0)
    points = [(0.37, 0.27), (0.37, 0.73), (0.72, 0.50)]
    pts = [((0.5 + (x - 0.5) * scale) * big, (0.5 + (y - 0.5) * scale) * big) for x, y in points]
    ImageDraw.Draw(mask).polygon(pts, fill=255)
    mask = mask.filter(ImageFilter.GaussianBlur(round_ratio * big * scale))
    mask = mask.point(lambda value: 255 if value >= 122 else 0)
    return mask.resize((size, size), Image.LANCZOS)


def render(size, rounded=True, scale=1.0):
    base = gradient(size).convert("RGBA")
    white = Image.new("RGBA", (size, size), (255, 255, 255, 255))
    base.paste(white, (0, 0), play_mask(size, scale))
    if rounded:
        mask = Image.new("L", (size, size), 0)
        ImageDraw.Draw(mask).rounded_rectangle((0, 0, size - 1, size - 1), radius=round(size * 0.22), fill=255)
        base.putalpha(mask)
    return base


def main():
    os.makedirs(OUT, exist_ok=True)
    files = {
        "icon-192.png": render(192),
        "icon-512.png": render(512),
        "maskable-192.png": render(192, rounded=False, scale=0.72),
        "maskable-512.png": render(512, rounded=False, scale=0.72),
        "apple-touch-icon.png": render(180, rounded=False),
        "favicon-32.png": render(32),
    }
    for name, img in files.items():
        path = os.path.join(OUT, name)
        img.save(path, optimize=True)
        print("wrote", os.path.relpath(path, ROOT))


if __name__ == "__main__":
    main()
