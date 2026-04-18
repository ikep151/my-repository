# Mashiro Tools Lab - WordPress Theme MVP

## Included
- Custom theme: `wp-content/themes/mashiro-tools-lab-theme`
- Custom post type: `software`
- Software archive and detail templates
- External checkout and download CTA
- Basic OGP meta output
- SFTP sync templates (VSCode + PowerShell/WinSCP)

## Theme Activation
1. Copy this project theme folder to your WordPress:
   - `wp-content/themes/mashiro-tools-lab-theme`
2. Open WordPress admin > Appearance > Themes.
3. Activate `Mashiro Tools Lab Theme`.
4. Open Settings > Permalinks and click Save once.

## Pages to add in WordPress (when you are ready)

Create pages as needed for your menu and site type:

- Profile / About — recommended for a personal / lab-style site
- Contact — useful if you want visitors to reach you
- Terms — add when you sell, distribute paid software, or need clear rules of use
- Privacy Policy — add when you collect personal data (forms, analytics with PII, accounts, etc.)

**You do not have to write Terms or Privacy Policy before launch** if you are not handling personal data or payments on the site. It is fine to leave them out of the menu, link a single short “About / サイトについて” page first, or publish a one-line placeholder (“現在制定中です”) and replace it later. Formal legal text should be reviewed for your jurisdiction (generators and templates are not legal advice).

Set the homepage from Settings > Reading.

### メモ（日本語）

プライバシーポリシー・利用規約は、**問い合わせフォームで個人情報を預かる・決済や会員登録がある**などのタイミングまで、無理に書かなくて大丈夫です。メニューに載せない・「現在準備中です」とだけ書いた固定ページを置いておく・後からまとめて1ページにする、でも構いません。本番用の条文が必要になったら、日本向けの生成ツールや士業への依頼を検討してください（テンプレートは法的助言ではありません）。

#### 1ページで「準備中」にする（テーマ付属テンプレート）

1. WordPress 管理画面で **固定ページを新規追加**（例: タイトル「プライバシーポリシー・利用規約」）。
2. 右サイドバー（ブロックエディタの場合はパネル）の **テンプレート** から **「プライバシー・利用規約（準備中）」** を選択。（ファイル名は `page-*.php` にしない。WordPress が階層テンプレと誤認しドロップダウンに出ないため、`template-legal-placeholder.php` を使用しています。）
3. 本文は空で公開してよい（追記したい場合だけブロックで入力すると、準備中ブロックの下に表示されます）。
4. **外観 → メニュー** で、その固定ページを **1項目だけ** 追加（以前のプライバシー・利用規約の2項目は削除）。

## Software Post Usage
1. Add new `Software` post.
2. Fill meta fields:
   - Version
   - Price Label
   - Updated At
   - External Checkout URL
   - Download URL
3. Publish.

## SFTP Sync Setup (VSCode)
1. Install VSCode extension `SFTP` by liximomo.
2. Copy `.vscode/sftp.sample.json` to `.vscode/sftp.json`.
3. Fill host, username, `privateKeyPath`, and `remotePath`.
4. Save a theme file to auto-upload.

## SFTP Sync Setup (CLI / WinSCP)
1. Install WinSCP and ensure `winscp.com` is available in PATH.
2. Run:

```powershell
.\scripts\sync-theme-sftp.ps1 `
  -HostName "your-server-host" `
  -UserName "your-username" `
  -RemoteThemePath "/path/to/public_html/wp-content/themes/mashiro-tools-lab-theme" `
  -PrivateKeyPath "C:\Users\your-user\.ssh\your_sftp_key"
```

## Notes
- Do not commit `.vscode/sftp.json` because it contains credentials.
- Register your public key on the server before first sync.

## Docs
- 2026-04-14 改修ログ（Android 実機検証 + アイコン表示調整）:
  - `docs/2026-04-14-android-and-icon-fixes-log.md`
