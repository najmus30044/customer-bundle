# Template Override Guide

The plugin supports theme-level template overrides. To override a plugin template:

1. Create a folder in your theme: `your-theme/devnajmus-bundle-builder/`.
2. Copy the desired template file from `wp-content/plugins/devnajmus-bundle-builder/templates/` into that folder, keeping the same filename.
3. Edit the copied file. Your theme copy will be used instead of the plugin's file.

Example: To override the product card template:
```
Copy: wp-content/plugins/devnajmus-bundle-builder/templates/template-product-card.php
To: wp-content/themes/your-theme/devnajmus-bundle-builder/template-product-card.php
```

Template hooks
- Templates include `do_action( 'devnbb_template_before', $context )` and `do_action( 'devnbb_template_after', $context )` so you can inject markup without fully overriding the file.

Notes
- Keep markup minimal and avoid hardcoding plugin logic — prefer using plugin functions where available.
- If you update the plugin, re-check your overridden templates for required changes.
