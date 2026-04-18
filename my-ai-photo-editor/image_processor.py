import os
import zipfile
from io import BytesIO
from PIL import Image, ImageOps, ImageEnhance, ImageFilter
from rembg import remove, new_session

# ======= グローバルにモデルセッションを保持 =======
_rembg_session = None

def get_rembg_session(model_name="u2net"):
    global _rembg_session
    if _rembg_session is None or getattr(_rembg_session, "model_name", None) != model_name:
        _rembg_session = new_session(model_name)
        _rembg_session.model_name = model_name
    return _rembg_session

def process_image(input_path, output_size=(1000, 1000), bg_color=(255, 255, 255), add_shadow=False, auto_correct=True, model_name="u2net"):
    """
    画像を自動補正し、背景を削除して正方形にリサイズする。
    bg_color: (R, G, B) または None (透明) または グラデーションdict
    add_shadow: True の場合、被写体に影を追加する
    auto_correct: True の場合、色調の自動補正を行う
    model_name: rembgのモデル名
    """
    try:
        ow, oh = output_size[0], output_size[1]
        if ow < 1 or oh < 1:
            raise ValueError("出力サイズは 1 以上を指定してください")

        with open(input_path, 'rb') as f:
            input_data = f.read()

        # 1. 背景削除 (セッションを使い回して爆速化)
        output_data = remove(input_data, session=get_rembg_session(model_name))
        img = Image.open(BytesIO(output_data))
        if img.mode != "RGBA":
            img = img.convert("RGBA")

        # 2. リサイズを先に実行 (重い処理の前に縮小して高速化)
        img.thumbnail(output_size, Image.Resampling.LANCZOS)

        # 3. 自動補正 (縮小後の画像に対して行うので非常に高速)
        if auto_correct:
            rgb_img = img.convert("RGB")
            rgb_img = ImageOps.autocontrast(rgb_img, cutoff=0.5)
            
            enhancer = ImageEnhance.Color(rgb_img)
            rgb_img = enhancer.enhance(1.15)
            
            enhancer = ImageEnhance.Brightness(rgb_img)
            rgb_img = enhancer.enhance(1.05)

            # 補正後の画像をRGBAに戻す
            img = Image.merge("RGBA", (*rgb_img.split(), img.split()[3]))

        # 4. 影の追加
        if add_shadow:
            # 画像サイズに応じた動的な影の強さとオフセット
            ref_size = max(img.size)
            shadow_radius = max(5, int(ref_size * 0.015))
            shadow_offset = shadow_radius

            # 影が画像領域外に切れないようにキャンバスを少し広げる
            new_size = (img.width + shadow_offset * 2, img.height + shadow_offset * 2)
            padded_img = Image.new("RGBA", new_size, (0, 0, 0, 0))
            padded_img.paste(img, (0, 0))

            # アルファチャンネルから影を作成
            shadow_mask = padded_img.split()[3]
            shadow = Image.new("RGBA", new_size, (0, 0, 0, 0))
            shadow_layer = Image.new("RGBA", new_size, (0, 0, 0, 120))
            shadow.paste(shadow_layer, (0, 0), mask=shadow_mask)
            
            # ぼかしを入れる
            shadow = shadow.filter(ImageFilter.GaussianBlur(radius=shadow_radius))
            
            # 影を右下にずらす
            shadow_final = Image.new("RGBA", new_size, (0, 0, 0, 0))
            shadow_final.paste(shadow, (shadow_offset, shadow_offset))
            
            # 影の上に被写体を合成
            img = Image.alpha_composite(shadow_final, padded_img)

        # 5. キャンバスの作成と背景の適用
        if bg_color is None:
            canvas = Image.new("RGBA", output_size, (0, 0, 0, 0))
        else:
            is_gradient = isinstance(bg_color, dict) and bg_color.get("type") == "gradient"
            if is_gradient:
                c1 = bg_color["color1"]
                c2 = bg_color["color2"]
                direction = bg_color.get("direction", "縦")
                canvas = Image.new("RGB", output_size, (*c1,))
                top_canvas = Image.new("RGB", output_size, (*c2,))
                mask = Image.new('L', output_size)
                w, h = output_size
                m_data = []
                if "横" in direction:
                    row = [int(255 * (x / max(w - 1, 1))) for x in range(w)]
                    for y in range(h):
                        m_data.extend(row)
                else:
                    for y in range(h):
                        m_data.extend([int(255 * (y / max(h - 1, 1)))] * w)
                mask.putdata(m_data)
                canvas.paste(top_canvas, (0, 0), mask)
            else:
                canvas = Image.new("RGB", output_size, bg_color)
                
        offset = ((output_size[0] - img.size[0]) // 2, (output_size[1] - img.size[1]) // 2)
        
        # 画像をキャンバスに合成
        if bg_color is None:
            canvas.paste(img, offset, img)
        else:
            if img.mode == 'RGBA':
                canvas_rgba = canvas.convert("RGBA")
                temp_canvas = Image.new("RGBA", output_size, (0, 0, 0, 0))
                temp_canvas.paste(img, offset)
                canvas = Image.alpha_composite(canvas_rgba, temp_canvas).convert("RGB")
            else:
                canvas.paste(img, offset)
        
        return canvas
    except Exception as e:
        raise RuntimeError(f"画像処理エラー: {os.path.basename(input_path)}") from e

def append_to_zip(zipf, filename, img):
    """
    処理された画像 1枚 を開かれた ZIP オブジェクトに直接追加する。
    """
    img_byte_arr = BytesIO()
    ext = os.path.splitext(filename)[1].lower()
    
    if ext == '.png':
        img.save(img_byte_arr, format='PNG')
    elif ext == '.webp':
        img.save(img_byte_arr, format='WEBP', quality=95, method=4)
    else:
        if img.mode == 'RGBA':
            # 透明背景でJPEG保存指定された場合、白背景に合成
            background = Image.new("RGB", img.size, (255, 255, 255))
            background.paste(img, mask=img.split()[3])
            img_to_save = background
        else:
            img_to_save = img
        img_to_save.save(img_byte_arr, format='JPEG', quality=95)
        
    zipf.writestr(filename, img_byte_arr.getvalue())


def run_batch_process_subprocess(output_zip, job, result_q):
    """
    一括 ZIP 処理を子プロセスで実行する。
    ONNX / rembg の読み込み・推論が GIL やネイティブロックで UI スレッドを飢餓させるのを避ける。
    result_q は multiprocessing.Queue（dict を put）。
    """
    import os as _os
    import zipfile

    # Windows でスレッド過多による固まりを減らす
    _os.environ.setdefault("OMP_NUM_THREADS", "1")
    _os.environ.setdefault("MKL_NUM_THREADS", "1")

    result_q.put({"type": "info", "text": "初期化中 (AIモデルを読み込んでいます...)"})

    model_name = job["model_name"]
    bg_color = job["bg_color"]
    add_shadow = job["add_shadow"]
    auto_correct = job["auto_correct"]
    output_size = job["output_size"]
    fmt_val = job["fmt_val"]
    paths = job["paths"]

    get_rembg_session(model_name)

    total = len(paths)

    try:
        with zipfile.ZipFile(output_zip, "w") as zipf:
            for i, file_path in enumerate(paths):
                filename = _os.path.basename(file_path)

                result_q.put(
                    {
                        "type": "progress",
                        "text": f"処理中 ({i+1}/{total}): {filename}",
                        "value": (i + 1) / total,
                    }
                )

                processed_img = process_image(
                    file_path,
                    output_size=output_size,
                    bg_color=bg_color,
                    add_shadow=add_shadow,
                    auto_correct=auto_correct,
                    model_name=model_name,
                )

                base_name = _os.path.splitext(filename)[0]

                if fmt_val == "JPEG":
                    ext = ".jpg"
                elif fmt_val == "PNG":
                    ext = ".png"
                else:
                    ext = ".png" if bg_color is None else ".jpg"

                save_name = f"{base_name}{ext}"

                result_q.put({"type": "info", "text": f"ZIPへ保存中: {save_name}"})
                append_to_zip(zipf, save_name, processed_img)

        result_q.put(
            {
                "type": "success",
                "text": f"すべての処理が完了しました。\n保存先: {output_zip}",
                "output_zip": output_zip,
            }
        )

    except Exception as e:
        result_q.put(
            {
                "type": "error",
                "text": f"処理中にエラーが発生しました:\n{str(e)}",
            }
        )
