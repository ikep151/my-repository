# Mashiro Tools Lab Theme Requirements

## Goal
- Showcase original software products first.
- Guide users from software details to external checkout quickly.
- Keep implementation lightweight and easy to operate from WordPress admin.

## Required Pages
- Home (`front-page.php`)
- Software archive (`archive-software.php`)
- Software single (`single-software.php`)
- Static pages (`page.php`) for profile, contact, terms, privacy

## Content Model
- Custom post type: `software`
- Taxonomy: `software_os`
- Meta fields:
  - `software_version`
  - `software_price`
  - `software_updated_at`
  - `software_external_url`
  - `software_download_url`
  - `software_screenshots`

## UX and Conversion Requirements
- Show product cards on home and archive pages.
- Place external checkout CTA on software detail page.
- Place download CTA when URL is available.
- Keep CTA output behind reusable helper functions.

## Non-functional Requirements
- Mobile-first responsive layout.
- Basic SEO and OGP output.
- Fast rendering with minimal dependencies.
- Admin-first operation without code changes for regular updates.
