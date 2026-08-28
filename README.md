# Publications Library Manager

A WordPress plugin to manage and display a library of PDF publications/books with cover images, descriptions, and a **masked, embedded PDF reader**. Designed in a warm Islamic-library aesthetic — cream patterned background, soft beige cards, brown typography.

**Current version: 1.2.8.** The plugin provides a settings page, a shortcode-only archive with AJAX live search, list/grid views, brand-consistent pagination, a configurable single-post slug, a configurable "Back to Publications" link, and a redesigned single page.

---

## 1. Installation

This repository *is* the plugin — its contents go directly into a plugin folder
named `publications-library-manager`.

**Option A — clone into your plugins directory:**

```bash
cd wp-content/plugins
git clone https://github.com/kanzooglobal/publications-library-manager-plugin.git publications-library-manager
```

**Option B — download a ZIP:**

1. Download this repository as a ZIP and extract it.
2. Rename the extracted folder to `publications-library-manager`.
3. Copy that folder into `wp-content/plugins/`.

**Then, either way:**

1. Go to **WordPress Admin → Plugins** and **Activate** the plugin.
2. A new **Publications** menu appears in the sidebar.
3. Open **Publications → Settings** and set your options (see §5).

*(Upgrading from an earlier version? Permalinks re-flush automatically on the first page load — no manual reactivation needed.)*

---

## 2. Adding a Publication

1. **Publications → Add New**.
2. Fill in:
   - **Title** — name of the book / publication.
   - **Short Description** (*Publication Details* meta box) — 1–3 sentences shown on the archive card.
   - **PDF File** — click *Upload / Choose PDF* and pick or upload a PDF.
   - **Cover Image** — use the *Featured Image* panel in the sidebar.
   - **Category** (optional) — assign a Publication Category.
   - **Order** (optional) — *Page Attributes → Order* to reorder cards manually.
3. **Publish**.

---

## 3. Displaying Publications (shortcode only)

The library is displayed **exclusively via the shortcode** — place it on any page:

```
[publications_library]
```

Then set that page as the **"Back to Publications" link** in Settings so single pages and the archive URL point back to it.

**All available attributes:**

| Attribute         | Default                    | Purpose                              |
|-------------------|----------------------------|--------------------------------------|
| `category`        | (none)                     | Slug, or comma-separated slugs       |
| `posts_per_page`  | *Settings value*           | Cards per page                       |
| `show_search`     | `yes`                      | Show / hide the search bar           |
| `show_pagination` | `yes`                      | Show / hide pagination               |
| `view`            | *Settings value*           | `list` or `grid` (initial layout)    |
| `orderby`         | `menu_order date`          | WP_Query orderby value               |
| `order`           | `ASC`                      | `ASC` or `DESC`                      |

**Examples:**

```
[publications_library]
[publications_library category="friday-sermons"]
[publications_library posts_per_page="9" view="grid"]
```

### Behaviour

- **Live AJAX search** — results filter as you type; no search button.
- **List / Grid toggle** — visitors switch layout; the choice is remembered (grid shows cover + title only). The default layout is set in Settings.
- **AJAX pagination** — brand-styled, and it also works as plain links with JavaScript disabled.

---

## 4. Single publication pages & the masked PDF reader

- Single books live at `https://yoursite.com/<slug>/book-name/` (the `<slug>` is configurable — see §5).
- The PDF is embedded and served from a **clean, masked URL** — `.../<slug>/book-name/read/` — so the raw `/wp-content/uploads/…pdf` path is never exposed in the address bar or when opening in a new tab. Downloads are named after the publication, not the upload file.
- The reader supports HTTP range requests, so large PDFs seek quickly.
- Browsers without inline PDF support fall back to an "Open in new tab" link.

---

## 5. Settings (Publications → Settings)

| Setting                        | What it does                                                                 |
|--------------------------------|------------------------------------------------------------------------------|
| **Single publication slug**    | URL base for a single book — `/<slug>/book-name/`. Default `publications`. Changing it rebuilds permalinks automatically. |
| **"Back to Publications" link**| The page (or custom URL) that the single page's back button and the bare archive URL redirect to. Set this to the page holding your shortcode. |
| **Default layout**             | `List` (cover + title + description) or `Grid` (cover + title). Visitors can still switch. |
| **Publications per page**      | Default page size when the shortcode doesn't set `posts_per_page` (1–48).    |

---

## 6. Customising Colours

All colours are CSS variables — override them in **Customizer → Additional CSS**:

```css
:root {
    --plm-brown-primary:   #4a3c2f;  /* brand primary — accents + buttons */
    --plm-brown-dark:      #4a382b;  /* body text */
    --plm-brown-soft:      #6b5847;  /* secondary text */
    --plm-brown-button:    #4a3c2f;  /* button background */
    --plm-brown-button-hv: #362b20;  /* button hover */
    --plm-cream-bg:        #f6efe6;  /* page background */
    --plm-card-bg:         #fffdfa;  /* card background */
}
```

---

## 7. Customising Templates

Theme authors can override either template by copying it into the active theme:

```
your-theme/publications-library-manager/archive-publications.php
your-theme/publications-library-manager/single-publication.php
```

The plugin picks up the theme override automatically.

---

## 8. File Structure

```
publications-library-manager/
├── publications-library-manager.php  -- bootstrap, enqueue, activation
├── includes/
│   ├── settings.php                  -- settings page + options helpers
│   ├── post-type.php                 -- CPT + taxonomy + rewrite flush
│   ├── meta-boxes.php                -- PDF + short-description meta box
│   ├── render.php                    -- shared card / pagination / results renderers
│   ├── shortcodes.php                -- [publications_library] shortcode
│   ├── rest.php                      -- REST endpoint for AJAX search / pagination
│   ├── pdf-stream.php                -- masked PDF /read/ endpoint (range support)
│   └── single-template.php           -- single routing + archive redirect
├── templates/
│   ├── archive-publications.php      -- shortcode output (toolbar + results)
│   └── single-publication.php        -- single publication + PDF viewer
└── assets/
    ├── css/publications-library.css
    └── js/publications-library.js
```

---

## 9. Requirements

- WordPress 5.8+ (REST API enabled — standard).
- PHP 7.4+.
- Pretty permalinks enabled (Settings → Permalinks) for the clean `/read/` PDF URLs. Plain permalinks fall back to `?plm_read=1` automatically.
- A theme that calls `wp_head()` / `wp_footer()` and `get_header()` / `get_footer()`.

---

## 10. Credits

Built by **Kanzoo Global** — [kanzooglobal.com](https://kanzooglobal.com).
