@echo off
set "PYTHON_PATH=c:\Users\siked\Desktop\my-ai-photo-editor\venv\Scripts\python.exe"
set "PYINSTALLER_PATH=c:\Users\siked\Desktop\my-ai-photo-editor\venv\Scripts\pyinstaller.exe"

echo Cleaning old build folders...
rd /s /q build dist 2>nul

echo.
echo Building AI Photo Editor v4 (Fixed Theme Assets)...
"%PYINSTALLER_PATH%" --noconfirm --onedir --windowed --name=AI_Photo_Editor_v4 ^
 --add-data "c:\Users\siked\Desktop\my-ai-photo-editor\venv\Lib\site-packages\customtkinter;customtkinter/" ^
 --add-data "c:\Users\siked\Desktop\my-ai-photo-editor\venv\Lib\site-packages\tkinterdnd2;tkinterdnd2/" ^
 --collect-all rembg --collect-all onnxruntime --collect-all pymatting --collect-all pooch --collect-all scikit-image main.py

echo.
if exist "dist\AI_Photo_Editor_v4\AI_Photo_Editor_v4.exe" (
    echo SUCCESS: EXE created in dist\AI_Photo_Editor_v4\AI_Photo_Editor_v4.exe
) else (
    echo ERROR: Build failed.
)
pause
