import os
import platform
import random
import subprocess
import sys
import queue
import multiprocessing
import webbrowser
import tkinter as tk
import tkinter.font as tkfont
from tkinter import filedialog, messagebox
from tkinterdnd2 import DND_FILES, TkinterDnD
import customtkinter as ctk
from PIL import Image, ImageDraw, ImageFilter, ImageFont, ImageTk
from image_processor import run_batch_process_subprocess

# 一度に選択できる画像の最大件数
MAX_SELECTED_FILES = 10

# 処理進捗ダイアログの縦横スケール（ウィンドウ・バナー・コントロールを揃える）
PROGRESS_DIALOG_SCALE = 1.5

# メイン窓：ファイル選択・一括処理（幅は pack fill=x、色は共通）
MAIN_ACTION_BUTTON_HEIGHT = 36
MAIN_ACTION_BUTTON_FG = ("#2980b9", "#1f538d")
MAIN_ACTION_BUTTON_HOVER = ("#2471a3", "#14375e")

MASHIRO_TOOLS_TOP_URL = "https://mashirotools.net/"

# 表示名（ウィンドウタイトル・メイン見出し・進捗バナーなど）
SOFTWARE_DISPLAY_NAME = "AIましろりむーばー v1.0【ベータ版】"

# やわらかい丸みのある日本語 UI フォント（入っているものから先頭を採用）
_ROUNDED_UI_FONT_CANDIDATES = (
    "UD Digi Kyokasho NK-R",
    "UD Digi Kyokasho N-R",
    "UD Digi Kyokasho NP-R",
    "M PLUS Rounded 1c",
    "M PLUS Rounded 1p",
    "Kosugi Maru",
    "Maru Gothic ProN W4",
    "Yu Gothic UI",
    "Meiryo UI",
)

# 初期設定
ctk.set_appearance_mode("System")
ctk.set_default_color_theme("blue")

