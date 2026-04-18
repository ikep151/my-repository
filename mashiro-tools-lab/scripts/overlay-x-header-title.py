# -*- coding: utf-8 -*-
"""X ヘッダー画像に「ましろAIツール研究所」を合成（ワンショット用スクリプト）"""
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

SCRIPT_DIR = Path(__file__).resolve().parent
THEME = SCRIPT_DIR.parent / "wp-content/themes/mashiro-tools-lab-theme"

# 入力: ユーザー提供の長いパス or テーマ内のヘッダー
CANDIDATES = [
    THEME / "assets/images/x-header-mashiro-tools-lab.png",
    Path(
        r"C:\Users\siked\.cursor\projects\c-Users-siked-Desktop\assets"
        r"\c__Users_siked_AppData_Roaming_Cursor_User_workspaceStorage_6090c8785f7f5ed5b590a78153c548c4_images_x-header-mashiro-tools-lab-e4cc3e9d-8e0d-4059-a53c-911133272988.png"
    ),
]

OUT = THEME / "assets/images/x-header-mashiro-tools-lab-titled.png"

TEXT = "ましろAIツール研究所"

FONT_CANDIDATES = [
    r"C:\Windows\Fonts\meiryob.ttc",
    r"C:\Windows\Fonts\YuGothB.ttc",
    r"C:\Windows\Fonts\meiryo.ttc",
    r"C:\Windows\Fonts\msgothic.ttc",
]


def main() -> None:
    src = next((p for p in CANDIDATES if p.is_file()), None)
    if not src:
        raise SystemExit("入力画像が見つかりません。")

    img = Image.open(src).convert("RGBA")
    w, h = img.size

    fs = max(32, int(w * 0.048))
    font = None
    for fp in FONT_CANDIDATES:
        try:
            font = ImageFont.truetype(fp, fs)
            break
        except OSError:
            continue
    if font is None:
        font = ImageFont.load_default()

    overlay = Image.new("RGBA", img.size, (0, 0, 0, 0))
    draw = ImageDraw.Draw(overlay)

    bbox = draw.textbbox((0, 0), TEXT, font=font)
    tw = bbox[2] - bbox[0]
    th = bbox[3] - bbox[1]

    # 縦: 画像の中央付近（ベースライン調整で視覚的中央に）
    cy = h * 0.5
    y = cy - th * 0.52

    # 横: 左〜中央の空き（プロフィール写真とキャラを避ける）
    cx = w * 0.36
    x = cx - tw * 0.5

    x = max(w * 0.04, min(x, w - tw - w * 0.04))

    # 淡いシアン風グロー（サイトのホログラム・月光に合わせる）
    glow = (130, 210, 255, 90)
    for dx, dy in (
        (-3, 0),
        (3, 0),
        (0, -3),
        (0, 3),
        (-2, -2),
        (2, 2),
        (-2, 2),
        (2, -2),
    ):
        draw.text((x + dx, y + dy), TEXT, font=font, fill=glow)

    # メイン: 白 + 紺の縁（夜・雪・研究所のトーン）
    draw.text(
        (x, y),
        TEXT,
        font=font,
        fill=(248, 252, 255, 255),
        stroke_width=max(2, fs // 22),
        stroke_fill=(18, 32, 58, 255),
    )

    out_img = Image.alpha_composite(img, overlay)
    OUT.parent.mkdir(parents=True, exist_ok=True)
    out_img.save(OUT, "PNG", optimize=True)
    print(f"Wrote: {OUT}")


if __name__ == "__main__":
    main()
