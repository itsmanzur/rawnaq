=== Rawnaq – Elementor Widgets, Gutenberg Blocks & Divi Modules ===
Contributors: itsmanzur, readscope
Tags: elementor addons, gutenberg blocks, divi modules, architecture, interior design
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Widgets and blocks for architects, interior designers and builders: quote form, timelines, diagrams, case studies. Elementor, Gutenberg, Divi.

== Description ==

Rawnaq is a modular library of interactive widgets and blocks designed for clean performance and fast page loads. It is built for the websites of architects, interior designers, engineers and construction studios, and works just as well for agencies and marketers. It gives you lead-capture, project-showcase and storytelling tools across Elementor, Gutenberg, and Divi Builder without bloating your site.

👉 [Live demo](https://rawnaq.thereadscope.com/) · [Documentation](https://thereadscope.com/docs/#rawnaq) · [Pro features](https://thereadscope.com/docs/rawnaq-pro-overview/) · [Pricing](https://rawnaq.thereadscope.com/#pricing) · [Support](https://wordpress.org/support/plugin/rawnaq/)

https://youtu.be/RZJRvDHoh1s

= Built for architecture, interior and construction sites =

* **Win enquiries** – Smart Form collects project briefs in steps (project type, size, budget, files, signature) and sends them to email, WhatsApp or your CRM.
* **Show projects** – Case-Study Grid filters your portfolio by type, with lightbox galleries. Every project gets its own page with facts, gallery and next project. Before/After Slider compares two pictures of a renovation.
* **Explain how you work** – Scroll Sync Timeline and Flow Chart show your design-to-handover process or a project programme. Hub Diagram shows how disciplines connect.
* **Plan materials** – Material Quantity Calculator gives visitors quick estimates of concrete, bricks, tiles, paint and rebar, then sends them to your quote form.
* **Keep clients close** – Floating Dock puts call, WhatsApp and enquiry buttons on every page.
* **Go further with Pro** – Rawnaq Pro adds quote and BOQ estimators, before/after slider with three layers, pins and spec sheet, 360° viewer, floor plan navigator, material restyler and a client milestone tracker.

= Why Rawnaq? =

* **Lightweight and vanilla JS** — Powered entirely by modern JavaScript with zero jQuery runtime dependency on the frontend.
* **On-demand asset loading** — CSS and JS files load only on the pages where a module is actually placed.
* **One module across three builders** — Every feature works identically in Elementor, Gutenberg, and Divi Builder without switching tools.
* **Privacy and GDPR friendly** — Form submissions stay privately in your database with full support for WordPress personal data export and erase tools.

= 12 modules, one plugin =

1. **Smart Form** – Multi-step lead forms with file upload, signature, WhatsApp redirect, live price estimation, and CRM/webhook delivery.
2. **Hub Diagram** – Interactive radial workflow diagrams that illustrate core processes with one-click PNG and SVG export.
3. **Flow Chart** – Structured process trees, decision maps, and organizational charts with customizable node connections.
4. **Scroll Sync Timeline** – Engaging horizontal and vertical milestone stories that track progress as visitors scroll.
5. **Floating Dock** – macOS-style floating menu bar for quick site navigation with an optional WhatsApp QR contact drawer.
6. **Bento Grid** – Modern responsive marketing grids that combine feature highlights, metrics, and media in clean layouts.
7. **3D Tilt Card** – Interactive showcase cards with smooth parallax depth, light glare reflection, and flip interactions.
8. **Scroll Story** – Immersive scrollytelling presentations with sticky media viewports and narrative text chapters.
9. **Scroll Progress & TOC** – Live reading progress bar and auto-generated table of contents that improve long-form content navigation.
10. **Case-Study Grid** – Filterable portfolio and project showcases with responsive categories, lightbox galleries, and link-outs.
11. **Material Quantity Calculator** – Concrete, bricks and mortar, tiles, paint and steel bar quantities in metric or feet and inches, with an optional quote button.
12. **Before/After Slider** – Two pictures of the same place with a handle between them, side by side or top and bottom, with labels, keyboard control and any frame shape.

= Works with =

Elementor, Gutenberg (block editor), and Divi Builder. In Divi 5 the modules run in its compatibility mode for Divi 4 modules. The template library is for the block editor for now.

= External services =

Rawnaq may call the following third-party services when you enable related features. No data is sent unless you configure the feature.

* **Google reCAPTCHA v3** — Optional spam protection on Smart Form. Site/secret keys are set in plugin settings. Form tokens are verified via Google’s siteverify API. [reCAPTCHA](https://www.google.com/recaptcha/) · [Terms](https://policies.google.com/terms) · [Privacy Policy](https://policies.google.com/privacy)
* **Cloudflare Turnstile** — Optional spam protection on Smart Form, instead of reCAPTCHA. When you add your keys and turn on the spam check of a form, the visitor's browser loads a script from challenges.cloudflare.com, and your site sends the token of the check and the visitor's IP address to Cloudflare to verify it. [Turnstile](https://developers.cloudflare.com/turnstile/) · [Terms](https://www.cloudflare.com/policies/terms/) · [Privacy Policy](https://www.cloudflare.com/turnstile-privacy-policy/)
* **WhatsApp (wa.me)** — Optional. Opens a WhatsApp chat URL with a prefilled message when Floating Dock or Smart Form WhatsApp delivery is enabled. [WhatsApp](https://www.whatsapp.com/) · [Terms](https://www.whatsapp.com/legal/terms-of-service) · [Privacy Policy](https://www.whatsapp.com/legal/privacy-policy)
* **Mailchimp** — Optional. When Smart Form's CRM delivery is set to Mailchimp, the submitted email address (and any mapped merge fields) is sent to Mailchimp's API to subscribe the contact to the audience/list you configure. Requires your own Mailchimp API key. [Mailchimp](https://mailchimp.com/) · [Terms](https://mailchimp.com/legal/terms/) · [Privacy Policy](https://mailchimp.com/legal/privacy/)
* **HubSpot** — Optional. When Smart Form's CRM delivery is set to HubSpot, the submitted form field values are sent to HubSpot's Forms API using the portal ID and form GUID you configure. [HubSpot](https://www.hubspot.com/) · [Terms](https://legal.hubspot.com/terms-of-service) · [Privacy Policy](https://legal.hubspot.com/privacy-policy)
* **YouTube (youtube-nocookie.com)** — Optional. When a Bento Grid video cell or a Scroll Timeline step video uses a YouTube link, the visitor's browser loads the video in an iframe from the privacy-enhanced youtube-nocookie.com domain. [YouTube](https://www.youtube.com/) · [Terms](https://www.youtube.com/t/terms) · [Privacy Policy](https://policies.google.com/privacy)
* **Vimeo (player.vimeo.com)** — Optional. When a Bento Grid video cell or a Scroll Timeline step video uses a Vimeo link, the visitor's browser loads the video in an iframe from player.vimeo.com. [Vimeo](https://vimeo.com/) · [Terms](https://vimeo.com/terms) · [Privacy Policy](https://vimeo.com/privacy)
* **Custom webhook / Slack incoming URL** — Optional. Smart Form can POST submission JSON to a URL you provide (e.g. Slack Incoming Webhooks). Only the endpoint you configure is contacted.
* **WhatsApp (wa.me), Messenger (m.me), Telegram (t.me)** — Optional outbound links in the Floating Dock, opened only when a visitor clicks them. The QR code is generated locally in the visitor's browser; no data is sent to create it. [Messenger Terms](https://www.facebook.com/legal/terms) · [Meta Privacy Policy](https://www.facebook.com/privacy/policy) · [Telegram Terms](https://telegram.org/tos) · [Telegram Privacy Policy](https://telegram.org/privacy)

The Floating Dock uses the browser's sessionStorage and localStorage only for a "greeting already shown" flag and queued click-type counters. No personal data is stored there.

= Third-party libraries =

* **QRCode.js** (davidshimjs) — MIT-compatible QR rendering for Floating Dock WhatsApp mode. Human-readable source: `assets/js/qrcode.js` (also minified as `qrcode.min.js`). Upstream: https://github.com/davidshimjs/qrcodejs

== Installation ==

1. Upload the entire `rawnaq` folder to the `/wp-content/plugins/` directory, or upload the ZIP file via WordPress Admin.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Drop the widgets into Elementor, insert blocks in Gutenberg, or add modules directly inside the Divi Visual Builder.

== Frequently Asked Questions ==

= Can I build a contact form with Rawnaq? =

Yes. The included Smart Form module lets you build single-step or multi-step forms with text, email, phone, file uploads, digital signatures, and dynamic cost estimation. Submissions can be delivered via email (`wp_mail`), WhatsApp redirect, webhook, or CRM (Mailchimp and HubSpot), with built-in spam protection including signed HMAC timestamp tokens, rate limiting, and optional Cloudflare Turnstile or Google reCAPTCHA v3.

= Is Rawnaq lightweight / does it slow down my site? =

Rawnaq is built for speed. All frontend modules run on vanilla JavaScript with zero jQuery dependency. CSS and JavaScript assets are loaded conditionally only on pages where that specific module appears, and all assets are fully minified.

= Does Rawnaq work with the WordPress block editor without Elementor? =

Yes. Every module has native Gutenberg block support with live settings in the block sidebar. You do not need to install Elementor or any other page builder to use Rawnaq.

= How do I export or delete form submissions? =

Form submissions saved with "Log submissions" enabled are stored privately in your WordPress database under **Rawnaq → Form Submissions**, where you can filter, view details, and export to CSV. Rawnaq also integrates with WordPress core **Tools → Export Personal Data** and **Tools → Erase Personal Data**, allowing you to export or permanently erase all submissions associated with an email address.

= Does Rawnaq require Elementor? =

No. Modules work seamlessly with Elementor, Gutenberg, and Divi Builder. Enable only the modules you need in Rawnaq settings.

= Does Rawnaq support Divi Builder? =

Yes. All 12 free modules are Divi modules with their own settings. They are made for Divi 4; Divi 5 runs them in its compatibility mode.

= Can I keep the colours of my site? =

Yes. In Elementor, colours can come from your global colours, and texts, links and pictures can come from dynamic tags. New sites start with the calm "Quiet" look. You can change it for the whole site in Rawnaq settings, or for one block or widget.

= Does each project get its own page? =

Yes. Projects under Rawnaq > Case Studies have a page with a large picture, facts (sector, size, year, client, services), gallery and a link to the next project. If you used Rawnaq before, turn it on under "Project pages" in the settings.

= Does Smart Form send data to Rawnaq servers? =

No. Email uses WordPress `wp_mail`. Optional webhooks go only to the URL you configure. The optional spam check talks to Cloudflare or Google. WhatsApp opens wa.me in the visitor’s browser.

= Where is the QR code library source? =

See `assets/js/qrcode.js` in the plugin (unminified). Minified build: `assets/js/qrcode.min.js`.

= Does the table of contents work without JavaScript? =

Yes. For standard WordPress post and page content, Rawnaq renders the complete table of contents outline server-side with native HTML anchor links. Search engine crawlers can index heading structures immediately, and visitors without JavaScript can navigate sections with zero layout shift.

= Can I show progress for just the article? =

Yes. In Elementor, Gutenberg, or Divi Builder, configure the "Progress based on" setting to "Article/content area" or specify a "Custom CSS selector". The progress bar or circular ring will track reading progress strictly within that target boundary rather than the entire page.

= Why does Case-Study Grid "Load more" or filtering stop working after an update, or on a cached page? =

Case-Study Grid 1.5.0 replaced the old per-page security nonce with a signed, cache-safe token. If a page was cached before the update, it may still contain the old markup. Purge your page cache, CDN cache, and any object cache once after updating, and the Load more button and filters will work again. No settings need to change.

== Privacy ==

Rawnaq does not phone home. Any personal data stays in your WordPress site or goes only to services you explicitly configure.

* **Smart Form submissions** — When "Log submissions" is enabled, form entries (which may include name, email, phone, message, and uploaded files) are stored as private `rawnaq_sf_entry` posts in your database. They are retained until you delete them under Rawnaq → Form Submissions.
* **Smart Form rate limiting** — Stores a salted hash of the visitor IP in short-lived transients (minutes to one hour); the raw IP is never stored.
* **Scroll Timeline load more** — To limit abuse, a salted hash of the visitor IP is counted in a one-minute transient; the raw IP is never stored.
* **Auto-responder** — If Auto-responder is enabled the submitter's email address is used to send them a confirmation email via wp_mail.
* **Data export / erase** — Rawnaq registers exporter and eraser callbacks with WordPress core, so entries are included in **Tools → Export Personal Data** and removed via **Tools → Erase Personal Data** when requested by email.
* **Delivery services** — Email uses your site's `wp_mail`. Optional integrations only contact the endpoints you configure: WhatsApp (wa.me link in the visitor's browser), Cloudflare Turnstile or Google reCAPTCHA (spam check), a webhook/Slack URL, or a CRM/ESP (Mailchimp / HubSpot) when you enable and configure it.
* **Floating Dock analytics** — Optional click counts are stored locally in the `rawnaq_dock_clicks` option; no personal data is recorded.

== Credits ==

Rawnaq is developed and maintained by itsmanzur. Code and design are original work created specifically for Rawnaq.

The photos in the template library come from the [WordPress Photo Directory](https://wordpress.org/photos/) and are released under CC0. The full list is in assets/img/library/photos.txt. The other pictures are our own drawings.

Source code: https://github.com/itsmanzur/rawnaq

== Screenshots ==

1. 3D Tilt Card – Parallax depth, radial glare reflection, and 3D flip card interaction.
2. Bento Grid – Apple-style content and metric masonry grid with responsive spans.
3. Smart Form – Multi-step lead form with live cost estimator, file uploads, and signature pad.
4. Scroll Sync Timeline – Scroll-driven timeline with active step tracking and milestones.
5. Floating Dock – macOS-style floating dock menu with WhatsApp quick-contact mode and QR code.
6. Hub Diagram – Central hub with connected satellite nodes and one-click PNG/SVG export.
7. Flow Chart – Step-by-step workflow diagrams, decision trees, and organizational charts.
8. Scroll Story – Scrollytelling presentations with sticky media and narrative chapters.
9. Scroll Progress & TOC – Reading progress indicator and auto-generated sticky table of contents.
10. Case-Study Grid – Portfolio showcase grid with category filters and interactive modal lightbox.

== Changelog ==

= 1.10.0 =
* Added: Before/After Slider for the block editor, Elementor and Divi: two pictures, labels, side by side or top and bottom, mouse, touch and keyboard.
* Added: Project pages. A project from Rawnaq > Case Studies shows its picture, facts, gallery and the next project. It is on in new installs; sites that already use Rawnaq can turn it on in the settings.
* Added: The "Quiet" look for every module in all three builders, and a setting for the look of the whole site. New installs start with it; sites that already use Rawnaq keep their look.
* Added: Cloudflare Turnstile as the spam check of Smart Form, next to Google reCAPTCHA.
* Added: Elementor widgets take dynamic tags for texts, links and pictures, use the global colours of the site everywhere, and have no extra wrapper when "Optimized Markup" is on.
* Added: A button that picks the gallery pictures of a project from the Media Library.
* Fixed: Pages of projects were "not found" until the permalink settings were saved.
* Fixed: A Smart Form with the spam check on but without keys refused every message.
* Improved: The active line of the table of contents takes the accent colour of the block, and the PNG and SVG buttons of the diagrams have neutral colours.
* Fixed: Full-width columns in a coloured section made the page wider than the screen in the Twenty Twenty-One theme.
* Changed: The sample picture of Bento Grid comes with the plugin. It was loaded from images.unsplash.com before.
* Added: Template library in the block editor (WordPress 6.5 or newer). "Rawnaq Library" in the top bar has 16 sections, 7 pages and a full site for an architecture studio, with search, a live preview in three widths and one-click insert. The pictures are copied to your Media Library, and colours and fonts come from your theme. Sections and pages are also in WordPress's own pattern list.
* Added: Full sites. One click adds the pages with a menu, header and footer, and another click moves them to the trash. Your other pages, header and footer are not changed. Classic themes get the pages only.
* Fixed: A page with a Scroll Story further down opened scrolled to the story instead of at its top.
* Fixed: In the bento layout of Case-Study Grid, the picture of a tall card now fills the space above the text.
* Improved: The numbers under a Scroll Story picture are easier to read.
* Improved: Every block is registered from its own block.json (block API version 3), so the block editor and the site use the same settings and defaults.
* Added: Margin, HTML anchor, extra CSS class and wide or full alignment on the blocks, applied on the site as well.
* Improved: 3D Tilt Card is edited on the canvas: type the badge, title, description and button text in place, pick the image, links, content position and back side from the block toolbar.
* Added: 3D Tilt Card gains the spotlight, holographic shine and phone-tilt switches, an icon picker and image alt text in the block editor.
* Fixed: 3D Tilt Card colours with transparency (rgba) were dropped on the site; line breaks in the description now show.
* Fixed: On a 3D Tilt Card that flips, the hidden side no longer blocks clicks on the buttons of the side that shows.
* Fixed: With the content at the top, the 3D Tilt Card title no longer runs under the icon and badge.
* Improved: Material Quantity Calculator works in the block editor exactly as on the site (tabs, unit switch, live results); the title, intro and quote button text are typed in place, and the quote button and its link are in the block toolbar.
* Fixed: Material Quantity Calculator accent colours with transparency (rgba) were dropped; the block's anchor and margin now reach the site.
* Improved: Hub Diagram is edited on the live diagram: click a card or the centre circle to select it, then click its text to type. The block toolbar moves a card, sends it to the other row, copies, removes and links it, and adds new cards.
* Added: Hub Diagram card description, badge and icon picker, step numbers, line path, pulse ring and per-card colours with transparency in the block editor.
* Fixed: Hub Diagram cards in the top and bottom rows shared ids, so hovering one card also lit up its twin in the other row.
* Fixed: Hub Diagram colours with transparency (rgba) are kept on the site, and the block's anchor and margin now reach it.
* Security: Hub Diagram card links, colours and the centre icon are cleaned before they reach the page.
* Improved: Flow Chart is edited on the live chart: click a node to select it, then click its title or role to type. The block toolbar adds child and sibling nodes, reorders, copies, removes, links, adds an image and marks decision nodes; removing a node keeps its children under its parent.
* Added: In freeform Flow Charts, drag a node to place it. Renaming a node ID keeps the nodes under it attached. In WordPress users mode the editor shows the real users.
* Fixed: Flow Chart colours with transparency, rgb or hsl were dropped on the site.
* Changed: Flow Chart zoom and pan are off in the block editor (they stay on for visitors), so scrolling the editor no longer zooms the chart.
* Improved: Scroll Sync Timeline is edited on the canvas, in the same layout as the site: type the status, date or label, title, description and button text in place; click a step to move, copy or remove it; add steps, an image and the button link from the block toolbar.
* Added: Scroll Sync Timeline shows posts from the server in query mode, marks where "Load more" starts, offers the dotted line, the step icon picker and image alt text, and asks before a ready-made set replaces the steps.
* Fixed: Line breaks in a Scroll Sync Timeline step description now show on the site (all builders).
* Fixed: A Scroll Sync Timeline block in query mode printed its schema outside the block, which also broke its preview in the block editor.
* Improved: Scroll Story Chapters is edited on the canvas, in the same layout as the site: type the chapter tag, title, text (with bold, italic and links), caption and button text in place; click a chapter or its dot to show its picture in the pinned column; move, copy, remove and add chapters, and pick the image and button link from the block toolbar.
* Added: Scroll Story Chapters button links can open in a new tab; the editor shows the chapter video, image alt text, anchor and Case Study link in the sidebar.
* Fixed: Scroll Story Chapters accent colour, card background, text colour and pin offset set in the block editor or Divi did not reach the site; colours with transparency (rgba) are now kept.
* Fixed: Scroll Story chapter text with links or bold text now gets the same paragraph styling as plain text, and typed "<" and "&" in titles and text show as typed.
* Fixed: Some themes showed numbers in front of the Scroll Story navigation dots.
* Improved: Case-Study Grid is edited on the canvas, in the same layout as the site: each project card shows its cover, sector badge, title, short text and the year, size, budget and client, all typed in place; the filter buttons follow the cards as you type. The card toolbar picks the cover image and the page link, marks a card as featured and adds a project after it; the sidebar holds the popup text, services, gallery and bento size.
* Added: Case-Study Grid shows the projects from Rawnaq > Case Studies in query mode, marks which cards wait behind "Load more" and hides budgets and clients on the canvas when NDA mode is on.
* Fixed: Case-Study Grid accent colours with transparency (rgba) were dropped, and the block's HTML anchor did not reach the site.
* Fixed: Case-study texts keep typed "<" and ">" (all builders); they are escaped when shown.
* Improved: Bento Grid is edited on the canvas, in the same layout as the site: every cell is a block with its tag, title, text, number, quote, name and button text typed in place. The cell toolbar adds a cell after it, changes its type, makes it wider, narrower, taller or shorter, picks the image and sets the cell link; the grid toolbar and the "Add cell" button add cells.
* Added: Bento Grid cells of every type (number, video, testimonial, post) can be made in the block editor; post cells show the real post, testimonial cells add the review data, and cells take their own background and text colours. A ready-made layout fills the grid only after you confirm.
* Changed: Bento cells made with the older editor keep their blocks and look the same on the site; the sidebar can turn such a cell into a cell with fields, and any cell back into blocks.
* Fixed: Bento texts keep typed "<" and "&" (all builders); they are escaped when shown.
* Improved: Smart Form is edited on the canvas, in the same layout as the site: click a field to select it, then type its label, placeholder and help text in place. The block toolbar changes the field type, width and required state and adds a field after it; move, copy and remove buttons sit on the field. The submit button, consent and estimate texts are typed in place too.
* Added: Smart Form multi-step forms show one step at a time in the block editor (the step dots and Next / Back switch steps), with "Add a step". All field types can be chosen, including choice cards, choice buttons, slider and signature, and "Show only when" picks the field and its answer from lists. The ready-made forms are the same as in Elementor and Divi, and replace the fields only after you confirm.
* Fixed: Smart Form colours with transparency (rgba) were dropped, and the accent colour set in the block editor or Divi did not reach the form.
* Fixed: On multi-step Smart Forms the submit button showed on every step instead of only the last one.
* Fixed: Smart Form labels, placeholders, help texts, the button text and the consent text keep typed "<" (all builders); they are escaped when shown.
* Improved: Floating Dock is edited on the canvas: the dock is shown in a frame that stands for the page, at the position and with the colours it has on the site. Click an item to select it and type its label in the tooltip; the block toolbar picks its icon and link and adds an item after it, and move, copy and remove buttons sit above the dock.
* Improved: In WhatsApp mode the canvas shows the agent list, the other channel buttons, the main button and the greeting as visitors see them; agent names, roles and the greeting are typed in place, and the toolbar adds agents and picks their pictures. Business hours use time fields, and the timezone list is the same as in Elementor and Divi.
* Added: Floating Dock items can ask search engines not to follow their link (nofollow) in the block editor.
* Fixed: WhatsApp agent names, roles and the greeting keep typed "<" (all builders); before, part of the text was cut or shown as "&lt;".
* Improved: Scroll Progress + TOC shows the real contents list in the block editor, built from the headings of the post as you type them; click an entry to go to its heading. The title is typed in place, and samples of the progress bar and ring show their colours and size.
* Added: Scroll Progress + TOC hand-made lists are edited on the canvas: type an entry in place, set its level and link it to a heading of the post from the block toolbar, move, copy and remove it, or fill the list from the headings. Heading levels are checkboxes.
* Added: Scroll Progress + TOC colours and bar thickness in the block editor.
* Fixed: The reading progress bar did not show and the progress ring had no coloured line (all builders); colours set in Elementor or Divi now reach them too.
* Fixed: The Scroll Progress + TOC block's HTML anchor did not reach the site.
* Fixed: Two entries of a hand-made contents list can go to the same part of the page; before, the second link led nowhere. Hand-made entries no longer show a made-up "~1m" reading time.
* Fixed: Contents titles and hand-made entries keep typed "<" (all builders); colours given to the contents list are checked before they reach the page.
* Changed: The old shared block editor script is gone: every block now has its own.
* Fixed: With the Divi theme active, wp-admin stopped with a critical error (the Floating Dock Divi module clashed with Divi's own prop() method).

= 1.9.0 =
* Improved: Scroll Sync Timeline scrolls much lighter — only timelines near the screen are measured.
* Added: Per-step milestone colour, Sync Speed (slow, normal, fast) and a mobile layout choice for horizontal timelines.
* Added: Divi controls for title and description colour, bullet size and line width.
* Fixed: Steps stay readable without JavaScript, and reduced-motion settings are respected.
* Fixed: Editing or re-rendering one timeline no longer resets the others; two timelines with the same name work independently.
* Fixed: "Load more" no longer breaks on cached pages, shows an error with a retry, and disappears when nothing is left.
* Fixed: Bullets sit on the line in left, right and horizontal layouts, and right-to-left pages no longer overflow.
* Fixed: Horizontal timelines draw their progress line across the whole track.
* Fixed: Divi step links (the `link` key) are shown.
* Fixed: Elementor colour, bullet size and card radius controls now work with every skin and node style, without breaking date pills or the dashed line.
* Fixed: Node pulse glow runs in browsers with native scroll animations.
* Fixed: Bento Grid "Sync Timeline ID" now animates the linked cell, and the Table of Contents follows the current step.
* Fixed: Query mode — ordering by ID, random order with "Load more", and excluding posts next to an include list.
* Fixed: Block and Divi colour settings accept rgb and hsl values; a 0 radius or blur shows correctly in the block editor.
* Fixed: Printed pages show every step.
* Changed: In browsers with native scroll animations, the active step now gets the same highlight as in other browsers.
* Accessibility: Steps are a list, the current step is marked, and newly loaded steps are announced.
* Security: Load more only returns public post types and is rate limited.

= 1.8.0 =
* Fixed: WhatsApp dock position on mobile, and an invisible strip beside the button that blocked taps.
* Fixed: The agent drawer no longer covers the call, Messenger, email and Telegram buttons.
* Fixed: Click counters were inflated after resizing the window.
* Fixed: The WhatsApp dock failed to appear when browser storage was blocked.
* Fixed: Divi WhatsApp mode always showed "Off".
* Fixed: Overnight business hours (for example 22:00 to 02:00), and a 00:00 opening time.
* Fixed: The offline lead form no longer claims a message was received; it opens the visitor's email app.
* Fixed: Phone numbers typed in local format (set the new default country code). A WhatsApp agent whose number cannot work is hidden.
* Fixed: Short hotline numbers work on the call button.
* Fixed: Elementor style settings stay applied on the frontend. If a dock shadow or tablet/mobile offset is missing, use Elementor > Tools > Clear Files & Data.
* Security: Colour values are sanitized in the Gutenberg, Divi and Elementor docks.
* Security: Click tracking no longer breaks on cached pages.
* Improved: One shared renderer for Elementor, Gutenberg and Divi. Divi gains all WhatsApp options.
* Improved: WhatsApp dock texts are translatable.
* Improved: Lighter magnify effect, and all scripts are now properly minified.
* Improved: Accessibility: 44px touch targets, current-page marker, landmarks, focus rings and forced-colours support.
* New: Active page highlight.
* New: "Hide on scroll down" option.
* New: Default country code for WhatsApp numbers.
* New: A plain WhatsApp link for visitors without JavaScript.

= 1.7.0 =
* Security: Bento Grid cells showing a specific post no longer expose draft, private, scheduled or password-protected posts to visitors who cannot read them.
* Security: Colour values in Bento Grid (Gutenberg and Divi) are now sanitized before being written into inline styles.
* Fixed: Tablet and mobile column/row spans now apply and can no longer overflow the grid.
* Fixed: Bento Grid content stays visible when JavaScript is off or slow to load (reveal animation is progressive enhancement).
* Fixed: Stat counters handle Bengali digits, values like "24/7", thousands separators and decimals.
* Improved: Container-aware Bento Grid layout, so it adapts to the column it sits in, not just the screen width.
* Improved: One shared renderer for Elementor, Gutenberg and Divi, so markup is identical everywhere. Divi gains video, testimonial and post cells and responsive spans.
* Improved: Accessible card links, image alt text, video pause button, reduced-motion support and a lighter spotlight effect.
* New: "Title tag" option (div, H2 to H6) for Bento Grid cell titles in Elementor, Gutenberg and Divi.

= 1.6.0 =
* New: Material Quantity Calculator module (Elementor widget, Gutenberg block, Divi module) for concrete, bricks and mortar, tiles, paint and steel bar quantities, in metric or feet and inches, with an optional quote button.
* Changed: Plugin description and readme now describe Rawnaq as a toolkit for architects, interior designers and builders.

= 1.5.0 =
* Security: Replaced transient/nonce AJAX context with a stateless HMAC-SHA256 signed token (`data-cs-ctx`) using `wp_salt('auth')`, ensuring tamper-proof display filters and privacy controls without breaking full-page caching.
* Security: Enforced server-side `querySector` constraints in AJAX queries to prevent unauthorized sector enumeration.
* Security: Excluded password-protected case studies from queries and automatically redacted excerpts and details.
* Security: Sanitized custom CSS color properties against invalid characters, delimiter breaking, and script injection.
* Fixed: Case-Study Grid layout overflow at narrow viewports resolved with explicit column and row span mapping per container breakpoint.
* Fixed: Eliminated duplicate dialog roles on modal wrappers and ensured full screen-reader compliance with dialog semantics on the inner dialog.
* Fixed: Random ordering is now treated as newest-first when Load more uses AJAX, so cards no longer repeat or go missing between pages.
* Fixed: Restored modal scroll lock CSS with overflow hidden on html and body and dynamic scrollbar width compensation (`--rawnaq-cs-sbw`).
* Improved: Redesigned the Rawnaq admin dashboard with a cleaner modules manager, system and docs tabs, Dock Stats table, live active-module counters, and a light/dark theme toggle.
* Improved: Upgraded Case-Study Grid to modern container queries (`@container rawnaqcs`) with container-type isolated on a stage wrapper to prevent modal containment traps.
* Improved: Enhanced keyboard and screen reader accessibility (WCAG 2.2 AA) by replacing clickable articles with real card trigger buttons or links inside headings.
* Improved: Touch swipe gestures on modal gallery slider via pointer events (40px threshold) with polite live slide announcements and eager loading for initial images.
* Improved: Client-side filtering automatically reveals matching hidden projects up to chunk size so filtered results never look empty.
* Improved: Replaced card emoji meta icons with clean, accessible inline SVGs.
* Improved: Internationalized all frontend messages and status strings via `rawnaqCaseStudy.i18n` with support for live counts and empty states.
* Improved: Comprehensive `prefers-reduced-motion` support across card hover, animations, modal backdrops, and gallery sliders.
* Added: Introduced `.rawnaq-cs-stage` container element providing isolated inline-size containment.
* Added: Polite live status region (`.rawnaq-cs-status`) announcing visible project counts and empty search states.
* Added: Inline AJAX error alert container with a localized Retry button.
* Added: Full builder parity across Gutenberg and Divi with controls for orderby, order, query sector, load chunk, and text color.

= 1.4.0 =
* Security: Sanitized Floating Dock and mobile action trigger tooltip and label construction against potential HTML/script injection from custom TOC titles.
* Security: Rebuilt mobile floating action buttons using standard DOM creation and strict attribute assignment, avoiding HTML string concatenation with localized text.
* Fixed: Excluded TOC title and internal module headings from auto-generated table of contents lists when the widget is placed within content scopes.
* Fixed: Wrapped scope selector resolution in a robust fallback pipeline (entry-content, article, post-content, main, body) with graceful warning to prevent DOMException errors on malformed CSS selectors.
* Fixed: Resolved sticky table of contents and top progress bar vertical alignment overlap when the WordPress Admin Bar is present on desktop and mobile viewports.
* Fixed: Resolved entity double-encoding in heading titles so ampersands, quotes, and mathematical operators render cleanly in TOC links without visible `&amp;`.
* Fixed: Existing heading ID detection regex now strictly targets `id` attributes and avoids false matches against `data-id` or `aria-id`.
* Fixed: Registered `the_content` heading filter at priority 8 before `do_blocks` and added self-sufficient static cache in markup renderer so server-side TOC reliably outputs before blocks or inside template parts.
* Fixed: Restricted server-side heading extraction and anchor injection to the main queried post in the loop, preventing secondary query loops from altering heading lists or post content.
* Improved: Upgraded scrollspy active section tracking from IntersectionObserver to a resilient scroll-position calculation that accounts for admin bar offsets, bottom-of-page thresholds, and instant jump navigation.
* Improved: Table of contents list accessibility — moved glow tracker indicator out of unordered list markup into a wrapper container for strict HTML5/WCAG compliance.
* Improved: Keyboard arrow-key navigation now dynamically traverses only visible TOC links, respecting search filters and collapsed sub-sections.
* Improved: Clicking a TOC link moves focus directly to the destination heading for seamless screen reader and keyboard accessibility (WCAG 2.2).
* Improved: Set heading scrollMarginTop dynamically to align with scroll offsets and re-scrolls to initial URL hashes after full window load.
* Improved: Added fallback clipboard copying via hidden element when navigator.clipboard API is unavailable, with screen reader live region announcements.
* Improved: Cleaned up redundant ARIA landmark roles and link tabindex attributes across Elementor, Gutenberg, and Divi templates.
* Improved: Internationalization (i18n) overhaul for Scroll Progress + TOC with translatable strings via `wp_localize_script` (`rawnaqSPT.i18n`) and `languages/rawnaq.pot`.
* Improved: Replaced UI emojis (reading book, chain link, up arrow, menu icon) with accessible inline SVG icons (`aria-hidden="true"`).
* Improved: Multilingual heading slug generation with Unicode property escapes (`\p{L}\p{N}\p{M}`) for Bengali, Arabic, and other non-Latin scripts, with automatic document-wide ID uniqueness verification.
* Improved: Unicode-safe slugification for manual TOC anchors preserving non-Latin scripts without percent-encoding.
* Improved: URL hash synchronization defaults to off across all builders; when enabled, updates the URL hash with 300ms debounce on scroll stop and instant updates on link clicks.
* Improved: Idempotent lifecycle management, Elementor scoped widget initialization, and single document-level click listener for floating action buttons (FABs).
* Improved: Single-instance guard preventing duplicate page-level progress bars or rings, with informative console logging in debug mode.
* Improved: Floating Dock integration using `MutationObserver` with a 5-second graceful fallback instead of hardcoded timeouts.
* Added: Server-side rendering (SSR) for Table of Contents with automatic heading anchor ID injection on `the_content` (priority 8), improving SEO and eliminating Cumulative Layout Shift (CLS). Filterable via `rawnaq_spt_ssr_enabled`.
* Added: "Progress based on" setting with options for Whole page, Article/content area, or Custom CSS selector (`progressTarget` and `progressSelector`) with accurate bounded scroll percentage math.
* Added: Unified single markup renderer (`rawnaq_spt_markup`) and configuration sanitizer (`rawnaq_spt_cfg_sanitize`) providing full parity across Elementor, Gutenberg, and Divi Builder.
* Added: Gutenberg block editor InspectorControls for progress target, progress selector, click-to-top, collapsible TOC, URL hash sync, and section reading time badges.
* Added: Divi Builder parity controls for scroll progress target, selector, TOC source, manual items, heading levels, collapsed subheadings, scroll offset, URL hash sync, floating dock attachment, and timeline sync.
* Added: Configurable reading speed in words per minute (WPM, default 200, filter `rawnaq_spt_wpm`) with automatic CJK character support (500 characters per minute) and exclusion of comments, scripts, styles, and navigation from word counts.
* Added: Gutenberg block alignment (`align: ['wide', 'full']`) and HTML anchor (`anchor: true`) block supports.

= 1.3.0 =
* Security: Implemented signed HMAC-SHA256 timestamp tokens (rawnaq_ts) with 7-day validity to prevent replay attacks and bot flooding on cached pages.
* Security: Added per-IP rate limiting (5 submissions / 10 min per form, 30 / hour site-wide) with hashed transient keys, returning HTTP 429 when exceeded.
* Security: Hardened file uploads by storing files in a protected, non-executable folder (uploads/rawnaq-forms/) with access denials, random 12-char filename prefixes, and authenticated admin download streaming.
* Security: Blocked SVG, HTML, PHP, executable, and script MIME types unconditionally; enforced server-side max size and accept restrictions.
* Security: Canvas signatures are now securely validated and saved as PNG files to the protected uploads directory rather than stored as raw base64 text in database or email notifications.
* Security: Added HMAC signature header (X-Rawnaq-Signature) with configurable secret for outgoing webhooks, alongside SSRF private IP protections.
* Added: Submitter auto-responder email with customizable subject, sender name, plain/branded HTML templates, and personalized tokens ({name}, {first_name}, {last_name}, {email}, {site_title}).
* Added: Submissions admin manager overhaul featuring filtering by form, read/unread status, and date range; search across all field values; and private admin notes.
* Added: Dedicated 5-section submission detail screen (Fields, Files & Signatures, Delivery Log, UTM & Campaign Attribution, Consent & Privacy Record) with quick Mark Read / Mark Unread toggle.
* Added: Filtered CSV export with full spreadsheet formula injection sanitization.
* Added: Field-level help text across Gutenberg, Elementor, and Divi, seamlessly connected to input controls via aria-describedby.
* Added: Single source of truth option schema (rawnaq_smart_form_option_schema) providing unified option names and defaults across all builders.
* Added: Preset picker with instant "Apply Preset" action and visual field reordering (Up / Down) in the Block Editor (Gutenberg).
* Added: Divi visual warning banner when custom JSON syntax is invalid.
* Added: Admin settings connection test buttons for Mailchimp, test emails, and test webhooks.
* Improved: Upgraded form accessibility to WCAG 2.2 AA with aria-invalid, aria-describedby, fieldset/legend groupings, keyboard arrow-key navigation for star ratings, and accessible signature typing alternative.
* Improved: Multi-step forms now utilize an ordered progress list (<ol>) with aria-current="step" and live screen reader step announcements.
* Improved: Nonce refresh public endpoint (rawnaq_sf_token) with automatic single-retry mechanism for full-page cached pages.
* Improved: Contact resolver intelligently maps first and last names, email addresses, and phone numbers for Reply-To headers, Mailchimp merge tags, HubSpot context, and entry titles.
* Improved: Mailchimp integration now strictly requires explicit opt-in consent and supports double opt-in (pending) status.
* Improved: WordPress core Privacy Tools integration: personal data export and eraser now query indexed email meta (_rawnaq_sf_email).
* Improved: Full support for prefers-reduced-motion in animations, transitions, and celebration confetti.
* Improved: plugin title, description and readme for clearer discovery.
* Fixed: 60-second duplicate submission guard prevents multiple duplicate emails and database entries when visitors double-click submit.
* Fixed: Prevented orphan uploads by safely unlinking all temporary files on early validation failure, duplicate guard, or fatal delivery errors.
* Fixed: Form attachment downloads now include RFC 6266 filename* UTF-8 encoding alongside an ASCII fallback header for cross-browser compatibility.
* Fixed: Entries menu unread count badge now strictly checks the rawnaq_smart_form_can_manage_entries capability helper.
* Fixed: Hidden legacy WhatsApp toggle in Elementor to prevent accidental or unwanted WhatsApp redirects.
* Fixed: Eliminated redundant CSS rules and improved color contrast ratios across all themes to meet WCAG AA standards.
* Fixed: legacy upload migration no longer flags files already stored in the protected folder.
* Fixed: Preserved uploaded files and confirmed submission when lead is saved as fallback entry despite email delivery failure.
* Fixed: Cleared duplicate submission transient when both lead logging and email delivery fail to allow immediate resubmission.
* Improved: Cleaned up unused localized i18n strings in Smart Form frontend script registration.
* Security: Rate limiter now tracks repeated validation failures with a filterable threshold (rawnaq_smart_form_rate_limit_fail_max) to mitigate brute-force attempts without locking out normal users.
* Improved: Added automatic background migration of legacy uploads into the protected folder with batched processing and dismissible admin notice.

= 1.2.0 =
* Floating Dock: DST-aware IANA business timezones (legacy fixed UTC offsets still supported).
* Editor parity: Gutenberg now exposes Hub Diagram export toggle, Flow Chart zoom/pan toggle, Scroll Story pin offset, and Scroll Progress content-selector + hide-on-short-page controls to match Elementor.
* Accessibility: Case-Study modal focus trap, focus return, and aria-modal; arrow-key gallery navigation; Scroll Story progress dots support arrow/Home/End keys; safer link handling on Flow Chart nodes.
* Polish: corrected mis-encoded characters in Scroll Timeline presets and shared strings.
* 3D Tilt Card: optional flip / back-face with hover or click trigger, back title/description/CTA, and back styling.
* Flow Chart: per-node connector (edge) labels and swimlane bands, included in PNG/SVG export.

= 1.1.0 =
* Added Divi Visual Builder support — all 10 free modules now include dedicated Divi modules.
* Updated plugin title for clarity.

= 1.0.0 =
* Initial public release on WordPress.org.
* Modular Elementor + Gutenberg library: Hub Diagram, 3D Tilt Card, Scroll Sync Timeline, Floating Dock (WhatsApp mode), Flow Chart, Scroll Progress + TOC, Bento Grid, Scroll Story Chapters, Smart Form, Case-Study Grid.
* On-demand assets, vanilla JS frontend, Elements Manager, WPML config, and documented optional third-party services (Fonts, reCAPTCHA, WhatsApp, webhooks).

== Upgrade Notice ==

= 1.10.0 =
Adds the template library, new block editors, a Before/After Slider and project pages. Purge page, object and CDN caches after updating, and update Rawnaq Pro if you use it.

= 1.9.0 =
Purge page, object and CDN caches after updating so cached pages pick up the new Scroll Sync Timeline markup, styles and script.

= 1.8.0 =
Purge page, object and CDN caches after updating. Docks with no timezone chosen now use the site timezone, and Divi WhatsApp docks follow Monday to Friday, 9 to 6, until changed. Please check your business hours.

= 1.7.0 =
Bento Grid security, accessibility and responsive fixes. Specific-post cells now respect post visibility. Please purge any page, CDN and object cache after updating so cached pages pick up the new Bento Grid markup and styles.

= 1.6.0 =
Adds the Material Quantity Calculator module. No settings are changed; the new module is on by default and can be switched off under Rawnaq → Elements.

= 1.5.0 =
Major performance, security, and accessibility release for Case-Study Grid: stateless signed tokens, container-aware responsive layouts, WCAG 2.2 accessibility, and touch swipe galleries. Please purge any page or object cache after updating so cached pages using legacy data-cs-nonce markup refresh to the new signed context token.

= 1.4.0 =
Features server-side rendered TOC (SSR) with zero layout shift, plus key fixes for TOC heading self-listing, resilient active-section scrollspy tracking, Unicode anchors, and WCAG accessibility.

= 1.3.0 =
Security and reliability update for Smart Form: protected uploads, rate limiting, signed tokens. Recommended for all sites.
