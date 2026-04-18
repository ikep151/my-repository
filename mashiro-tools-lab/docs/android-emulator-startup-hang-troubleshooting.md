# Android Emulator `Starting up` 固定の調査メモ（2026-04-14）

`mashirotools.net` を Android Emulator 内 Chrome で開く作業中に、  
AVD が `Starting up` のまま進まず `adb devices` が `offline` になる事象が継続したため、  
実施内容と暫定回避策を記録する。

## 事象

- Device Manager 上で `Pixel_6` が `Starting up` のまま停止
- 目立ったエラーダイアログが出ない場合でも `adb devices` は以下になる
  - `emulator-5554    offline`
- 既存起動プロセスが残っていると、`already running as process xxxx` が表示される

## 環境メモ

- OS: Windows 10
- Android Emulator: 36.5.10.0
- AVD: `Pixel_6`（`x86_64` 系イメージ）
- GPU: AMD Radeon RX 570 系
- 過去クラッシュログ上で `qemu-system-x86_64.exe` と `atio6axx.dll` の関与を確認

## 実施したこと（今回）

1. AVD 設定のソフトウェア描画固定
   - `C:\Users\siked\.android\avd\Pixel_6.avd\config.ini` を調整
   - `hw.gpu.mode=swiftshader_indirect`
   - `fastboot.forceColdBoot=yes`
   - `showDeviceFrame=no`
2. 残留プロセス整理
   - `qemu-system-x86_64.exe` / `emulator.exe` / `adb.exe` を停止して再起動
3. スナップショット無効起動
   - `-no-snapshot-load -gpu swiftshader_indirect`
4. ハードウェアアクセラレーション無効起動
   - `-accel off` も試行
5. ADB 再接続
   - `adb kill-server` / `adb start-server` / `adb reconnect offline`

## 結果

- エミュレータプロセス自体は起動するが、`adb` が `offline` から回復せず
- `Pixel_6 (x86_64)` は本環境で起動ハング再現率が高い

## 原因仮説

- AMD ドライバとエミュレータ描画経路の相性
- GPU がカスタム ROM（改変 BIOS / VBIOS）構成で、標準ドライバ前提の動作から外れている可能性
- 併せて、CPU 機能差分（AVX など）による実行時不安定化の影響も疑い

## すぐ使う運用手順（再発時）

1. Device Manager で対象 AVD を停止（可能なら `Stop`）
2. `Wipe Data` 実施
3. 起動時は `-no-snapshot-load -gpu swiftshader_indirect` を優先
4. `adb devices` が `device` になるまで待機
5. `offline` 固定なら再度プロセス整理して再起動

## 次の打ち手（優先順）

1. AMD GPU ドライバ更新（最新版）
2. GPU カスタム ROM 利用時は、純正 VBIOS 構成との差分検証（可能なら一時的に標準構成で比較）
3. 低 API の `x86_64` イメージ（API 30/31）で新規 AVD 作成し比較
4. それでも `offline` 固定の場合は、実機 Android + ADB 検証へ切替

## 備考

- Windows 環境では AVD 作成時に `arm64-v8a` イメージが選べないケースがある
- その場合は `x86_64` 内で軽量構成へ寄せて検証する
