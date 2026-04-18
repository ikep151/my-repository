import PyInstaller.__main__
import os
import customtkinter
import tkinterdnd2
import rembg

# customtkinter のパスを取得
ctk_path = os.path.dirname(customtkinter.__file__)
# tkinterdnd2 のパスを取得
tkdnd_path = os.path.dirname(tkinterdnd2.__file__)

PyInstaller.__main__.run([
    'main.py',
    '--onefile',
    '--windowed',
    '--name=AIPhotoEditor',
    # customtkinter のデータを追加
    f'--add-data={ctk_path}{os.pathsep}customtkinter/',
    # tkinterdnd2 のデータを追加
    f'--add-data={tkdnd_path}{os.pathsep}tkinterdnd2/',
    # rembg と onnxruntime の依存関係をすべて収集
    '--collect-all=rembg',
    '--collect-all=onnxruntime',
    '--clean',
])
