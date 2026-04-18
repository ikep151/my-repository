# -*- mode: python ; coding: utf-8 -*-
from PyInstaller.utils.hooks import collect_all
import os

datas = []
binaries = []
hiddenimports = []

# 主要なパッケージのみ collect_all を使う
for pkg in ['rembg', 'onnxruntime', 'pymatting', 'pooch', 'scikit-image']:
    tmp_ret = collect_all(pkg)
    datas += tmp_ret[0]
    binaries += tmp_ret[1]
    hiddenimports += tmp_ret[2]

# customtkinter と tkinterdnd2 は直接パスを指定して追加する
import customtkinter
import tkinterdnd2
ctk_path = os.path.dirname(customtkinter.__file__)
tkdnd_path = os.path.dirname(tkinterdnd2.__file__)
datas += [(ctk_path, 'customtkinter/'), (tkdnd_path, 'tkinterdnd2/')]

_spec_root = os.path.dirname(os.path.abspath(SPEC))
_assets = os.path.join(_spec_root, 'assets')
if os.path.isdir(_assets):
    datas.append((_assets, 'assets'))

_app_icon = os.path.join(_spec_root, 'icon.ico')
if os.path.isfile(_app_icon):
    datas.append((_app_icon, '.'))

a = Analysis(
    ['main.py'],
    pathex=[],
    binaries=binaries,
    datas=datas,
    hiddenimports=hiddenimports,
    hookspath=[],
    hooksconfig={},
    runtime_hooks=[],
    excludes=[],
    noarchive=False,
    optimize=0,
)
pyz = PYZ(a.pure)

exe = EXE(
    pyz,
    a.scripts,
    [],
    exclude_binaries=True,
    name='AI_Photo_Editor',
    debug=False,
    bootloader_ignore_signals=False,
    strip=False,
    upx=True,
    console=False,
    disable_windowed_traceback=False,
    argv_emulation=False,
    target_arch=None,
    codesign_identity=None,
    entitlements_file=None,
    icon=_app_icon if os.path.isfile(_app_icon) else None,
)

coll = COLLECT(
    exe,
    a.binaries,
    a.datas,
    strip=False,
    upx=True,
    upx_exclude=[],
    name='AI_Photo_Editor',
)
