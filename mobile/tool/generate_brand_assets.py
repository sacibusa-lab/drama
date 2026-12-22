#!/usr/bin/env python3
"""Generate the ViralStories app icons and splash images.

Usage: python3 tool/generate_brand_assets.py

Brand colours are read from the TOP of this file so they can be matched with
Admin -> Settings -> General -> Brand colors; run the script again after
changing them.
"""

import json
import math
import os

from PIL import Image, ImageDraw

BRAND_FROM = "#e11d48"  # primary_color
BRAND_TO = "#f97316"    # primary_color_to
BACKGROUND = "#0B0B10"  # app background

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def hex_rgb(value):
    value = value.lstrip("#")
    return tuple(int(value[i:i + 2], 16) for i in (0, 2, 4))


def gradient(size):
    """Diagonal gradient image."""
    c1, c2 = hex_rgb(BRAND_FROM), hex_rgb(BRAND_TO)
    img = Image.new("RGB", (size, size))
    pixels = img.load()
    total = (size - 1) * 2
    for y in range(size):
        for x in range(size):
            t = (x + y) / total
            pixels[x, y] = tuple(round(c1[i] + (c2[i] - c1[i]) * t) for i in range(3))
    return img


def rounded_triangle(draw, size, color, scale=1.0):
    """Rounded play mark centred in the image."""
    points = [
        (0.39, 0.30),
        (0.39, 0.70),
        (0.69, 0.50),
    ]
    pts = [(0.5 + (x - 0.5) * scale, 0.5 + (y - 0.5) * scale) for x, y in points]
    pts = [(x * size, y * size) for x, y in pts]
    radius = 0.045 * size * scale
    draw.polygon(pts, fill=color)
    for x, y in pts:
        draw.ellipse((x - radius, y - radius, x + radius, y + radius), fill=color)


def render_icon(size, rounded, background_only=False):
    base = gradient(size).convert("RGBA")
    draw = ImageDraw.Draw(base)
    if not background_only:
        rounded_triangle(draw, size, (255, 255, 255, 255))
    if rounded:
        mask = Image.new("L", (size, size), 0)
        ImageDraw.Draw(mask).rounded_rectangle((0, 0, size - 1, size - 1), radius=round(size * 0.22), fill=255)
        base.putalpha(mask)
    return base


def render_splash_mark(size):
    img = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    rounded_triangle(ImageDraw.Draw(img), size, (255, 255, 255, 255))
    return img


def save(img, *parts):
    path = os.path.join(ROOT, *parts)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    img.save(path)
    return path


def main():
    generated = []

    # Android launcher icons (legacy mipmaps)
    android_densities = {
        "mdpi": 48,
        "hdpi": 72,
        "xhdpi": 96,
        "xxhdpi": 144,
        "xxxhdpi": 192,
    }
    for density, size in android_densities.items():
        generated.append(save(render_icon(size, rounded=True), "android", "app", "src", "main", "res", f"mipmap-{density}", "ic_launcher.png"))

    # iOS app icons (opaque, sized from Contents.json)
    contents_path = os.path.join(ROOT, "ios", "Runner", "Assets.xcassets", "AppIcon.appiconset", "Contents.json")
    with open(contents_path, encoding="utf-8") as handle:
        contents = json.load(handle)
    for entry in contents.get("images", []):
        filename = entry.get("filename")
        if not filename:
            continue
        points = float(entry["size"].split("x")[0])
        scale = float(entry["scale"].rstrip("x"))
        px = round(points * scale)
        generated.append(save(render_icon(px, rounded=False, background_only=False).convert("RGBA"), "ios", "Runner", "Assets.xcassets", "AppIcon.appiconset", filename))

    # iOS launch image (transparent play mark on the dark storyboard background)
    for suffix, size in (("", 120), ("@2x", 240), ("@3x", 360)):
        generated.append(save(render_splash_mark(size), "ios", "Runner", "Assets.xcassets", "LaunchImage.imageset", f"LaunchImage{suffix}.png"))

    print(f"Generated {len(generated)} files")


if __name__ == "__main__":
    main()
