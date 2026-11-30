# Romero Collection storefront

Homepage direction for Romero Collection, a women’s casual, sporty and streetwear label in Isfahan. The first visual pass is a responsive Persian RTL storefront with an editorial campaign, category discovery, sample product cards, search and a newsletter area.

## Preview

Open `index.html` in a browser. Product names, prices, inventory, real product photography, checkout and newsletter integration still need the brand’s actual catalog and WooCommerce setup.

## WordPress and Elementor

The prototype is organized into sections that map to Elementor containers and reusable widgets. See `ELEMENTOR-PLAN.md` for the page structure and editable fields. The connected WordPress accounts currently do not expose an Elementor site for Romero Collection, so this prototype is not installed on a live WordPress site.

## Brand direction

- Women’s casual, sporty and streetwear apparel
- Accessories such as necklaces, bracelets and sunglasses
- Shoes represented as a future category
- Online and in-person sales in Isfahan
- Warm stone, ink and burgundy palette based on Romero Collection’s Instagram profile

## Notes

The homepage uses sample Unsplash image URLs as placeholders. Replace them with approved Romero product and campaign images before launch. This is an original design using fashion-store discovery patterns as a reference, not a pixel-for-pixel copy of another retailer.

## Three-dimensional style rack

The homepage now includes a swipeable 3D fashion rack after the campaign banner. Its sample photography is illustrative until Romero's product cutouts are available. The interaction supports touch, mouse, arrow buttons, keyboard keys and reduced-motion preferences.

The editable Elementor widget lives in [wordpress/romero-rack](wordpress/romero-rack/README.md). Install that folder as a plugin on the Romero WordPress site with Elementor active; each slide's image, label, title and link are editable from the widget controls. The hosted ChatGPT Site preview uses a separate source repository and is not automatically updated by commits to this GitHub repository.
