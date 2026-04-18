import json
from collections import deque
from pathlib import Path

import numpy as np
from PIL import Image

ROOT = Path(r"c:\Users\siked\Desktop\プロジェクト\mashiro-tools-lab")
UPLOAD_DIR = Path(r"C:\Users\siked\.cursor\projects\c-Users-siked-Desktop\assets")
OUT_BASE = ROOT / "assets" / "mascot"

SOURCE_FILES = [
    "c__Users_siked_AppData_Roaming_Cursor_User_workspaceStorage_6090c8785f7f5ed5b590a78153c548c4_images______-1a65522c-ce30-4537-b05a-4a36bc7ab230.png",
    "c__Users_siked_AppData_Roaming_Cursor_User_workspaceStorage_6090c8785f7f5ed5b590a78153c548c4_images______3-e662c77d-a457-4db7-8132-9c5d37237fec.png",
    "c__Users_siked_AppData_Roaming_Cursor_User_workspaceStorage_6090c8785f7f5ed5b590a78153c548c4_images______2-8e45726e-0eba-4e30-bb2f-a0a27cc96559.png",
]
FACE_FILES = [
    "c__Users_siked_AppData_Roaming_Cursor_User_workspaceStorage_6090c8785f7f5ed5b590a78153c548c4_images_____1-5ccc6e24-cb38-49be-8508-5b89b545d8ed.png",
    "c__Users_siked_AppData_Roaming_Cursor_User_workspaceStorage_6090c8785f7f5ed5b590a78153c548c4_images_____2-54a328ad-700c-468a-8623-8459c9263515.png",
]


def ensure_dirs():
    for d in ["fullbody", "face", "chibi", "props", "sheet", "manifests"]:
        (OUT_BASE / d).mkdir(parents=True, exist_ok=True)


def category_for_box(w, h):
    area = w * h
    if h > w * 1.35 and area > 90000:
        return "fullbody"
    if h < 180 and w < 180:
        return "props"
    if h < 320 and w < 320:
        return "face"
    if h < 420 and w < 420:
        return "chibi"
    if area < 25000:
        return "props"
    return "face"


def extract_components(image_path, min_area=2500):
    img = Image.open(image_path).convert("RGBA")
    arr = np.array(img)
    rgb = arr[:, :, :3]
    alpha = arr[:, :, 3]
    near_white = (rgb[:, :, 0] > 242) & (rgb[:, :, 1] > 242) & (rgb[:, :, 2] > 242)
    mask = (alpha > 20) & (~near_white)
    h, w = mask.shape
    visited = np.zeros((h, w), dtype=bool)
    boxes = []

    for y in range(h):
        for x in range(w):
            if visited[y, x] or not mask[y, x]:
                continue
            q = deque([(x, y)])
            visited[y, x] = True
            min_x = max_x = x
            min_y = max_y = y
            count = 0
            while q:
                cx, cy = q.popleft()
                count += 1
                min_x = min(min_x, cx)
                max_x = max(max_x, cx)
                min_y = min(min_y, cy)
                max_y = max(max_y, cy)
                for nx, ny in ((cx + 1, cy), (cx - 1, cy), (cx, cy + 1), (cx, cy - 1)):
                    if nx < 0 or ny < 0 or nx >= w or ny >= h:
                        continue
                    if visited[ny, nx] or not mask[ny, nx]:
                        continue
                    visited[ny, nx] = True
                    q.append((nx, ny))
            if count < min_area:
                continue
            pad = 8
            boxes.append((max(min_x - pad, 0), max(min_y - pad, 0), min(max_x + pad + 1, w), min(max_y + pad + 1, h)))
    return img, boxes


def main():
    ensure_dirs()
    manifest = {"character_id": "mashiro_hakase", "version": 1, "assets": []}
    for src_name in SOURCE_FILES + FACE_FILES:
        src = UPLOAD_DIR / src_name
        if src.exists():
            Image.open(src).save(OUT_BASE / "sheet" / src.name)

    counter = {"fullbody": 0, "face": 0, "chibi": 0, "props": 0}
    for src_name in SOURCE_FILES:
        src = UPLOAD_DIR / src_name
        if not src.exists():
            continue
        img, boxes = extract_components(src)
        for x0, y0, x1, y1 in boxes:
            crop = img.crop((x0, y0, x1, y1))
            cw, ch = crop.size
            category = category_for_box(cw, ch)
            counter[category] += 1
            filename = f"mashiro_{category}_{counter[category]:02d}.png"
            out_path = OUT_BASE / category / filename
            crop.save(out_path)
            manifest["assets"].append({
                "id": filename.replace(".png", ""),
                "category": category,
                "file": str(out_path.relative_to(ROOT)).replace("\\", "/"),
                "source_sheet": src.name,
                "bbox": [x0, y0, x1, y1],
                "width": cw,
                "height": ch
            })

    for i, src_name in enumerate(FACE_FILES, start=1):
        src = UPLOAD_DIR / src_name
        if not src.exists():
            continue
        out_name = f"mashiro_face_icon_{i:02d}.png"
        out_path = OUT_BASE / "face" / out_name
        Image.open(src).save(out_path)
        w, h = Image.open(src).size
        manifest["assets"].append({
            "id": out_name.replace(".png", ""),
            "category": "face",
            "file": str(out_path.relative_to(ROOT)).replace("\\", "/"),
            "source_sheet": src.name,
            "bbox": None,
            "width": w,
            "height": h
        })

    with open(OUT_BASE / "manifests" / "mashiro.json", "w", encoding="utf-8") as f:
        json.dump(manifest, f, ensure_ascii=False, indent=2)

    print(f"Generated {len(manifest['assets'])} assets")


if __name__ == "__main__":
    main()
