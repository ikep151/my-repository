; Inno Setup 6 — AIましろりむーばー（ベータ）
; 先に PyInstaller（onedir）で dist\AIましろりむーばー\ を生成してからコンパイルしてください。
; 例: pyinstaller AI_Photo_Editor_v4.spec
; コンパイル: installer\build-installer.ps1 または ISCC.exe 本スクリプトを指定

#define MyAppRoot ".."
#define MyAppName "AIましろりむーばー"
#define MyAppVersion "1.0"
#define MyAppPublisher "ましろAIツール研究所"
#define MyAppExeName "AIましろりむーばー.exe"
#define MyAppBuildDir "AIましろりむーばー"
#define MyAppURL "https://mashirotools.net/"

[Setup]
AppId={{B5F8D920-8A4C-4E2F-9B1D-3E7A2C9F4D60}}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppVerName={#MyAppName} {#MyAppVersion}（ベータ）
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppURL}
AppSupportURL={#MyAppURL}
AppUpdatesURL={#MyAppURL}
DefaultDirName={autopf}\{#MyAppName}
DisableProgramGroupPage=yes
OutputDir={#MyAppRoot}\dist-installer
OutputBaseFilename=AI_Mashiro_Remover_Beta_Setup
SetupIconFile={#MyAppRoot}\icon.ico
Compression=lzma2
SolidCompression=yes
WizardStyle=modern
ArchitecturesInstallIn64BitMode=x64compatible
PrivilegesRequired=lowest
; ユーザー単位インストール（要望があれば admin に変更可）

[Languages]
Name: "japanese"; MessagesFile: "compiler:Languages\Japanese.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"; Flags: unchecked

[Files]
Source: "{#MyAppRoot}\dist\{#MyAppBuildDir}\*"; DestDir: "{app}"; Flags: ignoreversion recursesubdirs createallsubdirs

[Icons]
Name: "{autoprograms}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"
Name: "{autodesktop}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; Tasks: desktopicon

[Run]
Filename: "{app}\{#MyAppExeName}"; Description: "{cm:LaunchProgram,{#StringChange(MyAppName, '&', '&&')}}"; Flags: nowait postinstall skipifsilent
