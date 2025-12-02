# Adding a Bundle Builder Page

To create a page that displays the bundle grid:

1. Add a new WordPress page (Pages → Add New).
2. Insert the shortcode: `[devnajmus_bundle_page]`.
3. Optional attributes:
   - `layout`: `grid` or `list` (default `grid`).
   - `columns`: number of grid columns (e.g., `columns="3"`).

Example:

```
[devnajmus_bundle_page layout="grid" columns="3"]
```

You can also place the single product bundle placeholder with `[devnbb_bundle id="PRODUCT_ID"]`.

Tip: Use the theme's page templates to style the surrounding layout; the plugin's templates may be overridden in your theme's `devnajmus-bundle-builder/` folder.
