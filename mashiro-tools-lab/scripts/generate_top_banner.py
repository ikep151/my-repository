"""
Hero banner: rectangular crop from the character *reference sheet* + edge flood to transparency.

Limits: callouts, titles, and accessory panels are often on the same rows as the figure
(horizontally interleaved). A single (L,T,R,B) box cannot remove those without also clipping
the character. For a clean production banner (character + drone only), prefer a **manually
masked or separately exported** PNG and drop it in as mashiro-top-banner.png (this script is
only a quick draft from the sheet).
"""
from __future__ import annotations

import argparse
from collections import deque
from pathlib import Path

from PIL import Image

DEFAULT_SOURCE = Path(
    r"C:\Users\siked\.cursor\projects\c-Users-siked-Desktop\assets"
    r"\c__Users_siked_AppData_Roaming_Cursor_User_workspaceStorage_6090c8785f7f5ed5b590a78153c548c4_images______2-8e45726e-0eba-4e30-bb2f-a0a27cc96559.png"
)
SCRIPT_DIR = Path(__file__).resolve().parent
DEFAULT_OUT = SCRIPT_DIR.parent / "wp-content" / "themes" / "mashiro-tools-lab-theme" / "assets" / "images" / "mashiro-top-banner.png"


def is_paper_white(r: int, g: int, b: int, a: int, thr: int) -> bool:
    return a > 15 and r >= thr and g >= thr and b >= thr


def flood_transparent_edge_rgba(pixels, w: int, h: int, thr: int) -> None:
    q: deque[tuple[int, int]] = deque()
    seen = bytearray(w * h)

    def idx(x: int, y: int) -> int:
        return y * w + x

    def try_seed(x: int, y: int) -> None:
        i = idx(x, y)
        if seen[i]:
            return
        r, g, b, a = pixels[i]
        if not is_paper_white(r, g, b, a, thr):
            return
        seen[i] = 1
        q.append((x, y))

    for x in range(w):
        try_seed(x, 0)
        try_seed(x, h - 1)
    for y in range(h):
        try_seed(0, y)
        try_seed(w - 1, y)

    while q:
        x, y = q.popleft()
        i = idx(x, y)
        r, g, b, _a = pixels[i]
        pixels[i] = (r, g, b, 0)
        for nx, ny in ((x + 1, y), (x - 1, y), (x, y + 1), (x, y - 1)):
            if nx < 0 or ny < 0 or nx >= w or ny >= h:
                continue
            j = idx(nx, ny)
            if seen[j]:
                continue
            r2, g2, b2, a2 = pixels[j]
            if not is_paper_white(r2, g2, b2, a2, thr):
                continue
            seen[j] = 1
            q.append((nx, ny))


def main() -> None:
    p = argparse.ArgumentParser(description="Build mashiro-top-banner.png from character sheet crop.")
    p.add_argument("--source", type=Path, default=DEFAULT_SOURCE, help="Source PNG path")
    p.add_argument("--out", type=Path, default=DEFAULT_OUT, help="Output PNG path")
    p.add_argument(
        "--crop",
        type=int,
        nargs=4,
        metavar=("L", "T", "R", "B"),
        default=(305, 32, 682, 824),
        help="Source sheet crop (682x1024): main character + drone; L~305 avoids clipping the figure’s left side.",
    )
    p.add_argument("--pad-x", type=int, default=24)
    p.add_argument("--white-thr", type=int, default=245)
    args = p.parse_args()

    if not args.source.is_file():
        raise SystemExit(f"Source not found: {args.source}")

    l, t, r, b = args.crop
    img = Image.open(args.source).convert("RGBA")
    cropped = img.crop((l, t, r, b))
    cw, ch = cropped.size
    pad = max(0, args.pad_x)
    canvas = Image.new("RGBA", (cw + 2 * pad, ch), (255, 255, 255, 255))
    canvas.paste(cropped, (pad, 0))

    px = canvas.load()
    w, h = canvas.size
    flat = [px[x, y] for y in range(h) for x in range(w)]
    flood_transparent_edge_rgba(flat, w, h, args.white_thr)
    for y in range(h):
        row = y * w
        for x in range(w):
            px[x, y] = flat[row + x]

    args.out.parent.mkdir(parents=True, exist_ok=True)
    canvas.save(args.out, optimize=True)
    print(f"Wrote {args.out} ({w}x{h})")


if __name__ == "__main__":
    main()
