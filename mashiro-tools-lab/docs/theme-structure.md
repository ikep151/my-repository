# Theme Structure

## Template Files
- `front-page.php`: top page with featured software cards.
- `archive-software.php`: software listing page.
- `single-software.php`: software detail page with purchase/download CTA.
- `page.php`: static pages (profile, contact, terms, privacy).
- `index.php`: fallback template.

## Shared Components
- `header.php` and `footer.php`: common layout shell.
- `templates/part-software-card.php`: reusable card component for software posts.

## PHP (`functions.php` + `inc/`)
- `functions.php` は `inc/*.php` を `require_once` するブートストラップのみ。
- `inc/setup-nav.php`: テーマサポート・メニュー。`inc/assets.php`: スタイル／スクリプト登録。`inc/cpt-software.php`: Software CPT・ショート説明・購入ボタン。`inc/tech-topics.php`: RSS／OGP。`inc/content.php`: 投稿アイキャッチ。`inc/profile.php`: プロフィール設定画面。`inc/mail-forms.php`: 問い合わせ・ご意見フォーム。

## Extensibility
- CTA rendering centralized in `mtl_render_purchase_buttons()`.
- External checkout URL read from `software_external_url` meta.
- Future migration path: replace CTA helper internals with WooCommerce/EDD logic.
