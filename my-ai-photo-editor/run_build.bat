@echo off
set "PYTHON_PATH=c:\Users\siked\Desktop\my-ai-photo-editor\venv\Scripts\python.exe"
echo Cleaning old build folders...
rd /s /q build dist 2>nul
echo.
echo Building AI Photo Editor... Please wait, this may take a few minutes.
"%PYTHON_PATH%" -m PyInstaller --noconfirm --clean AI_Photo_Editor.spec
echo.
if exist "dist\AI_Photo_Editor.exe" (
    echo SUCCESS: EXE created in dist\AI_Photo_Editor.exe
) else (
    echo ERROR: EXE build failed. Please check the logs above.
)
pause