class PhotoEditorApp(ctk.CTk, TkinterDnD.DnDWrapper):
    def __init__(self):
        super().__init__()
        
        # TkinterDnD の初期化
        try:
            self.TkdndVersion = self.tk.call('package', 'require', 'tkdnd')
        except Exception:
            try:
                import tkinterdnd2.TkinterDnD as tkd
                if hasattr(tkd, '_load_tkdnd'):
                    self.TkdndVersion = tkd._load_tkdnd(self)
                elif hasattr(tkd, '_require'):
                    self.TkdndVersion = tkd._require(self)
            except Exception:
                self.TkdndVersion = None

        self.title(SOFTWARE_DISPLAY_NAME)

        self._apply_window_icon(self)

        self.geometry("820x800")
        self.resizable(True, True)
        self.minsize(760, 580)
        
        self.selected_files = []
        self._thumb_cache = {}
        self._preview_photo_ref = None

        # UI コンポーネント（1 行目：研究所ボタンは右上、その下に空けてソフト名を中央）
        self.top_header = ctk.CTkFrame(self, fg_color="transparent")
        self.top_header.pack(fill="x", padx=20, pady=(10, 0))

        self.site_top_button = ctk.CTkButton(
            self.top_header,
            text="研究所サイトへ",
            width=148,
            height=MAIN_ACTION_BUTTON_HEIGHT,
            command=self._open_mashirotools_top,
            fg_color=MAIN_ACTION_BUTTON_FG,
            hover_color=MAIN_ACTION_BUTTON_HOVER,
            font=self._rounded_ui_font(12, weight="bold"),
        )
        self.site_top_button.pack(side="right", pady=0)

        self.label = ctk.CTkLabel(
            self,
            text=SOFTWARE_DISPLAY_NAME,
            font=self._rounded_ui_font(20, weight="bold"),
            anchor="center",
        )
        self.label.pack(pady=(16, 5), fill="x")

        self.sub_label = ctk.CTkLabel(
            self,
            text=f"画像を選択またはドラッグ＆ドロップ（最大 {MAX_SELECTED_FILES} 件）",
            font=self._rounded_ui_font(12),
        )
        self.sub_label.pack(pady=(0, 5))

        # ドロップエリア（左）＋ ファイル一覧のみ（右）
        self.drop_row = ctk.CTkFrame(self, fg_color="transparent")
        self.drop_row.pack(pady=5, padx=20, fill="x")

        self.drop_area = ctk.CTkFrame(
            self.drop_row, width=300, height=228, corner_radius=15, border_width=2, border_color="gray50"
        )
        self.drop_area.pack(side="left", padx=(0, 10), pady=0)
        self.drop_area.pack_propagate(False)

        self.drop_label = ctk.CTkLabel(
            self.drop_area,
            text=f"ここにドロップ\n（最大 {MAX_SELECTED_FILES} 件）",
            font=self._rounded_ui_font(12),
        )
        self.drop_label.pack(expand=True)

        self.file_panel = ctk.CTkFrame(self.drop_row, width=220, height=228, corner_radius=10, border_width=1, border_color="gray40")
        self.file_panel.pack(side="left", fill="both", expand=True)
        self.file_panel.pack_propagate(False)

        self.file_panel_title = ctk.CTkLabel(self.file_panel, text="選択中のファイル", font=("Helvetica", 11, "bold"))
        self.file_panel_title.pack(side="top", anchor="w", padx=6, pady=(4, 2))

        self.file_list_scroll = ctk.CTkScrollableFrame(self.file_panel, height=176, fg_color="transparent")
        self.file_list_scroll.pack(fill="both", expand=True, padx=4, pady=(0, 4))

        try:
            _fp_canvas = self.file_panel._canvas
            self.file_panel_title.lift(aboveThis=_fp_canvas)
            self.file_list_scroll.lift(aboveThis=_fp_canvas)
        except Exception:
            pass

        self.select_button = ctk.CTkButton(
            self,
            text="ファイルを選択",
            command=self.select_files,
            height=MAIN_ACTION_BUTTON_HEIGHT,
            fg_color=MAIN_ACTION_BUTTON_FG,
            hover_color=MAIN_ACTION_BUTTON_HOVER,
        )
        self.select_button.pack(fill="x", padx=20, pady=(8, 5))

        # --- オプションフレーム ---
        self.options_frame = ctk.CTkFrame(self, fg_color="transparent")
        self.options_frame.pack(pady=5, padx=20, fill="x")
        self.options_frame.grid_columnconfigure(1, weight=1)
        self.options_frame.grid_columnconfigure(2, minsize=272)

        # リサイズ指定（右隣にプレビュー枠を縦にまたがって配置）
        self.size_label = ctk.CTkLabel(self.options_frame, text="リサイズ:", font=("Helvetica", 12))
        self.size_label.grid(row=0, column=0, padx=(0, 10), pady=5, sticky="nw")
        
        self.size_frame = ctk.CTkFrame(self.options_frame, fg_color="transparent")
        self.size_frame.grid(row=0, column=1, pady=5, sticky="nw")

        self.preview_frame = ctk.CTkFrame(
            self.options_frame,
            width=260,
            height=288,
            fg_color=("gray85", "gray20"),
            corner_radius=8,
            border_width=1,
            border_color=("gray65", "gray35"),
        )
        self.preview_frame.grid(row=0, column=2, rowspan=6, sticky="ne", padx=(14, 0), pady=(4, 8))
        self.preview_caption = ctk.CTkLabel(
            self.preview_frame,
            text="元画像プレビュー",
            font=("Helvetica", 11, "bold"),
            text_color=("gray25", "gray70"),
            anchor="w",
        )
        self.preview_caption.pack(anchor="w", padx=8, pady=(6, 2))
        _pbg = self._preview_inner_bg()
        _pfg = self._preview_inner_fg()
        self.preview_inner = tk.Frame(self.preview_frame, highlightthickness=0, bd=0, bg=_pbg)
        self.preview_inner.pack(fill="both", expand=True, padx=6, pady=(0, 6))
        self.preview_tk_label = tk.Label(
            self.preview_inner,
            text="上のファイル一覧で名前を\nクリックすると表示されます",
            fg=_pfg,
            bg=_pbg,
            font=("Segoe UI", 10),
            justify="center",
        )
        self.preview_tk_label.pack(expand=True)
        self.preview_frame.pack_propagate(False)
        try:
            _opt_canvas = self.options_frame._canvas
            self.preview_frame.lift(aboveThis=_opt_canvas)
            self.preview_caption.lift(aboveThis=self.preview_frame._canvas)
            self.preview_inner.lift(aboveThis=self.preview_frame._canvas)
        except Exception:
            pass

        self.size_w_entry = ctk.CTkEntry(self.size_frame, width=50)
        self.size_w_entry.insert(0, "1000")
        self.size_w_entry.pack(side="left")
        
        self.size_x_label = ctk.CTkLabel(self.size_frame, text=" x ")
        self.size_x_label.pack(side="left")

        self.size_h_entry = ctk.CTkEntry(self.size_frame, width=50)
        self.size_h_entry.insert(0, "1000")
        self.size_h_entry.pack(side="left")

        self.size_px_label = ctk.CTkLabel(self.size_frame, text=" px")
        self.size_px_label.pack(side="left")

        # 出力形式選択
        self.format_label = ctk.CTkLabel(self.size_frame, text="  出力形式:")
        self.format_label.pack(side="left", padx=(10, 5))

        self.format_option = ctk.CTkOptionMenu(
            self.size_frame, 
            values=["自動", "JPEG", "PNG"],
            width=80
        )
        self.format_option.set("自動")
        self.format_option.pack(side="left")

        # 背景色選択（1 行目：基本 3 種／2 行目：カスタム・グラデーション）
        self.bg_label = ctk.CTkLabel(self.options_frame, text="背景色:", font=("Helvetica", 12))
        self.bg_label.grid(row=1, column=0, padx=(0, 10), pady=5, sticky="nw")

        self.bg_radio_var = tk.StringVar(value="白抜き")
        self.bg_radio_frame = ctk.CTkFrame(self.options_frame, fg_color="transparent")
        self.bg_radio_frame.grid(row=1, column=1, sticky="ew", pady=5)

        self.bg_row_basic = ctk.CTkFrame(self.bg_radio_frame, fg_color="transparent")
        self.bg_row_basic.pack(fill="x", anchor="w")
        _bg_rb_font = ("Helvetica", 12)
        for _val in ("白抜き", "透明", "グレー"):
            ctk.CTkRadioButton(
                self.bg_row_basic,
                text=_val,
                variable=self.bg_radio_var,
                value=_val,
                font=_bg_rb_font,
                command=self._on_bg_radio_command,
            ).pack(side="left", padx=(0, 14), pady=0)

        self.bg_row_extra = ctk.CTkFrame(self.bg_radio_frame, fg_color="transparent")
        self.bg_row_extra.pack(fill="x", anchor="w", pady=(8, 0))
        for _val in ("カスタム", "グラデーション"):
            ctk.CTkRadioButton(
                self.bg_row_extra,
                text=_val,
                variable=self.bg_radio_var,
                value=_val,
                font=_bg_rb_font,
                command=self._on_bg_radio_command,
            ).pack(side="left", padx=(0, 14), pady=0)

        # カラーツール用フレーム (回り込ませて下の行へ)
        self.color_tools_frame = ctk.CTkFrame(self.options_frame, fg_color="transparent")
        # 初期状態は「白抜き」なのでgridしない
        
        self.custom_bg_color = None
        self.custom_color_preview = ctk.CTkButton(
            self.color_tools_frame, text="", width=30, height=28, 
            command=self.pick_custom_color,
            fg_color="gray50"
        )
        
        self.grad_color1 = (240, 240, 240) # Gray
        self.grad_color2 = (255, 255, 255) # White
        self.grad_color1_btn = ctk.CTkButton(
            self.color_tools_frame, text="1", width=30, height=28,
            fg_color="#F0F0F0", text_color="black", command=self.pick_grad1
        )
        self.grad_color2_btn = ctk.CTkButton(
            self.color_tools_frame, text="2", width=30, height=28,
            fg_color="#FFFFFF", text_color="black", command=self.pick_grad2
        )
        self.grad_dir_menu = ctk.CTkOptionMenu(
            self.color_tools_frame, values=["↓ 縦", "→ 横"], width=60
        )
        self.grad_dir_menu.set("↓ 縦")
        
        # 影の追加
        self.shadow_var = tk.BooleanVar(value=False)
        self.shadow_checkbox = ctk.CTkCheckBox(self.options_frame, text="自然な影を追加", variable=self.shadow_var)
        self.shadow_checkbox.grid(row=3, column=1, pady=10, sticky="w")

        # 自動補正
        self.auto_correct_var = tk.BooleanVar(value=True)
        self.auto_correct_checkbox = ctk.CTkCheckBox(self.options_frame, text="色調を自動補正", variable=self.auto_correct_var)
        self.auto_correct_checkbox.grid(row=4, column=1, pady=(0, 10), sticky="w")

        # モデル選択
        self.model_label = ctk.CTkLabel(self.options_frame, text="処理モデル:", font=("Helvetica", 12))
        self.model_label.grid(row=5, column=0, padx=(0, 10), pady=(0, 5), sticky="w")
        
        self.model_option = ctk.CTkOptionMenu(
            self.options_frame, 
            values=["u2net (高精度)", "u2netp (高速)"],
            width=150
        )
        self.model_option.set("u2net (高精度)")
        self.model_option.grid(row=5, column=1, pady=(0, 5), sticky="w")

        try:
            _oc = self.options_frame._canvas
            for w in (
                self.size_label,
                self.size_frame,
                self.bg_label,
                self.bg_radio_frame,
                self.shadow_checkbox,
                self.auto_correct_checkbox,
                self.model_label,
                self.model_option,
            ):
                w.lift(aboveThis=_oc)
        except Exception:
            pass

        # 処理開始ボタン
        self.process_button = ctk.CTkButton(
            self,
            text="一括処理開始",
            command=self.start_processing,
            state="disabled",
            height=MAIN_ACTION_BUTTON_HEIGHT,
            fg_color=MAIN_ACTION_BUTTON_FG,
            hover_color=MAIN_ACTION_BUTTON_HOVER,
        )
        self.process_button.pack(fill="x", padx=20, pady=5)

        # プログレスバー
        self.progressbar = ctk.CTkProgressBar(self, orientation="horizontal", width=400)
        self.progressbar.set(0)
        self.progressbar.pack(pady=5, padx=20)

        # ステータスラベル
        self.status_label = ctk.CTkLabel(self, text="待機中", font=("Helvetica", 10))
        self.status_label.pack(pady=(0, 10))

        # ドラッグ＆ドロップの登録
        self.drop_area.drop_target_register(DND_FILES)
        self.drop_area.dnd_bind('<<Drop>>', self.handle_drop)

        # メッセージキューの初期化 (UI更新用)
        self.message_queue = queue.Queue()
        self._batch_process = None
        self._mp_result_queue = None
        self.after(100, self.check_queue)

        self.protocol("WM_DELETE_WINDOW", self._on_app_closing)

        self.refresh_file_list()

    def _app_icon_path(self):
        if getattr(sys, "frozen", False):
            p = os.path.join(sys._MEIPASS, "icon.ico")
        else:
            p = os.path.join(os.path.dirname(os.path.abspath(__file__)), "icon.ico")
        return p if os.path.isfile(p) else None

    def _apply_window_icon(self, window):
        """メイン・子ウィンドウのタイトルバーアイコン（Windows: .ico）。"""
        path = self._app_icon_path()
        if not path:
            return
        try:
            window.iconbitmap(path)
        except tk.TclError:
            pass

    def _preview_inner_bg(self):
        mode = ctk.get_appearance_mode()
        if mode == "Dark":
            return "#2b2b2b"
        if mode == "Light":
            return "#d4d4d4"
        try:
            import darkdetect

            if darkdetect.isDark():
                return "#2b2b2b"
        except Exception:
            pass
        return "#d4d4d4"

    def _preview_inner_fg(self):
        mode = ctk.get_appearance_mode()
        if mode == "Dark":
            return "#b0b0b0"
        if mode == "Light":
            return "#404040"
        try:
            import darkdetect

            if darkdetect.isDark():
                return "#b0b0b0"
        except Exception:
            pass
        return "#404040"

    def _rounded_font_family(self) -> str:
        cached = getattr(self, "_cached_rounded_family", None)
        if cached is not None:
            return cached
        try:
            available = set(tkfont.families(self))
            for name in _ROUNDED_UI_FONT_CANDIDATES:
                if name in available:
                    self._cached_rounded_family = name
                    return name
        except tk.TclError:
            pass
        self._cached_rounded_family = "Segoe UI"
        return self._cached_rounded_family

    def _rounded_ui_font(self, size: int, weight: str = "normal"):
        try:
            return ctk.CTkFont(
                family=self._rounded_font_family(), size=size, weight=weight
            )
        except Exception:
            return ctk.CTkFont(size=size, weight=weight)

    def _app_base_dir(self):
        if getattr(sys, "frozen", False):
            return getattr(sys, "_MEIPASS", os.path.dirname(os.path.abspath(sys.executable)))
        return os.path.dirname(os.path.abspath(__file__))

    def _resolve_mashiro_top_banner_path(self):
        """WP テーマと同じ mashiro-top-banner.png を探す（開発時はテーマ直参照も可）。"""
        base = self._app_base_dir()
        candidates = [os.path.join(base, "assets", "mashiro-top-banner.png")]
        if not getattr(sys, "frozen", False):
            theme_png = os.path.join(
                os.path.dirname(base),
                "mashiro-tools-lab",
                "wp-content",
                "themes",
                "mashiro-tools-lab-theme",
                "assets",
                "images",
                "mashiro-top-banner.png",
            )
            candidates.append(theme_png)
        for p in candidates:
            if p and os.path.isfile(p):
                return p
        return None

    def _resolve_hero_banner_bg_path(self):
        """テーマの hero-banner-bg-night-snow.png（景色）。無ければ合成背景のみ。"""
        base = self._app_base_dir()
        candidates = [os.path.join(base, "assets", "hero-banner-bg-night-snow.png")]
        if not getattr(sys, "frozen", False):
            theme_png = os.path.join(
                os.path.dirname(base),
                "mashiro-tools-lab",
                "wp-content",
                "themes",
                "mashiro-tools-lab-theme",
                "assets",
                "images",
                "hero-banner-bg-night-snow.png",
            )
            candidates.append(theme_png)
        for p in candidates:
            if p and os.path.isfile(p):
                return p
        return None

    def _try_banner_font(self, size: int, bold: bool = False):
        windir = os.environ.get("WINDIR", r"C:\Windows")
        entries = []
        if bold:
            entries.extend(
                [
                    ("meiryob.ttc", 0),
                    ("YuGothB.ttc", 0),
                    ("msyhbd.ttc", 0),
                ]
            )
        entries.extend(
            [
                ("meiryo.ttc", 0),
                ("YuGothR.ttc", 0),
                ("YuGothM.ttc", 0),
                ("msgothic.ttc", 0),
                ("msyh.ttc", 0),
            ]
        )
        for name, idx in entries:
            p = os.path.join(windir, "Fonts", name)
            if os.path.isfile(p):
                try:
                    return ImageFont.truetype(p, size, index=idx)
                except OSError:
                    continue
        return ImageFont.load_default()

    def _try_rounded_pil_font(self, size: int, bold: bool = False):
        """進捗バナー用。UD デジタル教科書体など丸みのあるフォントを優先。"""
        windir = os.environ.get("WINDIR", r"C:\Windows")
        fonts_dir = os.path.join(windir, "Fonts")
        files = []
        if bold:
            files.extend(
                [
                    "UDDigiKyokashoN-B.ttc",
                    "UDDigiKyokashoNK-B.ttc",
                    "UDDigiKyokashoNP-B.ttc",
                ]
            )
        files.extend(
            [
                "UDDigiKyokashoN-R.ttc",
                "UDDigiKyokashoNK-R.ttc",
                "UDDigiKyokashoNP-R.ttc",
                "UDDigiKyokashoN-R-01.ttf",
            ]
        )
        for fname in files:
            p = os.path.join(fonts_dir, fname)
            if os.path.isfile(p):
                try:
                    return ImageFont.truetype(p, size, index=0)
                except OSError:
                    continue
        return self._try_banner_font(size, bold=bold)

    @staticmethod
    def _text_line_height(font, text: str) -> int:
        if hasattr(font, "getbbox"):
            b = font.getbbox(text)
            return max(1, b[3] - b[1])
        return 14

    def _synthetic_night_snow_background(self, w: int, h: int) -> Image.Image:
        """テーマ画像が無いときの夜・雪・月明かり風（サイトのヒーローに近いトーン）。"""
        base = Image.new("RGBA", (w, h), (13, 21, 40, 255))
        glow = Image.new("RGBA", (w, h), (0, 0, 0, 0))
        dr = ImageDraw.Draw(glow)
        dr.ellipse(
            (int(-w * 0.08), int(-h * 0.45), int(w * 0.52), int(h * 0.9)),
            fill=(175, 216, 250, 62),
        )
        glow = glow.filter(ImageFilter.GaussianBlur(radius=14))
        base = Image.alpha_composite(base, glow)
        glow2 = Image.new("RGBA", (w, h), (0, 0, 0, 0))
        dr2 = ImageDraw.Draw(glow2)
        dr2.ellipse(
            (int(w * 0.35), int(h * 0.55), int(w * 1.05), int(h * 1.15)),
            fill=(80, 110, 160, 35),
        )
        glow2 = glow2.filter(ImageFilter.GaussianBlur(radius=22))
        base = Image.alpha_composite(base, glow2)
        rnd = random.Random(42)
        px = base.load()
        for _ in range(max(80, w * h // 50)):
            x, y = rnd.randint(0, w - 1), rnd.randint(0, h - 1)
            r, g, b, a = px[x, y]
            if rnd.random() < 0.5:
                px[x, y] = (
                    min(255, r + rnd.randint(28, 55)),
                    min(255, g + rnd.randint(32, 58)),
                    min(255, b + rnd.randint(38, 62)),
                    a,
                )
        return base

    def _load_hero_bg_cover(self, path: str, w: int, h: int) -> Image.Image:
        """CSS background-size: cover に近い切り抜き。テーマは景色を scaleX(-1) しているので合わせる。"""
        im = Image.open(path).convert("RGBA")
        im = im.transpose(Image.FLIP_LEFT_RIGHT)
        sw, sh = im.size
        scale = max(w / sw, h / sh)
        nw, nh = max(1, int(sw * scale)), max(1, int(sh * scale))
        im = im.resize((nw, nh), Image.Resampling.LANCZOS)
        left = (nw - w) // 2
        top = int((nh - h) * 0.38)
        top = max(0, min(top, nh - h))
        left = max(0, min(left, nw - w))
        return im.crop((left, top, left + w, top + h))

    def _apply_hero_soft_overlays(self, im: Image.Image) -> Image.Image:
        """テーマの ::after に近い、わずかなトーン圧縮。"""
        w, h = im.size
        shade = Image.new("RGBA", (w, h), (8, 12, 26, 44))
        return Image.alpha_composite(im, shade)

    def _compose_progress_hero_banner_pil(
        self,
        char_rgba: Image.Image | None,
        width: int,
        height: int,
        include_processing_line: bool,
        *,
        layout_scale: float = 1.0,
    ) -> Image.Image:
        s = float(layout_scale)
        bg_path = self._resolve_hero_banner_bg_path()
        if bg_path:
            try:
                base = self._load_hero_bg_cover(bg_path, width, height)
            except Exception:
                base = self._synthetic_night_snow_background(width, height)
        else:
            base = self._synthetic_night_snow_background(width, height)
        base = self._apply_hero_soft_overlays(base)

        font_badge = self._try_rounded_pil_font(max(8, int(round(10 * s))))
        font_title = self._try_rounded_pil_font(max(11, int(round(15 * s))), bold=True)
        font_soft = self._try_rounded_pil_font(max(7, int(round(9 * s))), bold=True)
        font_hint = self._try_rounded_pil_font(max(8, int(round(11 * s))))
        draw = ImageDraw.Draw(base)

        badge_text = "MASHIRO HAKASE LAB"
        bx0, by0 = int(round(8 * s)), int(round(8 * s))
        try:
            tw = draw.textlength(badge_text, font=font_badge)
        except AttributeError:
            tw = font_badge.getlength(badge_text)
        th = self._text_line_height(font_badge, badge_text)
        pad_x, pad_y = int(round(10 * s)), int(round(5 * s))
        bx1, by1 = bx0 + int(tw) + pad_x * 2, by0 + th + pad_y * 2
        rr = max(4, int(round(9 * s)))
        draw.rounded_rectangle(
            (bx0, by0, bx1, by1),
            radius=rr,
            fill=(26, 51, 88, 255),
            outline=(90, 159, 212, 255),
            width=max(1, int(round(1 * s))),
        )
        draw.text((bx0 + pad_x, by0 + pad_y), badge_text, font=font_badge, fill=(216, 236, 255, 255))

        y = by1 + int(round(8 * s))
        margin_x = int(round(10 * s))
        line_gap = int(round(5 * s))
        for line, font, color in (
            ("ましろAIツール研究所", font_title, (255, 255, 255, 255)),
            (SOFTWARE_DISPLAY_NAME, font_soft, (200, 216, 255, 255)),
        ):
            draw.text((margin_x, y), line, font=font, fill=color)
            y += self._text_line_height(font, line) + line_gap
        if include_processing_line:
            draw.text((margin_x, y), "画像を処理しています…", font=font_hint, fill=(168, 184, 232, 255))

        if char_rgba is not None:
            ch = char_rgba.copy()
            if ch.mode != "RGBA":
                ch = ch.convert("RGBA")
            cw, chh = int(round(118 * s)), int(round(108 * s))
            ch.thumbnail((cw, chh), Image.Resampling.LANCZOS)
            cx = width - ch.width - int(round(6 * s))
            cy = height - ch.height - int(round(5 * s))
            base.paste(ch, (cx, cy), ch)

        return base

    def _pack_progress_banner_text_column(self, parent, include_processing_line=True):
        """トップバナー左カラム相当：バッジ・研究所名・（任意）処理中文言。"""
        badge_wrap = ctk.CTkFrame(
            parent,
            fg_color="#1a3358",
            corner_radius=10,
            border_width=1,
            border_color="#5a9fd4",
        )
        badge_wrap.pack(anchor="w", pady=(0, 6))
        ctk.CTkLabel(
            badge_wrap,
            text="MASHIRO HAKASE LAB",
            font=self._rounded_ui_font(10, weight="bold"),
            text_color="#d8ecff",
        ).pack(padx=10, pady=(4, 4))
        ctk.CTkLabel(
            parent,
            text="ましろAIツール研究所",
            font=self._rounded_ui_font(15, weight="bold"),
            text_color="#ffffff",
            wraplength=260,
            justify="left",
            anchor="w",
        ).pack(anchor="w", fill="x")
        ctk.CTkLabel(
            parent,
            text=SOFTWARE_DISPLAY_NAME,
            font=self._rounded_ui_font(11, weight="bold"),
            text_color="#c8d8ff",
            wraplength=280,
            justify="left",
            anchor="w",
        ).pack(anchor="w", pady=(4, 0))
        if include_processing_line:
            ctk.CTkLabel(
                parent,
                text="画像を処理しています…",
                font=self._rounded_ui_font(11),
                text_color="#a8b8e8",
            ).pack(anchor="w", pady=(6, 0))

    def _pack_progress_banner_text_fallback(self, outer):
        """PIL 合成に失敗したときのテキストのみバナー。"""
        pad = ctk.CTkFrame(outer, fg_color="transparent")
        pad.pack(fill="x", padx=10, pady=(10, 10))
        self._pack_progress_banner_text_column(pad, include_processing_line=True)

    def _open_mashirotools_top(self, event=None):
        webbrowser.open(MASHIRO_TOOLS_TOP_URL)

    def _add_progress_banner_site_link(self, outer, ps: float):
        """進捗バナー枠内に研究所サイトトップへのリンクを置く。"""
        link_fs = max(10, int(round(11 * ps)))
        try:
            fnt = ctk.CTkFont(size=link_fs, underline=True)
        except TypeError:
            fnt = ctk.CTkFont(size=link_fs)
        lab = ctk.CTkLabel(
            outer,
            text="mashirotools.net（研究所トップへ）",
            font=fnt,
            text_color="#9ec8ff",
            cursor="hand2",
        )
        lab.pack(
            pady=(0, int(round(6 * ps))),
            padx=int(round(8 * ps)),
            anchor="w",
        )
        lab.bind("<Button-1>", self._open_mashirotools_top)
        self._progress_banner_site_link = lab

    def _embed_mashiro_lab_banner_in_progress(self, progress_win):
        """景色（ファイルまたは合成）＋テキスト＋キャラを1枚にしたヒーロー帯。"""
        self._progress_banner_photo = None
        ps = PROGRESS_DIALOG_SCALE
        outer = ctk.CTkFrame(
            progress_win,
            fg_color="#0d1528",
            corner_radius=int(round(12 * ps)),
            border_width=max(1, int(round(1 * ps))),
            border_color="#2d3f6e",
        )
        outer.pack(
            fill="x",
            padx=int(round(12 * ps)),
            pady=(int(round(12 * ps)), int(round(6 * ps))),
        )
        w, h = int(round(322 * ps)), int(round(136 * ps))
        char_im = None
        banner_path = self._resolve_mashiro_top_banner_path()
        if banner_path:
            try:
                char_im = Image.open(banner_path).convert("RGBA")
            except Exception:
                char_im = None
        try:
            final = self._compose_progress_hero_banner_pil(
                char_im,
                w,
                h,
                include_processing_line=True,
                layout_scale=ps,
            )
            self._progress_banner_photo = ImageTk.PhotoImage(final)
            ip = int(round(2 * ps))
            tk.Label(
                outer,
                image=self._progress_banner_photo,
                highlightthickness=0,
                bd=0,
                bg="#0d1528",
            ).pack(padx=ip, pady=ip)
        except Exception:
            self._progress_banner_photo = None
            self._pack_progress_banner_text_fallback(outer)

        self._add_progress_banner_site_link(outer, ps)

    def apply_max_files(self, paths):
        """重複除去のうえ最大件数に制限する。"""
        uniq = []
        seen = set()
        for p in paths:
            if not p:
                continue
            key = os.path.normcase(os.path.normpath(p))
            if key in seen:
                continue
            seen.add(key)
            uniq.append(os.path.normpath(p))
        if len(uniq) > MAX_SELECTED_FILES:
            trimmed = uniq[:MAX_SELECTED_FILES]
            messagebox.showwarning(
                "件数制限",
                f"一度に選べるのは最大 {MAX_SELECTED_FILES} 件です。\n先頭 {MAX_SELECTED_FILES} 件のみ取り込みました。",
            )
            return trimmed
        return uniq

    def refresh_file_list(self):
        for w in self.file_list_scroll.winfo_children():
            w.destroy()
        if not self.selected_files:
            ctk.CTkLabel(
                self.file_list_scroll,
                text="（なし）",
                font=("Segoe UI", 10),
                text_color=("gray45", "gray60"),
                anchor="w",
            ).pack(anchor="w", padx=4, pady=4)
            self._clear_preview_now()
            return
        for path in self.selected_files:
            base = os.path.basename(path)
            btn = ctk.CTkButton(
                self.file_list_scroll,
                text=base,
                anchor="w",
                height=28,
                font=ctk.CTkFont(family="Segoe UI", size=11),
                fg_color=("gray86", "gray20"),
                hover_color=("gray75", "gray30"),
                text_color=("gray10", "#DCE4EE"),
                border_width=0,
                command=lambda p=path: self.on_file_list_click(p),
            )
            btn.pack(fill="x", pady=(0, 3))

    def on_file_list_click(self, path):
        self._show_preview_for_path(path)

    def _clear_preview_now(self):
        self._preview_photo_ref = None
        ibg = self._preview_inner_bg()
        fg = self._preview_inner_fg()
        self.preview_inner.configure(bg=ibg)
        self.preview_tk_label.configure(
            image="",
            text="上のファイル一覧で名前を\nクリックすると表示されます",
            bg=ibg,
            fg=fg,
        )

    def _show_preview_for_path(self, path):
        ibg = self._preview_inner_bg()
        self.preview_inner.configure(bg=ibg)
        if not os.path.isfile(path):
            self._preview_photo_ref = None
            self.preview_tk_label.configure(
                image="",
                text="（ファイルがありません）",
                bg=ibg,
                fg=self._preview_inner_fg(),
            )
            return
        try:
            if path not in self._thumb_cache:
                im = Image.open(path)
                if im.mode not in ("RGB", "RGBA"):
                    im = im.convert("RGBA" if im.mode in ("P", "LA") else "RGB")
                im = im.copy()
                im.thumbnail((248, 248), Image.Resampling.LANCZOS)
                self._thumb_cache[path] = im
            thumb = self._thumb_cache[path].copy()
            self._preview_photo_ref = ImageTk.PhotoImage(thumb)
            self.preview_tk_label.configure(image=self._preview_photo_ref, text="", bg=ibg)
        except Exception:
            self._preview_photo_ref = None
            self.preview_tk_label.configure(
                image="",
                text="（プレビュー不可）",
                bg=ibg,
                fg=self._preview_inner_fg(),
            )

    def _on_bg_radio_command(self):
        self.on_bg_option_change(self.bg_radio_var.get())

    def on_bg_option_change(self, value):
        for w in self.color_tools_frame.winfo_children():
            w.grid_forget()
            
        if value in ["カスタム", "グラデーション"]:
            self.color_tools_frame.grid(row=2, column=1, pady=(0, 5), sticky="w")
            try:
                self.color_tools_frame.lift(aboveThis=self.options_frame._canvas)
            except Exception:
                pass
        else:
            self.color_tools_frame.grid_forget()
            
        if value == "カスタム":
            self.custom_color_preview.grid(row=0, column=0)
            if not self.custom_bg_color:
                self.pick_custom_color()
        elif value == "グラデーション":
            self.grad_color1_btn.grid(row=0, column=0, padx=2)
            self.grad_color2_btn.grid(row=0, column=1, padx=2)
            self.grad_dir_menu.grid(row=0, column=2, padx=(5,0))

    def pick_custom_color(self):
        from tkinter import colorchooser
        color = colorchooser.askcolor(title="カスタム背景色を選択")
        if color[0]:  
            self.custom_bg_color = tuple(map(int, color[0]))
            self.custom_color_preview.configure(fg_color=color[1])
        else:
            if not self.custom_bg_color:
                self.bg_radio_var.set("白抜き")
                self.on_bg_option_change("白抜き")
                
    def pick_grad1(self):
        from tkinter import colorchooser
        color = colorchooser.askcolor(title="開始色を選択", color="#F0F0F0")
        if color[0]:
            self.grad_color1 = tuple(map(int, color[0]))
            self.grad_color1_btn.configure(fg_color=color[1])
            
    def pick_grad2(self):
        from tkinter import colorchooser
        color = colorchooser.askcolor(title="終了色を選択", color="#FFFFFF")
        if color[0]:
            self.grad_color2 = tuple(map(int, color[0]))
            self.grad_color2_btn.configure(fg_color=color[1])

    def select_files(self):
        files = filedialog.askopenfilenames(
            title="画像を選択",
            filetypes=[("Image files", "*.jpg *.jpeg *.png *.webp")]
        )
        if files:
            self.selected_files = self.apply_max_files([os.path.normpath(f) for f in files])
            self.update_ui_after_selection()

    def handle_drop(self, event):
        raw = self.tk.splitlist(event.data)
        paths = []
        for item in raw:
            p = item.strip().strip("{}")
            if p and os.path.isfile(p):
                paths.append(os.path.normpath(p))
        valid_files = [f for f in paths if f.lower().endswith(('.jpg', '.jpeg', '.png', '.webp'))]
        if valid_files:
            self.selected_files = self.apply_max_files(valid_files)
            self.update_ui_after_selection()

    def update_ui_after_selection(self):
        n = len(self.selected_files)
        self.sub_label.configure(text=f"{n} 個のファイルが選択されました（最大 {MAX_SELECTED_FILES} 件）")
        self.process_button.configure(state="normal" if n else "disabled")
        self.status_label.configure(text="処理の準備ができました" if n else "待機中")
        self._thumb_cache = {}
        self.refresh_file_list()

    def check_queue(self):
        try:
            while True:
                msg = self.message_queue.get_nowait()
                self._dispatch_queue_message(msg)
        except queue.Empty:
            pass
        mpq = getattr(self, "_mp_result_queue", None)
        if mpq is not None:
            try:
                while True:
                    msg = mpq.get_nowait()
                    self._dispatch_queue_message(msg)
            except queue.Empty:
                pass
        self.after(100, self.check_queue)

    def _dispatch_queue_message(self, msg):
        msg_type = msg.get("type")
        txt = msg.get("text", "")
        if msg_type == "progress":
            self.status_label.configure(text=txt)
            if hasattr(self, "pop_status") and self.pop_status.winfo_exists():
                self.pop_status.configure(text=txt)
            if "value" in msg:
                val = msg["value"]
                self.progressbar.set(val)
                if hasattr(self, "pop_progress") and self.pop_progress.winfo_exists():
                    self.pop_progress.set(val)
        elif msg_type == "info":
            self.status_label.configure(text=txt)
            if hasattr(self, "pop_status") and self.pop_status.winfo_exists():
                self.pop_status.configure(text=txt)
        elif msg_type == "success":
            self.status_label.configure(text="すべての処理が完了しました")
            self._close_progress_window()
            zip_path = msg.get("output_zip") or ""
            self._show_batch_success_dialog(txt, zip_path)
        elif msg_type == "aborted":
            self.status_label.configure(text="処理を中断しました")
            self._close_progress_window()
            self.finish_processing()
        elif msg_type == "error":
            self.status_label.configure(text="エラーが発生しました")
            self._close_progress_window()
            messagebox.showerror("エラー", txt)
            self.finish_processing()

    def clear_file_selection_after_success(self):
        """一括処理がエラーなく完了したあと、取り込んだファイル一覧と関連キャッシュを消す。"""
        self.selected_files = []
        self._thumb_cache = {}
        self.sub_label.configure(
            text=f"画像を選択またはドラッグ＆ドロップ（最大 {MAX_SELECTED_FILES} 件）"
        )
        self.process_button.configure(state="disabled")
        self.status_label.configure(text="待機中")
        self.refresh_file_list()

    def _open_containing_folder(self, file_path):
        """ZIP などのファイルが保存されているフォルダを OS のファイルマネージャで開く。"""
        try:
            path = os.path.abspath(file_path)
            folder = os.path.dirname(path)
            if not os.path.isdir(folder):
                messagebox.showerror("エラー", "保存先フォルダが見つかりません。")
                return
            system = platform.system()
            if system == "Windows":
                os.startfile(folder)
            elif system == "Darwin":
                subprocess.run(["open", folder], check=False)
            else:
                subprocess.run(["xdg-open", folder], check=False)
        except Exception:
            messagebox.showerror("エラー", "フォルダを開けませんでした。")

    def _show_batch_success_dialog(self, text, zip_path):
        """処理完了を伝え、保存フォルダを開くボタン付きのダイアログを表示する。"""
        win = ctk.CTkToplevel(self)
        win.title("成功")
        self._apply_window_icon(win)
        win.transient(self)
        win.resizable(False, False)
        win.geometry("440x220")

        ctk.CTkLabel(
            win,
            text=text,
            wraplength=400,
            justify="left",
            anchor="w",
            font=("Segoe UI", 12),
        ).pack(padx=20, pady=(20, 12), anchor="w")

        btn_frame = ctk.CTkFrame(win, fg_color="transparent")
        btn_frame.pack(pady=(0, 16))

        zip_ok = bool(zip_path and os.path.isfile(os.path.abspath(zip_path)))

        def on_done():
            try:
                if win.winfo_exists():
                    win.destroy()
            except tk.TclError:
                pass
            self.finish_processing()
            self.clear_file_selection_after_success()

        def on_open_folder():
            if zip_ok:
                self._open_containing_folder(zip_path)

        open_btn = ctk.CTkButton(
            btn_frame,
            text="保存フォルダを開く",
            command=on_open_folder,
            width=168,
            fg_color=("#2980b9", "#1f538d"),
            hover_color=("#2471a3", "#14375e"),
        )
        open_btn.pack(side="left", padx=(0, 8))
        if not zip_ok:
            open_btn.configure(state="disabled")

        ok_btn = ctk.CTkButton(btn_frame, text="OK", command=on_done, width=100)
        ok_btn.pack(side="left", padx=0)

        win.protocol("WM_DELETE_WINDOW", on_done)
        win.update_idletasks()
        sw = max(440, win.winfo_reqwidth())
        sh = max(220, win.winfo_reqheight())
        self._center_toplevel_on_main(win, sw, sh)
        win.focus_force()
        try:
            win.lift()
        except tk.TclError:
            pass

    def finish_processing(self):
        self._reap_batch_process()
        self.process_button.configure(state="normal")
        self.select_button.configure(state="normal")
        self.progressbar.set(0)

    def _reap_batch_process(self):
        p = getattr(self, "_batch_process", None)
        if p is not None:
            if p.is_alive():
                p.join(timeout=2.0)
            self._batch_process = None
        self._mp_result_queue = None

    def _terminate_batch_process(self):
        p = getattr(self, "_batch_process", None)
        if p is not None and p.is_alive():
            p.terminate()
            p.join(timeout=8.0)
        self._batch_process = None
        self._mp_result_queue = None

    def _center_toplevel_on_main(self, win, width: int, height: int) -> None:
        """メインウィンドウ（このアプリ）の中央に Toplevel を配置する。"""
        try:
            self.update_idletasks()
            win.update_idletasks()
            px = self.winfo_rootx()
            py = self.winfo_rooty()
            pw = self.winfo_width()
            ph = self.winfo_height()
            if pw <= 1 or ph <= 1:
                pw = max(self.winfo_reqwidth(), 400)
                ph = max(self.winfo_reqheight(), 300)
            x = int(px + (pw - width) / 2)
            y = int(py + (ph - height) / 2)
            win.geometry(f"{int(width)}x{int(height)}+{x}+{y}")
        except tk.TclError:
            try:
                win.geometry(f"{int(width)}x{int(height)}")
            except tk.TclError:
                pass

    def _close_progress_window(self):
        if not hasattr(self, "progress_win"):
            return
        try:
            if self.progress_win.winfo_exists():
                try:
                    self.progress_win.grab_release()
                except tk.TclError:
                    pass
                self.progress_win.destroy()
        except tk.TclError:
            pass

    def _on_app_closing(self):
        self._terminate_batch_process()
        self._close_progress_window()
        try:
            self.quit()
        except Exception:
            pass
        try:
            self.destroy()
        except Exception:
            pass

    def _abort_batch_from_progress(self):
        self._terminate_batch_process()
        self._close_progress_window()
        self.finish_processing()
        self.status_label.configure(text="処理を中断しました")

    def start_processing(self):
        if not self.selected_files:
            return

        output_zip = filedialog.asksaveasfilename(
            defaultextension=".zip",
            filetypes=[("ZIP files", "*.zip")],
            title="保存先(ZIP)を指定してください"
        )

        if not output_zip:
            return

        self.process_button.configure(state="disabled")
        self.select_button.configure(state="disabled")
        
        # 進捗小画面の立ち上げ
        ps = PROGRESS_DIALOG_SCALE
        self.progress_win = ctk.CTkToplevel(self)
        self.progress_win.title("処理を実行中...")
        self._apply_window_icon(self.progress_win)
        self.progress_win.geometry(f"{int(round(350 * ps))}x{int(round(348 * ps))}")
        self.progress_win.resizable(False, False)
        self.progress_win.transient(self)
        self.progress_win.protocol("WM_DELETE_WINDOW", self._abort_batch_from_progress)

        self._embed_mashiro_lab_banner_in_progress(self.progress_win)

        # 小画面内のUI
        fs = max(10, int(round(12 * ps)))
        self.pop_status = ctk.CTkLabel(
            self.progress_win, text="準備中...", font=("Helvetica", fs)
        )
        self.pop_status.pack(
            pady=(int(round(8 * ps)), int(round(5 * ps))),
        )
        self.pop_progress = ctk.CTkProgressBar(
            self.progress_win,
            orientation="horizontal",
            width=int(round(280 * ps)),
            height=max(8, int(round(8 * ps))),
        )
        self.pop_progress.set(0)
        self.pop_progress.pack(pady=int(round(10 * ps)))
        self.pop_cancel_btn = ctk.CTkButton(
            self.progress_win,
            text="中止",
            width=int(round(100 * ps)),
            fg_color=("gray70", "gray35"),
            command=self._abort_batch_from_progress,
        )
        self.pop_cancel_btn.pack(pady=(0, int(round(12 * ps))))
        # grab_set は親ウィンドウの×が効かなくなることがあるため使わない（中止ボタン／進捗の×で閉じる）
        self._center_toplevel_on_main(
            self.progress_win,
            int(round(350 * ps)),
            int(round(348 * ps)),
        )
        self.progress_win.focus_force()

        # Tk ウィジェット／変数はメインスレッドからだけ読む（別スレッドから触ると Windows で固まることがある）
        bg_val = self.bg_radio_var.get()
        if bg_val == "カスタム" and not getattr(self, "custom_bg_color", None):
            messagebox.showerror(
                "エラー",
                "カスタム背景が選ばれています。\n色を選択するか、別の背景に切り替えてください。",
            )
            self.process_button.configure(state="normal")
            self.select_button.configure(state="normal")
            self._close_progress_window()
            return

        if bg_val == "白抜き":
            bg_color = (255, 255, 255)
        elif bg_val == "グレー":
            bg_color = (240, 240, 240)
        elif bg_val == "カスタム":
            bg_color = self.custom_bg_color
        elif bg_val == "グラデーション":
            bg_color = {
                "type": "gradient",
                "color1": self.grad_color1,
                "color2": self.grad_color2,
                "direction": self.grad_dir_menu.get(),
            }
        else:
            bg_color = None

        try:
            w = int(self.size_w_entry.get())
            h = int(self.size_h_entry.get())
            if w < 1 or h < 1 or w > 8192 or h > 8192:
                raise ValueError("size out of range")
            output_size = (w, h)
        except ValueError:
            output_size = (1000, 1000)

        out_format = getattr(self, "format_option", None)
        fmt_val = out_format.get() if out_format else "自動"

        job = {
            "model_name": "u2netp" if "u2netp" in self.model_option.get() else "u2net",
            "bg_color": bg_color,
            "add_shadow": self.shadow_var.get(),
            "auto_correct": self.auto_correct_var.get(),
            "output_size": output_size,
            "fmt_val": fmt_val,
            "paths": list(self.selected_files),
        }

        self._mp_result_queue = multiprocessing.Queue()
        self._batch_process = multiprocessing.Process(
            target=run_batch_process_subprocess,
            args=(output_zip, job, self._mp_result_queue),
        )
        self._batch_process.start()

if __name__ == "__main__":
    multiprocessing.freeze_support()
    app = PhotoEditorApp()
    app.mainloop()
