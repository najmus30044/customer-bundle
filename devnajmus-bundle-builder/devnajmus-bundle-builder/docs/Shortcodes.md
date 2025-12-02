# Shortcodes

## `[devnbb_bundle]`
Render a single bundle placeholder (usually used inside templates).

Usage:
```
[devnbb_bundle id="123"]
```
- `id` — optional product/post id for context.

## `[devnajmus_bundle_page]`
Render the bundle builder page.

Usage:
```
[devnajmus_bundle_page layout="grid" columns="3"]
```
Attributes:
- `layout` — `grid` (default) or `list`.
- `columns` — number of product columns in grid mode.

Examples:
- Full-width 4-column grid: `[devnajmus_bundle_page layout="grid" columns="4"]`

Notes:
- Shortcodes enqueue plugin front-end assets when rendered.
- For advanced use, you can wrap or filter output via the plugin's template hooks.
