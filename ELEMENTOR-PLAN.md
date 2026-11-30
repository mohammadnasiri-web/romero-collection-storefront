# Elementor homepage plan

This document maps the current `index.html` concept to an editable Elementor and WooCommerce homepage. Keep the global design tokens in Elementor Site Settings so the owner can update colors and type once.

## Global setup

- Direction: RTL, language: Persian
- Content width: 1240–1360 px
- Background: warm ivory `#F7F4F0`
- Text: deep charcoal `#211F1D`
- Accent: muted burgundy `#7E303C`
- Supporting surface: sand `#E8DFD5`
- Typography: Vazirmatn, with a restrained serif treatment for the ROMERO wordmark
- Header and footer: reusable Theme Builder templates

## Homepage sections

1. Announcement strip. Editable short campaign message and background color.
2. Header. Editable logo, menu, search, account, favorites, and cart. Use Elementor Theme Builder and WooCommerce widgets for live cart counts.
3. Hero campaign. Editable desktop/mobile image, eyebrow, heading, copy, button label, and link. Keep text as widgets over the background image.
4. Category discovery. Four editable image cards for streetwear, casual, accessories, and shoes. Shoes may carry a “به‌زودی” badge until products are available.
5. New arrivals. WooCommerce Products widget filtered by the new-arrivals category. Product name, image, price, stock, and variation data must come from the catalog.
6. Editorial campaign. Editable wide image, heading, copy, and call to action.
7. Brand information row. Editable claims about online/in-person sales and Isfahan location. Confirm exact store details before publishing.
8. Newsletter. Connect the form to the chosen email service before accepting signups.
9. Footer. Editable navigation, verified contact information, and Instagram link.

## Responsive behavior

- Desktop: full navigation, four category cards, four product columns.
- Tablet: condensed navigation and two product columns.
- Mobile: compact header with menu, full-width hero, two category columns, two product columns, stacked information row, and full-width newsletter form.

## Elementor editability

Build each section with nested Containers and native Heading, Text Editor, Button, Image, Icon, Search, and WooCommerce widgets where possible. Use global colors and typography. Keep images, copy, links, and category selections editable from the Elementor panel. Avoid baking copy into background images. Add only short, page-scoped CSS for details unavailable in Elementor controls.

## Store functionality still to connect

- WooCommerce catalog, product attributes, sizes, prices, inventory, and product images
- Search, category filters, product detail pages, cart, checkout, payments, shipping, and returns information
- Instagram link and verified Isfahan store address/hours
- Newsletter provider and consent text

## Implementation access

The current WordPress connection exposes an unrelated electrical-equipment site and a WordPress.com fashion site without Elementor access. Install this layout on the Romero site after an Elementor-capable WordPress admin connection is available.
