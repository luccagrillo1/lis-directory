## [0.77.1] — 2026-12-10 — Site search polish

- Header search Cancel button (and the clear/Search buttons) stay white/pine on hover and focus; the theme's button hover rule was turning Cancel dark.
- Live typing on the results page now sets the tab title in the same form the server uses (`"q" - Living in Sandpoint`).

## [0.77.0] — 2026-12-10 — New site search

- **Header search**: the magnifying glass (desktop header, phone header, phone tab bar) grows into a search box in the header. As you type it suggests words ("pi" → pizza, pinochle) and shows the top matches by kind: best match, businesses, events, jobs. With nothing typed it shows a few things on this weekend. Enter or "See all" opens the results page. Arrow keys + Enter work; Esc closes.
- **Results page** (`/?s=`, `templates/site-search.php`): best match on top (exact business name), then Businesses, Events grouped by day, Jobs & gigs, and Sandpoint Brief articles, each with "Open in the directory / calendar / work board". Its box searches in place as you type, no page reload; the address follows and Back steps through finished searches. No results → Post a Local Gig / Browse the directory / Know someone good?, plus this weekend's events.
- **Ranking**: exact business name first; typos fixed to the closest word the site uses ("eichards", "panhandel cone"); a few synonyms (plumber → plumbing/handyman, coffee → cafe, pizza → pizzeria…); "this weekend", "tonight", "tomorrow", town names and "jobs" understood. Past events never show; filled or expired jobs never show (the work board's own query). Pages like Home, Sitemap and the Post a Job form are no longer in results.
- **Page speed**: nothing loads with the page except a ~1 KB inline loader. `site-search.css/js` load once the page is idle (or right away if someone taps search first); the index (`/wp-json/lis-directory/v1/search-index`, cached 1 hour, rebuilt when a listing, event, job or post is saved) is fetched only when search opens or a search button is hovered.
- **Events optional**: events come from LIS Events (`lis_events_query_range()`) when it's active; without it, search just has no events.
- **Tracking**: GA4 `site_search` / `site_search_none` (via `window.lisTrack`, else gtag) with search_term, results, fixed, biz/ev/job counts and source (header/results). Only finished searches count (Enter, a pick, a result click, or 2 seconds after typing stops on the results page), never each keystroke.
- **SEO**: results pages stay noindex, follow.
- **Off switch**: LIS Listings → Site search. Off brings back the theme's old search untouched.

## [0.76.0] — 2026-12-07 — Free listings

- **Give a free listing** (LIS Listings → Free listings): type their email, pick Standard or Featured and how long (3 months, 6 months, 1 year, 2 years, Forever), add an optional note. We email them a one-time link to Add Listing. With the link, the plan step reads "Your free listing" and Submit publishes straight away with no checkout. The free time starts when they publish. The link survives logging in or signing up (60-day cookie), and the sender gets an email when it's used. The page lists "Free right now" (with End free) and "Links sent" (Copy link / Resend / Cancel).
- **Free listing toggle**: a "Free listing" box on every listing's edit screen. Tick it, pick a plan and a "Free until" date or Forever, and save; it publishes.
- When it ends: a week before, the owner gets an email to pick a plan. On the end date the daily sweep drafts it like any expired listing, removes the free Featured, and emails them how to renew. Paying for a plan while free ends the free period, and the subscription takes over. Unticking the box (or End free) drafts it unless a paid plan keeps it live.
- Free listings use the existing expiry (`_lis_listing_expiry` / never-expire), so My Listings shows the end date, "Keep it listed", and the Plan column reads "Standard, free until Dec 7, 2027".
- New hooks: `lis_directory_listing_expired` (sweep), `lis_directory_listing_paid` (order handler).
- Fixed in testing: changing a listing's status re-runs every listing box's save, which overwrote Featured / Never expires. The status now changes first, then the free fields are written.

## [0.75.5] — 2026-12-06 — Skip on optional questions

- Add-listing wizard: optional questions (address, phone, website, video, branding, services, features, social) get a quiet "Skip" beside Continue. It shows only while the question is blank and hides once something's entered. Panels opt in with `data-panel-skip="1"`.

## [0.75.4] — 2026-12-06 — Type a website without https://

- Website fields take "livinginsandpoint.com" or "www.…" as typed. Chrome no longer blocks Continue with "Please enter a URL." (the inputs are text now, still with the phone URL keyboard).
- A light check still catches junk: no dot, or a space, gets "A web address, like sandpointbakery.com".
- Saving adds https:// in front (`lis_directory_normalize_url()`), so links work. Before, WordPress would have added http://.
- Same for video, social links, Showcase offer, Google link, and the job Company website / Application link. Job application links no longer get rejected for missing https://.
- Placeholders say "yourbusiness.com" / "instagram.com/..." instead of "https://".

## [0.75.3] — 2026-11-23 — Typewriter without cursor

- Testimonial typewriter: no blinking cursor, just the text typing out.

## [0.75.2] — 2026-11-23 — Typewriter testimonial

- `[lis_directory_home typewriter="<selector>"]` types that text out when it scrolls into view: ~1.8s total, blinking caret, no reflow (characters are laid out invisible first). Skipped for reduced motion and when already on screen at load.

## [0.75.1] — 2026-11-23 — No sideways scroll on phones

- Hero clips horizontally so the fanned-out photos can't push the page 28px wide on phones.

## [0.75.0] — 2026-11-23 — Directory home: bands + motion

- "What are you after?" + the All listings / A–Z doors sit on a full-bleed soft green band, so the page reads as separate sections. Locals' favourites gets its own roomier section.
- Motion (off for reduced-motion): hero copy rises and the three photos deal in on load; the photos fan apart as the hero scrolls away; tiles cascade in, the All listings door wipes up, the A–Z slides in, favourites cards rise column by column. Only transform/opacity/clip-path; things already on screen at load don't animate.

## [0.74.7] — 2026-11-23 — Favourites fade out

- Locals' favourites: the grid is cut a little below its shortest column and fades into the section background (colour read from the page), with a "See all N places" button on the fade. No more ragged column ends.

## [0.74.6] — 2026-11-23 — Even card tops

- Photo grids: in the no-JS column fallback, cards are inline-block so Safari no longer pushes a column's first card down by the card gap (uneven tops).

## [0.74.5] — 2026-11-23 — No addresses on All Listings

- All Listings photo cards drop the street address too (open/closed status stays).

## [0.74.4] — 2026-11-23 — Directory home in parts

- `[lis_directory_home parts="…"]` prints only the listed sections (hero, favourites, tiles, doors), so page blocks like the Vendor Showcase can sit between them. Default is all four, same order as before.

## [0.74.3] — 2026-11-23 — No addresses on Locals' favourites

- Locals' favourites cards drop the street address (open/closed status stays). All Listings cards keep it.

## [0.74.2] — 2026-11-23 — Even photo grids

- Locals' favourites and All Listings: cards go under the shortest column (small script in directory-pages.js) instead of CSS columns, which in Safari left one tall column and an empty one. CSS columns stay as the no-JS fallback.

## [0.74.1] — 2026-11-23 — Directory pages fixes

- Home: no category tile shows as selected (Everything was highlighted); the All Listings photo mosaic's second row no longer collapses to a sliver.
- Category tiles: a category from the More list no longer opens the list on load over the grid. The More tile shows that category selected ("Lodging · 3 places · change"); the list closes on an outside click or Escape.

## [0.74.0] — 2026-11-23 — Directory pages redesign

From the lis-dir-lab mockups (round 2: 09 / 10 / 11). New `includes/directory-pages.php`, `assets/css/directory-pages.css`, `assets/js/directory-pages.js`.

- **`[lis_directory_home]`** for the parent page /services/local-directory/: "Where Sandpoint actually goes." with search (goes to All Listings with `lis_q`) and Try links; a stack of three listing photos, each its own link that straightens and lifts on hover one at a time; **Locals' favourites** = featured + popular local-business listings with a photo only (featured first); category tiles; big links to All Listings and the A–Z Index. Attributes `favourites` (default 12), `quick`.
- **`[lis_listing_grid layout="photo"]`** for All Listings: own big heading (category name when filtered), search, category tiles as filters (Everything + the five biggest, More opens the rest), sort, link to the Index, then a true-shape photo grid with the text on a dark fade. Cards load the `large` photo with srcset instead of the 300px thumbnail, keep the photo's own shape (very wide ones trimmed to 1.42:1 so the text fits). Paging, `lis_q`, `lis_category`, `lis_sort` work as before.
- **`[lis_directory_index]`** for the new A–Z page: every local-business listing by name ("The" ignored), true-shape thumbnail, category, street, open status or phone; sticky letter rail; search and category buttons filter in place.
- Pages with any of these get body class `lis-dir-v2-page`, which hides the theme page title. URLs come from `lis_directory_v2_url()` (filters `lis_directory_{home,all,index}_url`).

## [0.73.2] — 2026-11-23 — Ticker copy out of the tab order

- `shortcodes.php`: the vendor ticker's second, aria-hidden copy (there for the seamless loop) had live links, so Tab went through every vendor a second time with nothing announced (Lighthouse aria-hidden-focus). Its links now get `tabindex="-1"`; they still work with a mouse or tap. The extra copies vendor-ticker.js adds already did this.

## [0.73.1] — 2026-11-23 — rel=next guard fix

- `archive-meta.php`: live 0.73.0 still printed `rel="next"` to /page/2/ on community-public-services (13 listings), because on these archives `$wp_query->max_num_pages` itself is 2 (worked out at 10 a page) while the page renders 36 a page. The guard now counts pages as ceil(found_posts / LIS_DIRECTORY_LISTINGS_PER_PAGE) (1 for an open-now search).
- Verified live on 0.73.0: Sign In link no longer has the "Account icon link" label; thin categories print noindex and the category sitemap dropped from 82 to 16 URLs.

## [0.73.0] — 2026-11-23 — Site audit follow-ups

- New `site-audit.php`:
  - **Thin categories out of search (audit item 6).** 51 of 82 listing categories had a single listing. A category with fewer than 3 published listings (child categories included) gets SEOPress term meta `_seopress_robots_index = yes` (noindex + out of /sitemaps.xml), marked `_lis_auto_noindex` so only our own flags are cleared when a category grows; a hand-set SEOPress noindex is untouched. Filter `lis_directory_thin_category_min` (default 3, 0 = off). Runs daily, once after each version change, and a minute after any listing is published or unpublished. Last run in option `lis_directory_thin_categories_synced`.
  - **Sign In link name (item 10).** Astra's header account link has `aria-label="Account icon link"`, so screen readers didn't say "Sign in" (Lighthouse label-content-name-mismatch on every page). `gettext_astra` blanks that string; an empty aria-label is ignored, so the link's text is its name.
- `archive-meta.php`: listing archives drop a `<link rel="next|prev">` that points past the last page. Something in the head works rel=next out from the site's 10-per-page setting while listing archives show 36 a page, so community-public-services (13 listings) advertised `/page/2/`, a 404.

## [0.72.0] — 2026-11-23 — Descriptions for category pages and /jobs/

- New `archive-meta.php` (site audit 2026-11-23): all 82 listing category pages and the /jobs/ board had no meta description. Category pages now get "<Category> in the Sandpoint area: A, B and C. Hours, phone numbers and directions in the Living in Sandpoint directory." (up to three listings); /jobs/ gets a fixed line about the board (filter `lis_directory_jobs_meta_desc`). A SEOPress description typed on the term wins. Fed through `seopress_titles_desc`; `wp_head` fallback only if SEOPress never called the filter.

## [0.71.1] — 2026-11-22 — Weekly email shelved

- `account-forms.php`: the user shelved the weekly email ("not ready yet"), so Account → Settings shows the "Coming soon" row again. The working checkbox from 0.71.0 only appears when the filter `lis_directory_weekly_email_live` returns true. LIS Events keeps the email code with sending off.

## [0.71.0] — 2026-11-22 — Weekly email checkbox works

- `account-forms.php`: when LIS Events 1.24.0+ is active, Account → Settings prints `lis_events_weekly_account_row()`, a real checkbox that subscribes the account email and saves as soon as it's ticked. The "Coming soon" row stays as the fallback without it. The note reads "Otherwise we only email you about…".

## [0.70.1] — 2026-11-22 — Bottom bar stays out of the way

- `phone-tabbar.php`: the bar hides while a text field has focus (phone keyboard up), and on pages with the Submit an Event step buttons (`.lis-st-nav`, sticky at the bottom), where body padding is dropped too. lis-events' "Saved" toast is lifted above the bar.

## [0.70.0] — 2026-11-22 — Phone bottom bar, quieter email setting

- New `includes/phone-tabbar.php`: on phones (≤767px) a floating green-glass pill at the bottom — Directory · Events · Jobs · Search · Account — that hides scrolling down and returns scrolling up. Current section gets a clay dot. Search opens a sheet with the site search box. Hidden while the Astra mobile menu is open, or with `body.lis-tabbar-off`. Body gets 84px bottom padding on phones. Filters `lis_directory_phone_tabbar_enabled`, `lis_directory_phone_tabbar_tabs`. Audit item 38 (mockup: pill, tabs a, glass 2, hides on scroll).
- Settings: the Weekly email row is a quiet line (15px grey text, 16px disabled checkbox, small "Coming soon" tag) instead of "(coming soon)" in italics; section titles use the body font, 18px semibold, normal letter-spacing (the theme's heading tracking looked squeezed). Item 43.

## [0.69.1] — 2026-11-22 — One h1 on Add Listing, not zero

- Add Listing hides the theme's page title, so after 0.69.0 turned the link dialog's heading into an h2 the page had no h1. The same footer script now adds a screen-reader-only h1 (the page title) above a listing form when the page has none. Item 29.

## [0.69.0] — 2026-11-22 — Audit leftovers: phone list view, sign-up username, one h1

- Directory results open in List view on phones (≤600px) unless the visitor already picked a view; the default isn't saved, so a tap on Grid still sticks. Phone list cards: fixed 108px photo column (the thumb wrap used to shrink to 78–160px), 120px rows, 2-line excerpt, no category badge over the photo (it wrapped and got clipped). Desktop list cards get the same fixed 200px column. Audit item 15.
- A plain browse of the directory now shows the total ("36 listings") as well as filtered searches.
- Sign-up form: the required username fills itself from the email address until the visitor types in it, with a hint under the field. Still visible and editable; WPUM still checks it's free. Item 24.
- Pages with a front-end editor (Add Listing, Edit Listing, Post a Job): WordPress's hidden link dialog heading becomes an h2, so the page has one h1. Item 29.

## [0.68.0] — 2026-11-22 — Map loads when you scroll to it

- Listing and real-estate pages load the Google Maps script only when the map is within 600px of the screen (IntersectionObserver), instead of on page load. The Maps script is the heaviest download on a listing page and the map sits near the bottom. Audit item 33.

## [0.67.1] — 2026-11-22 — No duplicate og/twitter descriptions

- When SEOPress takes the listing description through its filter it prints og:description and twitter:description itself; the wp_head fallback now only runs when it didn't.

## [0.67.0] — 2026-11-22 — Audit batch 3: meta descriptions, smaller logo, readable labels

- New includes/listing-meta.php: listings without their own SEOPress description get one built from category, town and tagline (or the first sentence), about 155 characters, plus og:description and twitter:description (audit item 35).
- The Vendor Showcase heading image was 9,128px wide (158 KB) and loaded on every page; it's now 1000×89 (22 KB) with width/height set (item 31).
- Listing Address / Phone labels 11px → 12.5px; directory search inputs 16px on phones so iPhones don't zoom; Features label 13px (items 27–28).

## [0.66.0] — 2026-11-22 — Directory landing tiles

- New `[lis_directory_browse]` (includes/directory-browse.php): photo tiles for each top-level listing category that has local-business listings (children counted), biggest first, with a count and the newest listing photo in that category, plus a "See all N" tile. Links go to the results page with `?lis_category=`. Cached in the `lis_directory_browse_v1` transient (6 h), cleared on any listing save, term change or category edit. Attributes: `url`, `title`.
- Pages using it get the body class `lis-dir-browse-page`: on phones the banner above is shorter, the category menu is hidden (the tiles cover it), the search box and a short "Search" button share one row, and breadcrumbs are hidden.
- From mobile mockup 14 (option "Category tiles" + "Compact" search). Placed on the Local Directory page under the search banner.

## [0.65.1] — 2026-11-22 — Stat cards, take two

- The phone rule that puts the three Account stat cards in one row sat above the base `.lis-account-stats` rule in listings.css, so the base rule won. Moved below it.

## [0.65.0] — 2026-11-22 — Phone UX batch

- Listing page: Call / Directions / Website buttons under the title on every listing, not only gallery layouts. On phones the contact box sat below Related and Reviews.
- Listing page: the Website row shows "Instagram", "Facebook" etc. for social profiles and the bare domain otherwise, instead of the full URL (`lis_directory_website_label()`).
- Related listings show the listing's category instead of Jetpack's "Similar post" (`jetpack_relatedposts_filter_post_context`).
- Search results: "6 results for “coffee”" above the grid when a search or filter is active (`lis_directory_render_results_summary()`, archive + `[lis_listing_grid]`).
- Hamburger menu: "Add an event" and "List your business" for everyone, "Sign in" when signed out, "My Listings" added to the signed-in account links (also in the avatar dropdown). Filter `lis_directory_mobile_menu_extra_items`.
- Account: "Hi, Name" and "My Listings" are `<h2>` (the page already has an `<h1>`); the three Overview stat cards share one row on phones; Edit profile / Log out links get a taller tap area.
- Register: WP User Manager's sign-up fields get `autocomplete` hints (given-name, family-name, email, username, new-password) so phones and password managers can fill them.

## [0.64.4] — 2026-11-21 — My Listings on phones

- My Listings (account → Listings) shows each listing as a card on phones instead of a six-column table that was ~620px wide and scrolled sideways on a 390px screen. Labels come from `data-label` on each cell; actions sit in a row under a divider with 36px tap height.

## [0.64.3] — 2026-11-21 — Spacing, take two

- The space above the "Get found twice" card now actually shows (it sits under a floated heading, so the space goes on the heading).

## [0.64.2] — 2026-11-21 — Spacing

- More room between "The company" heading and the "Get found twice" card.

## [0.64.1] — 2026-11-21 — Listing logo fallback

- A connected job with no logo uses the listing's logo, or its main image when the listing has no separate logo. Spacing fix in the "Get found twice" card.

## [0.64.0] — 2026-11-21 — Connect a directory listing to a job

- Post a job: "The company" now offers to connect the poster's Local Directory listing ("Get found twice"). Picking one fills empty name and website fields, and the listing logo is used when no logo is uploaded. Posters without a listing get a link to add their business. `?listing=ID` preselects.
- Connected jobs show under "Now hiring" on the listing page (owners see a "Hiring?" nudge when there are none), the job page links the company name and a "See … in the Local Directory" line to the listing, and board rows get an "In the directory" mark.
- New meta `_lis_job_listing_id`, accepted only for a published listing the job's author owns (editors: any). Gigs and profiles never connect. Admin Job Details has a Directory listing ID field.

## [0.63.6] — 2026-11-21 — Plain empty states (staging only)

- Work board empty columns drop the dashed plus circle; just the heading, line and button.

## [0.63.5] — 2026-11-21 — Breadcrumb (staging only)

- Post a job and My Job Postings breadcrumbs read Home / Jobs / page, so Jobs is their parent.

## [0.63.4] — 2026-11-21 — Quieter focus (staging only)

- Work board composer fields focus with a soft pine ring like the search box; no clay outline around the whole field. Keyboard focus rings are pine everywhere on the board and post form. Focused fields stay solid (the theme turned them dotted).

## [0.63.2] — 2026-11-21 — Post form polish (staging only)

- Selected kind tile: colored ring, tint and a filled radio dot instead of a cap bar that did not follow the rounded corners.
- Section cards and the preview card draw their colored top edge as an inset shadow, so it follows the corner radius instead of tapering.

## [0.63.1] — 2026-11-21 — Post form fixes (staging only)

- Kind tiles stack their title and description; live preview fills in on load (it sits after the script).

## [0.63.0] — 2026-11-21 — Post form matches the work board (staging only)

- New assets/css/work-post.css: headline that changes with what you are posting, three colored tiles for gig / job / profile, numbered section cards with a colored top edge, rounded fields, town chips, clay submit button.
- Live preview card beside the form shows the post as it will look on the board.
- Theme page title hidden on the post page for signed-in visitors (body class lis-post-page).
- Gigs and profiles no longer say "Application link / email"; email comes first.

## [0.62.2] — 2026-11-21 — Profile card tidy (staging only)

- Profile cards stack "Works in" and availability on their own lines (each in its own span), and the headline wraps instead of cutting off.

## [0.62.0] — 2026-11-21 — Available for Work profiles (staging only)

- "Looking for work" posts are now profiles: skills (required, up to 10, searchable), towns they will work in, and availability. Type and Workplace are no longer asked.
- Work board: profile cards with photo or initial, skill chips, "Works in" towns and availability. A profile shows under every town it works in.
- Profile page: photo, name, headline, skills, Based in / Works in / Available / Rate, and "Contact <first name>" / "See their work" buttons.
- Posting from the board as "I am available" ticks the town you typed.
- wp-admin Job Details box edits skills, towns and availability.

## [0.61.2] — 2026-11-21 — Work board fixes (staging only)

- Posting from the work board now carries Where and When into the form, not just the title.

## [0.61.1] — 2026-11-21 — Work board fixes (staging only)

- Tour step markers no longer pick up the town-chip style or get clipped on the column tops; clicking the towns marker no longer filters.

## [0.61.0] — 2026-11-21 — Work board: Jobs, Local Gigs, Available for Work (staging only)

Boss's brief: three connected sections, one local workforce. Built from mockup round 2 (design 07, "The Tour"). Installed on staging for a demo; not released.

- **Local gigs**: a third post kind, `_lis_job_kind = gig` (one-time work posted by residents). The post form offers "I need a hand (a one-time gig)" with its own labels, a When field (`_lis_job_when`), and no type/workplace/website/logo. Pay period "for the job" added for flat amounts. Gigs get no JobPosting schema (noindex, like looking-for-work posts) and an "Offer to help" button.
- **/jobs/ is now the work board** (`includes/work-hub.php`, `assets/css/work-hub.css`, `assets/js/work-hub.js`): headline, one search across all three, town buttons (only towns with posts), and three columns (Jobs with type chips, Local Gigs, Available for Work). The third column only shows when "looking for work" posts are on. Old filter links (`?job_cat=` etc.) and category pages keep the classic list.
- **Filters animate**: cards that stop matching slide out, the rest close the gap (FLIP), new matches fade in. No reload.
- **Empty states**: each column says why it's empty (nothing posted yet, or nothing in that town or search) and offers Show everything or a post button.
- **Cross-links**: a gig shows how many neighbors do that kind of work; a person shows how many open gigs fit.
- **Post box** at the bottom: pick gig, job or "I'm available", type a title, town and when, see a preview card, then Continue to the full form (prefilled via `?kind=&title=&location=&when=`).
- **First-visit tour**: a quiet "Take a tour" link and numbered dots; a spotlight tour of search, towns, each column and the post box. Finishing or skipping is remembered in the browser and, for signed-in people, on their account (`lis_work_tour_done` user meta via `POST lis-directory/v1/work-tour`).

## [0.60.3] — 2026-11-20 — Cover polish: no-photo hero, Show all on the line, Safari viewer

Lucca's answers: always the card (no full-bleed); a listing with no photo gets the same layout; "Show all N photos" centred on the hero's bottom edge; the viewer looked broken in Safari.

- **No photo**: with Cover on, a listing with no photos renders the same hero (category, title, tagline) on a soft wash (`is-empty`) instead of the old header. `lis_directory_gallery_owns_title()` no longer requires photos.
- **Show all**: `align-self: center` in the thumbnail row, so its centre sits on the hero's bottom edge like the thumbnails. It now has a solid background.
- **Viewer (Safari)**: Safari doesn't resolve `max-height: 100%` on an `<img>` in a `1fr` grid row, so the photo spilled off the bottom. The image is now sized from the viewport (`100dvh - 162px`, `100vw - 168px`), the dialog is `position: fixed; inset: 0` and opaque, and the theme's `<button>` padding/min-width is reset inside `.lis-lb`, so the close and arrow buttons are round again.

## [0.60.2] — 2026-11-20 — Admin gallery box styles

- The wp-admin listing Gallery box never had styles: its CSS lived in front-end `listings.css`. `lis_directory_admin_enqueue()` now adds an inline style: thumbnails in a row, × to remove, the first photo outlined with a "★ Cover" label, "Make cover" on the rest.

## [0.60.1] — 2026-11-20 — Cover photo picker, straight cover card

Lucca liked the Cover layout's card look; asked for no tilt, the photo at its uploaded aspect ratio, and a way to choose the main photo.

- **Cover card**: no rotation. The card's width follows the photo's shape (`is-landscape` / `is-square` / `is-portrait` → `--lis-card-w`); the photo is never cropped. The full-bleed cropped hero with parallax is now opt-in: `add_filter( 'lis_directory_gallery_cover_fill', '__return_true' )`.
- **Cover photo** = the first gallery photo (it already drives the featured image, listing cards and search results), so no new meta:
  - Add Listing and Edit Listing: a "Cover" radio on every photo, both existing and newly chosen (`lis_listing_cover_photo` = attachment ID or `new-<file index>`). New `lis_directory_cover_photo_first()` moves the pick to the front before saving. The upload handler reports IDs by file index (new optional 4th arg).
  - wp-admin listing box: "Make cover" on each gallery thumb moves it to the front; saving now also sets the featured image to the first photo.

## [0.60.0] — 2026-11-20 — Listing photo layouts

Lucca's report: Headlights by Lily showed 4 tall cropped photos in a row plus an orphan 5th with empty grey space. Cause: the site skin forces `.lis-listing-gallery-img` to `clamp(240px,42vw,480px)` inside an auto-fit grid.

- New `includes/listing-gallery.php` + `assets/css/listing-gallery.css` + `assets/js/listing-gallery.js`. Setting `lis_directory_gallery_style` (Settings → Listing photo layout): `classic` (default, old markup untouched), `mosaic`, `filmstrip`, `cover`. Editors can preview any layout on a listing with `?lis_gallery=<style>`.
- **Mosaic**: one photo sits whole in an "ambient" frame (its own blurred colours fill the letterbox, never cropped); 2–5+ photos get planned grids with no empty cells and a "+N" tile; phones get a swipe carousel with a counter.
- **Filmstrip**: full-bleed rail, every photo at its natural shape, arrows + counter, aligned to the text column.
- **Cover**: wide, large photos become a full-width hero with the name over a scrim and gentle parallax; small, square, portrait or logo photos sit as a tilted card on a blurred plate beside the name; overlapping thumbnails.
- Full-screen viewer (`<dialog>`): arrows, keys, swipe, thumbnails, preloads neighbours, Esc returns focus. Photos stay plain links without JS.
- When a new layout is on: Call / Directions / Website buttons, an "Open now · until 9 pm" line, today's row highlighted in Hours, sticky sidebar on wide screens. Reduced motion turns off parallax and smooth scrolling.

## [0.59.2] — 2026-11-20 — Search audit: every listing search path fixed

Lucca's report: searching "pub" from the Local Directory hero landed on All Listings showing every business; searching again from there gave "No listings"; only /listings/ worked.

- **All Listings grid ignored the search.** `[lis_listing_grid]` (Local Directory → All Listings, where the hero form's `redirect` points) never read `lis_q`, category, features, price or open-now. It now applies all of them through the new shared `lis_directory_listing_request_filters()`, which the archive uses too. The grid's own search form now submits back to the grid page instead of jumping to /listings/.
- **New listings were invisible to the Local Directory.** The Add Listing form never saved `_lis_listing_type`, so Eichardt's, Headlights by Lily, Uptown Bagel and Know Thy Medicine were left out of `type="local-business"` grids and of `lis_type=local-business` searches. New `lis_directory_listing_type_clause()` treats a missing or empty type as local-business (matching `lis_directory_get_listing_type()`). The submission handler now saves the type, and a one-time `admin_init` backfill sets it on existing listings (option `lis_directory_type_backfill_v1` records the count).
- **Newest is the real default.** It's applied explicitly on the archive, category archives and grids, keyword searches included (before, core sorted searches by relevance while the box said "Newest"). Every sort breaks ties on ID, because the ~110 migrated listings share one publish date and came back in a different order on each load. New `lis_directory_current_sort_key()` / `_option()`.
- **Apostrophe-insensitive matching** (0.59.1) now also covers the site-wide header search (`?s=`) and the jobs board keyword box (`job_q`).
- Features filter: ticking several features now means listings with all of them (operator AND), not any one of them.
- Empty state says why: `No listings match "pub"…` for a keyword, "No listings match these filters." for filters. `lis_directory_listing_empty_message()`.
- `[lis_listing_search]`: a `redirect` URL's own query args are carried as hidden fields (a GET form drops them).

## [0.59.1] — 2026-11-20 — Apostrophe-insensitive listing search

- Keyword search on the listings archive strips apostrophes (straight ', curly ’ ‘, ʼ, `, ´ and their HTML entities) from both the search terms and the title/excerpt/content before matching, so "eichardts", "eichardt's" and "eichardt’s" (smart punctuation on Apple keyboards) all find "Eichardt's". Before, only the exact stored character matched.
- `lis_directory_loose_posts_search()` on `posts_search`, switched on by the `lis_loose_search` query var that `lis_directory_apply_search_filters()` sets alongside `s` (so the archive template's own WP_Query gets it too). Same per-term AND, `-term` excludes.

## [0.59.0] — 2026-11-17 — Vendor ticker motion

- `assets/js/vendor-ticker.js` rewritten (markup unchanged):
  - A vertical mouse wheel over the ticker scrolls the page again. Only a horizontal swipe (or shift + wheel) scrubs the row; before, every wheel tick was captured, so page scrolling froze while the cursor crossed it.
  - Constant 34 px/s instead of "one loop per 40s" (3 vendors crawled at ~20 px/s).
  - Clones extra copies of the group so the row always covers the visible width plus one loop; with few vendors the right end used to run out of logos.
  - Hover/focus eases to a stop and back (~0.5s) instead of snapping.
  - Drag/swipe scrubs with momentum (`touch-action: pan-y`, so vertical swipes still scroll); a drag doesn't open the logo link.
  - Frame loop stops off-screen and in hidden tabs; frame delta is clamped so there's no leap after a stall.
  - Under reduced motion it now returns before animating but still reveals the track.
- Logo style: each logo is sized to equal visual weight (width ∝ √aspect, base 92px, max 210×96). `lis_directory_render_vendor_logo_html()` outputs `width`/`height` from the attachment so sizing happens before load, with no reflow.
- CSS: `.lis-pv-ticker` is `user-select:none`, `.is-dragging` gets `cursor:grabbing`, `.lis-pv-ticker-logo` is `width/height:auto` (keeps aspect without JS).

## [0.58.0] — 2026-11-16 — Turn off "looking for work" posts

- Job Settings → **"Looking for work" posts** checkbox (`lis_directory_jobs_allow_seeking`, default on, REST-visible).
- Off: `[lis_job_submit]` drops the "What are you posting?" radios (sends a hidden `hiring`), the board drops "Looking for work? Post free" and the hiring/looking filter, and the archive intro no longer mentions neighbors looking for work.
- `lis_directory_save_job_fields` won't make a post a seeking one while it's off, unless it already is one or the user can `edit_others_posts`. Existing seeking posts stay listed and editable.

## [0.57.0] — 2026-11-16 — Listing sections hook

- `templates/single-listing.php`: `do_action( 'lis_directory_single_listing_sections', $post_id )` after FAQs, before the flag/claim actions. LIS Events 1.11.1 hooks it for "Upcoming at <business>" (next 5 events at that venue).

## [0.56.0] — 2026-11-16 — GA4 save/share events

- `assets/js/listing-actions.js`: `save_listing` / `unsave_listing` (listing_id, listing_title) after a successful bookmark toggle, `share` (method native/copy, content_type listing, item_id). Uses LIS Events 1.10.0's `window.lisTrack` when loaded, else `gtag`; nothing without a GA4 tag.

## [0.55.1] — 2026-11-16 — Showcase links (live check)

- House slot now links to the About page: it looked for `about-us`, but the site's page is `/about/` (tries `about`, then `about-us`).
- Stored-URL fallback only accepts post types that render (`page`, `post`, `lis_listing`, `lis_event`, `product`; filter `lis_directory_showcase_linkable_types`). Talus Rock Retreat's `/talus-rock-retreat-3/` is an old Directorist single that Snippet #49 redirects home, so the logo is unlinked until a listing is linked to the vendor.
- Slug-match step: `get_page_by_path( $slug, OBJECT, 'lis_listing' )` also searches attachments; for Talus it returned the logo's attachment page (whose URL bounced home). It now requires `post_type === 'lis_listing'`.

## [0.55.0] — 2026-11-16 — Account polish: toast, email re-confirm, working account tabs, password rules, after sign-up, settings, profiles

- **Email-confirmed toast** (`includes/account-security.php`, shared with LIS Events, `LIS_ACCOUNT_SECURITY_VERSION` 1.2.0): the confirmation link now redirects with a one-time token (10-minute transient) instead of `?lis_email_confirmed=1`, so the toast only shows after a real confirmation and never on reload or a shared URL. It has a × button, closes after 5 s (9 s for errors, paused on hover), and `history.replaceState` strips the parameter.
- **Re-confirm a changed email** (same file): `profile_update` compares old and new email; when a non-staff user changes their own, `_lis_email_unconfirmed` is set and a confirmation email goes to the new address. Skipped for staff, admins editing other users, core's `newuseremail` flow, and when `lis_account_require_email_confirmation` is false.
- **WPUM account tabs fixed** (`includes/listings-account.php`): WPUM links Settings/Password to `/account/<tab>`, which needs rewrite rules this site doesn't have (and which would shadow the real /account/listings|events|saved|settings pages). `wpum_get_account_tab_url` now points them at `/account/?lis_view=profile|password`; `[lis_account_overview]` renders WPUM's form for those. Logout → homepage.
- **Password rules** (new `includes/account-forms.php`): register, change-password and reset-password forms list WPUM's strong-password rules under the field and tick them off live (`aria-live`, `aria-describedby`). Rules come from WPUM's filters; hidden when strong passwords are off; never blocks submit. Filter `lis_directory_password_rules`.
- **After sign-up**: the register page remembers `?redirect_to` or a same-site referrer (sessionStorage); WPUM's "Registration complete" message gets Continue where you left off / Browse this weekend (`?when=weekend`) / Submit an event and a check-your-inbox line. Filter `lis_directory_signup_next_steps`.
- **`[lis_account_settings]`** for /account/settings/: profile + password links, a disabled "weekly email (coming soon)" preference, and "Request account deletion" (nonce'd admin-post → core `wp_create_user_request( …, 'remove_personal_data' )` + `wp_send_user_request`). Shows "in progress" while a request is open; staff can't use it. An admin finishes it in Tools → Erase Personal Data and deletes the user; nothing is deleted automatically.
- **Public profiles off**: WPUM's profile page redirects (signed in → /account/, guests → home) and the View Profile tab is removed (`lis_directory_hide_public_profiles`). Uploads through WPUM forms over 5 MB are rejected (`wpum_upload_file_pre_upload`, `lis_directory_wpum_max_upload_bytes`).

## [0.54.2] — 2026-11-16 — Saved tab heading

- `[lis_saved_listings]` no longer prints its own `<h1>Saved</h1>`; /account/saved/ showed "Saved" twice (page title + shortcode heading).

## [0.54.1] — 2026-11-16 — Log out everywhere: header account menu, mobile menu, Overview

**Why:** the only Log out link on the site was in WP User Manager's sidebar on /account/, which went away when `[lis_account_overview]` replaced `[wpum_account]`.

- **Header account menu** (new `includes/account-menu.php`, signed-in users only). The header avatar is the Astra theme's Header Builder "Account" element; free Astra can only make it a link (to /profile/), so the plugin enhances it instead of the theme being edited: clicking the avatar (desktop and mobile header) opens a dropdown with the user's name, Account, Saved, My Events and Log out. Closes on outside click / Escape; `aria-haspopup` / `aria-expanded` set. Without JavaScript the avatar stays Astra's link.
- **Mobile hamburger menu:** the same links are appended to Astra's mobile menu (theme location `mobile_menu`, `#ast-hf-mobile-menu`) via `wp_nav_menu_items`. Other menus are untouched.
- Saved and My Events only appear when their `/account/<slug>/` page is published (`lis_directory_account_page_url()`).
- **Overview:** Log out link next to "Edit profile & password" in `[lis_account_overview]`.
- Every Log out link is `wp_logout_url( home_url( '/' ) )`: nonce included, lands on the homepage.
- Filters: `lis_directory_account_menu_items`, `lis_directory_account_menu_enabled`.
- **Fix (also in the 0.54.0 GitHub release zip):** `includes/account-security.php` wraps its body in an if-block (`LIS_ACCOUNT_SECURITY_VERSION` 1.0.1). The early-return guard let PHP declare the functions anyway, so the second plugin's copy fataled with "Cannot redeclare".

## [0.54.0] — 2026-11-16 — UX audit: email confirmation, no passwords in email, Saved + Overview tabs, Showcase links

**Security**
- **No plain-text password in the welcome email.** The welcome email is WP User Manager's "Registration confirmation" (third-party), whose default template ends "Password: {password}". New `includes/account-security.php` filters `wpum_get_email` to drop any text containing `{password}` and append sign-in + password-reset links when the template has none, and points the `{password}` tag at an empty callback through `wpum_email_tags`, so a later template edit can't bring it back. No WPUM files are touched.
- **Email confirmation before submitting.** Every account registered from now on is flagged `_lis_email_unconfirmed` and emailed a one-time link (`?lis_confirm_email=<id>&key=…`; only a `wp_hash_password()` hash of the key is stored). Until it's clicked, `lis_account_email_confirmed()` is false and `[lis_listing_submit]` / its handler and new posts via `[lis_job_submit]` / its save handler are refused with a notice and a "Resend confirmation email" button (rate-limited to one per 2 minutes). Existing accounts have no flag and pass; editors/admins (`edit_others_posts`) always pass; users an admin creates in wp-admin skip it. Sign-in, browsing, saving listings and editing an existing job are not blocked. Hooks: `lis_account_require_email_confirmation`, `lis_account_email_confirmed` (filter), `lis_account_after_email_confirmed` (action), `lis_account_email_confirmed_redirect`.
- `includes/account-security.php` ships byte-identical in LIS Events (1.9.0). A `LIS_ACCOUNT_SECURITY_VERSION` guard makes the first copy loaded win, so hooks register once with either or both plugins active. Keep the two copies in sync.

**Account tabs** (the Overview / Listings / Events / Settings bar is Spectra buttons on WP pages under /account/, not plugin code)
- `[lis_saved_listings]` (new "Saved" tab): the user's bookmarked, published listings (`_lis_listing_bookmarks`, newest first) as normal listing cards, each with an Unsave button (nonce'd `admin_post_lis_directory_unsave_listing`, works without JS, also prunes bookmarks to listings that are gone). Empty state links to the directory (`lis_directory_browse_url`).
- `[lis_account_overview]` (Overview tab): Overview is the WPUM account page, so its `[wpum_account]` rendered the profile Settings form. The new shortcode shows counts of my events (when LIS Events is active), listings and saved listings, each linking to `/account/<slug>/` when that page exists (`lis_directory_account_page_url()`), plus Submit an event / Add a listing buttons and the email-confirmation notice if pending. When WPUM's `tab` query var is set (`/account/password/` …) or `?lis_view=profile`, it renders `[wpum_account]` instead, so profile and password editing stay reachable via "Edit profile & password".
- My Listings empty state: primary "Add a listing" button. New `lis_directory_add_listing_url()` (the `/services/local-directory/add-listing/` page, else the first page with `[lis_listing_submit]`; filter `lis_directory_add_listing_url`).

**Vendor Showcase links**
- Why the two live slots broke: neither vendor has a published `lis_listing`, so `lis_directory_vendor_listing_url()` fell through to returning the stored `_lis_pv_link_url` as-is: Living in Sandpoint's `/listings/living-in-sandpoint/` (listing not published → 404) and Talus Rock Retreat's old `/talus-rock-retreat-3/` (no such post → WordPress redirected to the home page).
- New order: linked listing → stored URL that is a published listing → same-slug listing → **published listing with the vendor's exact name** → **house slot → About page** → stored URL **only if off-site, or on-site and still resolving to a published page/post** → otherwise '' (item renders unlinked).
- `lis_directory_vendor_is_house()`: `_lis_pv_house` = '1', or the vendor title equals the site name (filter `lis_directory_vendor_is_house`). House cards drop the "Sponsored — this business paid to be featured here" tooltip and open in the same tab; filter `lis_directory_house_slot_url` changes the target.

**Sign-in**
- A guest clicking Save on a listing gets the site's sign-in card (`window.lisOpenLoginCard`, from the site snippet) instead of a redirect to the login page, when the card is on the page.

### Files touched
`includes/account-security.php` (new), `lis-directory.php`, `includes/listings-submission.php`, `includes/jobs-submission.php`, `includes/listings-account.php`, `includes/shortcodes.php`, `assets/js/listing-actions.js`, `assets/css/listings.css`, version files.

### Needs doing in wp-admin
- Add a "Saved" page at `/account/saved/` with `[lis_saved_listings]`, and a "Saved" button in the Spectra tab bar on each account page.
- On the Overview page (`/account/`, page 4361) replace `[wpum_account]` with `[lis_account_overview]`.
- Talus Rock Retreat's slot is unlinked until it has a published listing (or an off-site Link URL).

### Known limitations
- Confirmation is checked at submit time only; changing your email address later doesn't re-trigger it.
- The account-security file is duplicated across both plugins by design (each works alone); edit one, copy to the other.
- Not verified on the live site: the WPUM email filter, the confirmation flow and the new shortcodes were checked with stubbed WordPress functions and `php -l`, not against a real WP install.

## [0.53.1] — 2026-11-16 — Plan step: Standard's "Annually" shows selected

- Seen live right after 0.53.0: Standard and Featured each render an Annually / Start monthly pair, and both pairs share the `lis_listing_start` radio name. So Featured's pre-checked "Annually" unchecked Standard's on load, and the visible Standard pair showed nothing selected. The server already treated "nothing posted" as annual, so no wrong charge was possible. Now the visible pair always has a pick, defaulting to its own Annually.

## [0.53.0] — 2026-11-16 — Free job board with "Looking for work" posts; 3-month monthly start for Standard/Featured

**Jobs (client request: free board for local churches and neighbors)**
- Posting is free and goes live right away. When no Job Posting product is configured (the live setup), a new post is published as soon as it's saved instead of waiting in "pending". The admin gets an email with an edit link so a bad post can be pulled fast. Expired posts get a "Renew (free)" link in My Job Postings. The paid mode still works if a product is ever configured.
- New post type: "I'm hiring" or "I'm looking for work" at the top of the form (`_lis_job_kind`; old posts count as hiring). For job seekers the labels change: "What kind of work…", "Your name", "About you", "How to reach you", Photo, and no deadline. The board has a Hiring / Looking for work filter and a "Looking for work" chip, and the single page reads "About me" with "Contact" / "View profile" buttons. Seeker posts get no JobPosting schema and are noindexed, so their contact details stay out of Google.
- Board header "Local Jobs" with a one-line intro, plus "Post a job" and "Looking for work? Post free" buttons. `/post-job-opening/?kind=seeking` opens the form preset to seeking.

**3-month start (Standard and Featured)**
- The Add Listing plan step (and finishing a draft) offers either Annually or "Start monthly: $X/mo for 3 months, then $Y/yr". Annual is the default. Claims, dashboard upsells and renewals, and product pages stay annual. Showcase is unchanged (monthly or annual).
- A new monthly Standard/Featured subscription is flagged `_lis_trial_to_annual` at checkout. After its 3rd payment, it switches itself to annual in place, using the same switch as the admin page: no charge at that moment, and the annual price is charged on the next payment date. The customer is emailed then, so they have about a month's notice and a link to cancel. If it can't switch automatically (coupon, or a payment method that can't change amount), the admin is emailed instead.
- Cart, checkout and invoices show "Monthly for your first 3 months, then $Y/yr + tax…" on those lines.
- Switch to Annual page: 3-month starts get their own "On the 3-month start" list (payments made, next date). The "Still monthly" list only holds the older monthly customers, who are not converted automatically (client decision).
- Internals: `lis_directory_plan_billing()` now honors 'month' for every tier and defaults to annual. The form says what it wants via `lis_directory_requested_billing()` (Showcase posts `lis_listing_billing`, Standard/Featured post `lis_listing_start`). The monthly variations stay blocked on product pages and bare links, and are only allowed through the owner's own trial checkout link (`lis_trial`). Also added: `lis_directory_plan_has_trial()` and `lis_directory_trial_months()` (filterable, default 3).

## [0.52.6] — 2026-11-14 — Finish a saved draft: choose a plan from Edit Listing

- A listing saved with "Save & finish later" could be edited but never paid for: the edit form had no plan step, and My Listings offered no plan link for drafts. For the owner's own unpaid business draft (not expired, not real estate), the edit form now shows the same "Choose your plan" step as Add Listing, pre-selecting any plan picked at an abandoned checkout, and its button reads "Continue to checkout". Same rules as Add Listing apply: at least one photo, and a Showcase category that isn't taken. "Save & finish later" stays available there. My Listings shows a "Finish & choose a plan" link on those drafts.
- Refactor: the plan step is now `lis_directory_render_plan_step()`. Checkout is shared by both forms through `lis_directory_resolve_showcase_vendor_term()`, `lis_directory_save_pending_showcase_vendor()` (this reuses an existing pending entry, so going to checkout twice doesn't create a duplicate) and `lis_directory_start_listing_checkout()`. Eligibility is `lis_directory_listing_can_choose_plan()`. If a draft switches away from Showcase after an abandoned checkout, its never-paid pending vendor entry is trashed.

## [0.52.5] — 2026-11-11 — Bare add-to-cart links can't add monthly Standard/Featured

- Found by the live re-checks: a bare `?add-to-cart=6724` (or `6727`) link, naming the monthly variation directly, still put monthly Standard/Featured in the cart. The product-page form and the Store API were already refused. WooCommerce validates such a link as a simple product, so `$variation_id` is empty and the variation's id arrives as `$product_id`; `lis_directory_block_retired_plan_variation()` now checks whichever id names the item being added. Renewal and resubscribe requests stay exempt, so existing monthly subscribers are unaffected.

## [0.52.4] — 2026-11-09 — Standard/Featured product pages show annual only

- Seen live after 0.52.2: the cart correctly refused monthly Standard/Featured, but the public product pages still offered "Monthly" in the Billing dropdown, with no warning until Add to cart, and the heading read "From: $10.00 / month". On those two products (the annual-only tiers) the dropdown now lists only Annually, pre-selected (`woocommerce_dropdown_variation_attribute_options_args`), so an express-pay button can't pick Monthly either. The price shows the annual variation's price, e.g. "$90.00 / year" (`woocommerce_get_price_html` + `woocommerce_variable_subscription_price_html`). Vendor Showcase's page is unchanged (both periods).

## [0.52.3] — 2026-11-09 — Switch to Annual email drafts show "$"

- Seen live: the **Email draft** text read "&#36;10.00/month". `wc_price()` writes the dollar sign as an HTML entity, which a browser decodes but a `mailto:` body doesn't. The draft's amounts are now decoded to plain text, and the current monthly price says "plus tax", to match the annual line. The confirm dialogs were already correct.

## [0.52.2] — 2026-11-09 — Close the monthly back door; business name for business listings only

Found in a live re-check of 0.52.0/0.52.1:

- **Monthly Standard/Featured could still be bought** through WooCommerce's own add-to-cart: the public product pages (`/product/local-directory-listing/`, `/product/feature-my-listing/`) still offered Monthly in their Billing dropdown, and a hand-made `?add-to-cart=6723&variation_id=6724` link put "$10.00 / month" in the cart. Now `woocommerce_add_to_cart_validation` refuses the monthly variation of each annual-only tier with "Standard and Featured listings are billed annually", and `woocommerce_variation_is_active` greys it out in the dropdown. Variations are found through `lis_directory_resolve_plan_variation()`, so there are no hard-coded ids. Only add-to-cart requests are checked, and resubscribe/renewal requests are exempt, so existing monthly subscriptions renew (and can be paid manually) as before. Vendor Showcase keeps both periods.
- **Business name only for business listings.** Real-estate rentals/sales are also `lis_listing`. The required checkout "Business name" and the "Business:" line on orders now skip them (`lis_directory_is_business_listing()`). Real estate is free today, so this only matters if it's ever priced.

## [0.52.1] — 2026-11-09 — Business name field shows at checkout

- Found in the live check of 0.52.0: this site hides WooCommerce's Company field (Customizer → WooCommerce → Checkout), which removes it from the checkout fields entirely, so 0.52.0's "make it required" had nothing to act on. `lis_directory_require_checkout_business_name()` now adds the field back (after Last name) when the cart holds a listing, then marks it required as "Business name" with the listing's name pre-filled. Checkout for anything else is unchanged.

## [0.52.0] — 2026-11-09 — Annual-only Standard/Featured; business name on invoices

Client request: Vendor Showcase (the scrolling business-card slot) stays $100/mo, with the annual option kept. Standard and Featured are annual only. Invoices should name the business.

- **Billing per tier.** New `lis_directory_plan_billing( $tiers, $requested )` (filter `lis_directory_plan_billing`): Standard and Featured are always annual. Showcase uses the buyer's pick, monthly by default. Every checkout path goes through it: the Add Listing wizard, the claim form, the dashboard's Feature / Join the Showcase links, the Standard renew link and the bundle-checkout handler. A `?billing=month` on a Standard/Featured link is ignored. In the plan pickers the global Monthly/Annually toggle is gone. Standard and Featured cards show their `/yr` price. The Showcase card shows "$100/mo, or $1,000/yr", and a Monthly/Annually choice appears only while Showcase is selected. My Listings: "Standard (annual)" renew link; "Join the Vendor Showcase (monthly) · or annually". Prices are still read live from WooCommerce. Existing subscriptions are untouched. The Standard/Featured monthly variations stay in WooCommerce, but our flows never add them.
- **Business name on orders.** Any line item carrying `_lis_listing_id` shows "Business: <listing title>" through `woocommerce_order_item_get_formatted_meta_data`: order emails, customer order view, admin order screen, subscriptions and renewals. It is computed at display time, so existing orders show it too.
- **Business name required at checkout.** When the cart holds a listing, WooCommerce's optional "Company name" becomes a required "Business name", pre-filled with the listing's name (`default_checkout_billing_company`) when the buyer has none saved. It goes into the order's billing address on the invoice. Classic (shortcode) checkout, which the site uses. The add/edit listing forms already required a business name.
- **New: Vendor Showcase → Switch to Annual** (`includes/annual-switch.php`). Existing monthly Standard/Featured subscriptions keep billing monthly; this page lets an admin move them over once the customer agrees. It lists each one (business, customer contact, plan, current price incl. tax, annual price, next payment date), sorted by next payment. Each row has an **Email draft** button (a `mailto:` with a ready-to-edit message quoting their prices, savings and date) and **Switch to annual**, with a confirm that states what will be charged and when. The switch edits the existing subscription in place: line item → annual variation and price, billing period → 1 year, tax and totals recalculated, a note naming who did it. The **next payment date is kept**, so nothing is charged at switch time. **Undo** is available until the first annual renewal. It refuses, and says why, for coupons, non-active subscriptions, or payment methods that can't change amounts (e.g. PayPal Standard). Tested against a WooCommerce Subscriptions stand-in only. The first real switch is the live proof.

## [0.51.2] — 2026-10-09 — Subscriptions replace one-time terms cleanly

Rule from Lucca: no one-time listing charges, except as a deliberate stopgap for Directorist-era listings until their terms end. Checked live first: Standard (#6723) is already a real subscription ($10/mo, $90/yr; order #8881 → active yearly subscription #8882), and the only products are the three subscription tiers plus the $0 job listing. The legacy one-time listings (Pivo Peaks to Oct 31, All About Chimneys to Nov 12, 5th Avenue Car Wash to Nov 14, Landshapers to Dec 8) do expire on their own, as intended. Two gaps around that hand-off are fixed:

- **A subscription no longer inherits an old end date.** `lis_directory_handle_featured_listing_order()` left `_lis_listing_expiry` in place when an order started a subscription. A legacy or expired listing that moved onto Standard kept its one-time date, and the daily sweep would draft it on that date while the owner kept paying (the Renews row already warned admins about exactly this). Now, when the paid order created a WooCommerce subscription, the listing's `_lis_listing_expiry` and `_lis_listing_expired` are removed. The subscription's own ended handlers decide when it goes down. One-time orders are unchanged.
- **Backstop in the sweep.** `lis_directory_expiry_due_meta_query()` (the daily sweep and the Real Estate screen's preview) skips listings with `_lis_listing_standard_active`, so any listing that already has both a subscription and a stale date is protected straight away. Migrated Directorist listings never get that flag, so their stopgap terms still end on schedule.
- **A way onto the subscription.** My Listings showed an expired business listing with no way to pay for it. Business listings that are expired, or published on a one-time term, without Standard now get "Renew / Keep it listed: Standard monthly · or annually" links, built with the existing `lis_directory_build_listing_checkout_url()`. Paying re-publishes the listing (the existing auto-publish) and, per the first fix, clears the old date. Real estate is unaffected.

Verified locally: of three published listings past their end date, the one with an active Standard subscription is skipped and the other two are drafted. The preview list matches. Lint is clean.

## [0.51.1] — 2026-10-07 — Real estate filters: price boxes match the dropdowns

- Seen live after 0.51.0: Astra's `input[type="number"]` and WooCommerce's `select` rules (0,2,1) outrank the single-class search-form controls, so on the For Rent / For Sale filters the Min/Max price boxes had a grey fill, square corners and a different height from the dropdowns beside them. `.lis-re-filters .lis-re-filter .lis-listing-search-input/-select` (three classes, scoped to the real-estate filter only) now sets one height (46px), padding, background, border, radius and color for both, from the existing `--lis-dir-search-input-*` variables. The Search button matches the height. No new variables, and the business search form is unchanged. Checked on staging with computed styles: both controls are now white, 6px and 46px.

## [0.51.0] — 2026-10-07 — Real estate (For Rent / For Sale) moves off Directorist

LIS Directory now runs the whole real-estate path. Nothing on it depends on Directorist any more. Directorist's two real-estate directory types were empty (0 listings each), so there's no data to migrate. This release rebuilds the workflow and the pages.

**Model: no new post type.** `lis_listing` already had a directory-type field (`_lis_listing_type` = `real-estate-rent` / `real-estate-sale`) plus bedrooms, bathrooms, sq ft and a Sold/Rented flag, a dashboard Sold toggle, a per-type grid and the migration mapping. Real estate needs everything business listings already have: photo upload, gallery, address and map, contact box, owner dashboard, moderation and the expiry cron. So `includes/real-estate.php` adds a field group and rules on top of that one model instead of forking it the way LIS Jobs did.

- **Fields** (`_lis_listing_{key}`, registry in `lis_directory_get_real_estate_fields()`, the same `register_post_meta` style as the other listing fields). Rent: `rent` (monthly), `deposit`, `available_date`, `lease_term` (month-to-month / 6 / 12 months / other), `pets` (no / yes / ask), `utilities`. Sale: `sale_price`, `lot_size`, `year_built`, `sale_status` (active / pending / sold). Both: the existing `bedrooms`, `bathrooms` (halves allowed), `sqft`, plus `area`, a filterable list of Bonner County communities (`lis_directory_real_estate_areas`). Address, phone, email and photos are the shared listing fields. Prices are stored as plain numbers so they can be range-filtered.
- **wp-admin:** the new rows sit inside the existing Listing Details box (new `lis_directory_listing_meta_box_type_rows` action) and show/hide with the Directory select. The old "Mark as Sold / Rented" checkbox is now rent-only ("Mark as Rented"). A sale listing's Sold flag follows its Status select, and the dashboard toggle keeps the two in step.
- **Submit / edit: `[lis_real_estate_submit]`.** Logged-in only, honeypot + nonce, real-image upload checks (the business form's `lis_directory_handle_listing_photos_upload()`), at least one photo. Saves as **pending** and emails the site admin. On create it's the one-question-per-panel wizard. `listing-form-wizard.js` gained `data-show-if` (rent-only and sale-only panels are skipped, and their fields are disabled so hidden `required` inputs can't block the browser's own validation) and `data-review-labels` ("Label: value" review rows). The business wizard is unchanged. `?listing_id=` gives the owner a flat edit form. Editing doesn't send a published listing back to review, the same rule as business listings. Dashboard Edit links route real-estate listings here, and the Feature / Vendor Showcase upgrade links are hidden for them.
- **Archives: `[lis_real_estate type="rent|sale"]`** on an ordinary page. Filters: min/max price, beds+, baths+, area, and sort (newest / price up / price down). Plain GET, numbered pages (36 per page), sold and rented listings left out. Cards reuse `.lis-listing-card`, with Gabarito price and title, facts line, area and available date.
- **Single:** `templates/single-real-estate.php`, routed by type (theme override: `single-lis_listing-real-estate.php`). Gallery, price, status badge, facts bar, description, details list, video, report form, contact box and map (area-level map when there's no street address). No hours, reviews, claim, features or Showcase offer.
- **Business directory leaves real estate out.** The `/listings/` archive, category archives, keyword search and an untyped `[lis_listing_grid]` now exclude the two real-estate types unless `lis_type` asks for one explicitly.
- **Schema:** `RealEstateListing` (a WebPage type, with `datePosted` and `leaseLength`) → `Offer` (`businessFunction` Sell, or LeaseOut with a per-month `UnitPriceSpecification`; availability InStock / LimitedAvailability for sale-pending / SoldOut) → `itemOffered` `Accommodation` (bedrooms, bathrooms total/full/partial, `floorSize` in FTK, `yearBuilt`, `petsAllowed`, `PostalAddress`). Accommodation was chosen over Residence because Residence has no bedroom, bathroom or size properties. Google has no real-estate rich result, so this is descriptive markup only.
- **Sold / rented → noindex.** These listings stay reachable but get `wp_robots` noindex, an `X-Robots-Tag` header, and SEOPress's own `_seopress_robots_index` (which also drops them from the SEOPress sitemap). The flag is only removed if this plugin set it (`_lis_listing_re_noindex`). Also filtered out of `seopress_sitemaps_single_query` / `wp_sitemaps_posts_query_args`. Expired listings are unpublished, so they 404.
- **Expiry: explicit by default.** On first publish, or a republish after expiring, a real-estate listing gets an expiry **60 days out for rentals and 180 for sales** (settings). It never copies or keeps a stale date and always honors "Never expires". That's the 2026-08-29 lesson, when a stale `_expiry_date` copied without checking never-expire unpublished 77 listings. The Listing Details "Expires" field now writes only when the admin actually changes it. In the block editor the meta box posts *after* publish, and its blank field used to wipe a date the publish had just set. The sweep's query is now `lis_directory_expiry_due_meta_query()` and returns a count.
- **LIS Listings → Real Estate** settings page: rental and sale lengths, the three page IDs, "Create real estate pages" (For Rent `/services/real-estate/for-rent/`, For Sale `…/for-sale/`, List a Property `…/list-a-property/`, created under the Real Estate page), a table of every real-estate listing with its expiry, and a read-only list of exactly what the next daily expiry sweep would unpublish, plus a nonce-protected "Run the expiry check now".
- **Pricing: not decided, so it's free and moderated.** The hook to charge later is the `lis_directory_real_estate_checkout_url` filter (`lis_directory_real_estate_checkout_url()`). Return a checkout URL and new listings are saved as drafts flagged `_lis_listing_awaiting_payment` and sent there.
- CSS: the real-estate block at the end of `assets/css/listings.css`. Wizard number, date and tel inputs get the same underline style as text inputs. 8 new `--lis-dir-re-*` variables (THEMING.md).

Verified on a local WordPress (PHP 8.5, SQLite) over real HTTP: rental and sale submitted as a Subscriber (pending + correct meta, sale fields ignored on a rental), validation errors with prefill, honeypot (nothing created), bad nonce rejected, publish stamps 60 / 180 days, never-expire stays blank, an admin-set past date is kept and swept (drafted + flagged + 404), and a republish restamps. Also checked: archive filters (price, beds, baths, area, sort), sold → noindex meta + header + SoldOut + off the archive, the dashboard toggle back to available removes the noindex, owner edit, the business archive and search exclude real estate, the wizard walked in a browser for rent (sale panels skipped, review rows labelled, submitted), and the business wizard unchanged. No PHP warnings.

## [0.50.2] — 2026-10-04 — Payment Audit: real payments win; date-based account match

Triggered by checking the four proposed matches against the live orders instead of trusting the tool:

- **#5398 (the order 0.50.0 linked to Pivo Peaks and made its Payment reference) is not a payment.** It belongs to the owner's own account, has no payment method, and sits in a batch of seven $60 orders (#5392–#5398) created in the same minute on Oct 31, 2025 — admin tooling, not a charge. Pivo's real payment is #5306: Joey Bowden, Amex, $60, Oct 29, 2025. So "latest order" is now "latest order that was actually charged" (has a payment method), falling back to the latest if none was.
- **The "predates the order" check used post ids, which are wrong for Directorist.** Pivo's Directorist listing has id 45 but was created Oct 31, two days *after* its owner's Oct 29 order (Directorist sells the plan first, then you create the listing). `lis_directory_audit_single_directorist_listing()` now compares dates: the account's single Directorist listing may be created up to 14 days after the order, never months after.
- The other three matches (Kyla Kulp → All About Chimneys, Eric Mann → 5th Avenue Car Wash, Devin Watson → Landshapers) were confirmed against real card payments, the Directorist listing created the same day as the order, and the same author and title on the new listing.
- Not matched, on purpose: "Jay Lewis Rental" orders #5441/#5443/#5468 — job/rent plans bought in Nov 2025 by an account whose two current listings are rentals created months later.
- Does not rewrite a Payment reference that is already set; Pivo Peaks' (set to #5398 by 0.50.0) is corrected by hand.

Verified on real WooCommerce 11.2 in the local harness: plan-first listing (2 days after) matches, 90-days-later does not, real payment preferred over a later hand-made order, and the earlier suites still pass.

## [0.50.1] — 2026-10-04 — Payment Audit: use Directorist to place the orders that name no listing

After 0.50.0's Apply, 15 paid orders were left unmatched; six were real buyers whose orders never recorded a listing. Asked to check Directorist: it is still installed and its `at_biz_dir` listings carry an author.

- `lis_directory_audit_single_directorist_listing()`: an order with no `_listing_id` is matched to the paying account's Directorist listing **only when the account owns exactly one** (`at_biz_dir`, any status) **and that listing's id is lower than the order's** (a listing created after a purchase can't be what it paid for). That listing then goes through the usual `_lis_migrated_from` pairing to its `lis_listing`. Shown as "(matched by account)"; applied by the same Apply. Guests, multi-listing accounts, post-dated listings and unmigrated listings stay unmatched.
- Checked against the live data first (read-only): Joey Bowden #5306 → Pivo Peaks Alehouse, Kyla Kulp #5456 → All About Chimneys, Eric Mann #5472 → 5th Avenue Car Wash, Devin Watson #5549 → Landshapers — each account has exactly one Directorist listing, created just before its order. The three "Jay Lewis Rental" orders (#5441, #5443, #5468, Nov 2025) are not matched: the account has two Directorist listings, both created *after* those orders, so they were bought for something that no longer exists.

Verified on real WooCommerce 11.2 in the local harness: single-listing account matched and applied (listing id + legacy Directorist id on the order, payment reference filled); two-listing account, post-dated listing, guest order and unmigrated listing all left alone; an order that names its listing still takes the normal path; the earlier audit suite still passes.

## [0.50.0] — 2026-10-04 — Payment Audit: old orders belong to the new listings

Requested: make the renewal/payment info filled for every order ever, list the expired ones, and have the old Directorist orders point to the new `lis_listing` versions so those are the listings their payments apply to.

- **`includes/payment-audit.php`, Vendor Showcase → Payment Audit** (manage_options). Walks every paid order (`completed`/`processing`/`on-hold`/`refunded`, total > 0; free $0 Directorist plans excluded) and finds its listing two ways: `_lis_listing_id` on the line item (orders placed through this plugin) or the order's `_listing_id` (a Directorist post id) resolved through `_lis_migrated_from`, the pairing the Directorist migration recorded. One row per listing, latest order wins. A title-only match is shown but flagged and never applied.
- **Where each stands:** from its WooCommerce subscription if it has one (found through the listing's references *or* through its orders, so an empty Payment reference doesn't hide it) — renewing with date / on hold / cancelled-access-ends / lapsed; otherwise from its Expires date — runs to / expired / never expires / no term. Sections: **Expired/lapsed** (with CSV), **Paying or in term but not published**, **To apply**, and **orders I couldn't match** (Directorist listing deleted or never migrated, or no listing id — mostly early tests).
- **Apply** (nonce-protected, recomputed server-side, idempotent): for each certain pairing, writes `_lis_listing_id` on the old order's line items — exactly how this plugin's own orders carry it — plus `_lis_legacy_directorist_id` (the original Directorist listing) and a private order note; and sets the listing's `_lis_listing_paid_order_id` to its latest order if empty. Nothing else changes. Linking can't trigger a purchase handler: those only react to a *status change* on this plugin's own tier products, which old Directorist plan products aren't (tested: cycling a linked old order's status publishes and grants nothing). No legacy product was needed.
- **Renews row** now covers one-time listings: "One-time term — runs to <date>", "Expired <date>" or "Never expires", instead of "no subscription".

Verified on real WooCommerce 11.2 with real orders in both formats and the Subscriptions API stand-in: 7 listings from a mix of migrated Directorist-era, new-style with active and cancelled subscriptions, a draft that is paying, a repeat-purchase listing, a title-only match, a deleted Directorist listing, an order with no listing, and a free order. Checked standings, both lists, apply (references filled, 4 old orders linked, title-match/unmatched/free orders untouched, statuses unchanged, note written, re-run does nothing, non-admin blocked), the CSV in isolation, and the Renews row. Not yet run against your real data.

## [0.49.0] — 2026-10-03 — Renewal date in the listing editor; paid orders auto-complete

- **"Renews" row** (`lis_directory_render_listing_renewals()`, `includes/listings-pricing.php`; shown in `includes/listings-meta.php` right under Payment reference). Read-only, from WooCommerce Subscriptions. A listing can point at its subscription in several places depending on how it was bought — the generic payment reference, the Standard / Featured order ids, its Vendor Showcase entry — and each may hold a subscription id *or* a parent order id (the Payment reference on a real listing was an order number), so `lis_directory_get_listing_subscriptions()` resolves every candidate both ways and de-duplicates. Per row: plan, status, **Renews <date>** (or "Cancelled — access ends <date>", "Ended <date>", "On hold (payment needs attention)"), amount, and a link. With no subscription it says so and that the listing won't renew or auto-expire. Wording on the row tells you not to set an Expires date on a subscription listing (the daily sweep would unpublish it on that day even while the customer is still paying).
- **Auto-complete** (`lis_directory_autocomplete_fulfilled_order()`, hooked on `woocommerce_order_status_processing` at priority 99 so the listing-tier, claim and job handlers have all run first). These are virtual, non-downloadable products, so WooCommerce leaves them in Processing forever. It completes an order only when **every line is ours and delivered**: a tier line whose listing is published (and, for Showcase, whose vendor is actually `active`), or a Job Posting line whose job is published. Anything else is left for a person: an unrelated product in the same order, a tier line with no listing attached, a Showcase held `pending` because someone else took the category in the meantime (the buyer was charged but got nothing — a human should see that, not have it quietly marked done). Adds an order note. Disable with `add_filter( 'lis_directory_autocomplete_orders', '__return_false' )`.
- Not changed: it does not complete the Payment Test order, and does not touch refunds, failed or on-hold orders.

Verified on real WooCommerce 11.2 in the local WordPress harness (rebuilt — the overnight scratch cleanup deleted the old one). Auto-complete, 13 checks over real orders and real status transitions: Standard, Featured, Showcase (vendor activates, then completes), a Showcase with the slot taken (stays Processing), a claim (ownership transferred + published + completed), a job posting, an order that also holds an event ticket (listing published, order left alone), a tier line with no listing, the filter switched off, on-hold then marked paid later (publishes and completes), no double application when re-run, and the order note. Renews row, 8 checks, against a **stand-in** for the WooCommerce Subscriptions API (the paid plugin can't be installed locally): a parent order id, a subscription id, the same subscription referenced twice (one row), pending-cancel, ended, on-hold, the Showcase vendor path, no subscription, and the full editor box. The stand-in follows the documented `wcs_get_subscription` / `wcs_get_subscriptions_for_order` / `get_time()` calls but is not the real plugin, so the live Renews row is unconfirmed until seen on a real listing.

## [0.48.5] — 2026-10-02 — Fix "Open now" search returning nothing

- 0.48.4 regression, caught in live verification: the archive's own query passed `nopaging => false` even for an "Open now" search (page size `-1` = all). WordPress then built `LIMIT 0, -1`, and the query returned nothing ("No listings here yet."). `nopaging` now follows the page size.

## [0.48.4] — 2026-10-02 — D15 fix: archive grid runs its own query

- **Root cause, found with a temporary admin-only debug snippet (#52, deleted after use):** after every `pre_get_posts` callback, including ours at `PHP_INT_MAX`, the global archive query reports `posts_per_page=10` with our `posts_per_archive_page=36` still set and an **empty `request` SQL**. The object the template loops over isn't the query WordPress ran with our vars; something on the site rebuilds the main archive query. 0.48.1–0.48.3 were attempts to win on the main query, and none could.
- `templates/archive-listing.php` now runs its own `WP_Query`: the main query's vars (which already carry this plugin's search, category, feature, type and sort filters) with `posts_per_page` = 36 and `paged` on top. Pagination uses that query's `max_num_pages`.
- "Open now" applies the same after-query filter to this query and stays on one page.
- A page past the last one (for example `/listings/page/5/`) returns a real **404** instead of an empty grid.
- Removed the 0.48.3 `pre_option_posts_per_page` override. It didn't help and would have leaked the option to anything else reading it during setup. The Jetpack Infinite Scroll opt-out (0.48.2) stays: listings use numbered pages, not a "More Listings" button.

## [0.48.3] — 2026-10-02 — D15 fix: archive page size, take three

- With Infinite Scroll off (0.48.2), `/listings/` was still 10 per page and 11 pages. Something still resets the main query to the Reading setting ("Blog pages show at most" = 10) after every `pre_get_posts` callback. It left the old `-1` alone, which is why "all on one page" used to work.
- On the listing archive's main query only, `pre_option_posts_per_page` now reports 36 for the rest of query setup, and the filter is removed on `wp` (right after the main query runs). Nothing else on the page sees the change.

## [0.48.2] — 2026-10-02 — D15 fix: Jetpack Infinite Scroll on listing archives

- The real cause of the 10-per-page archive: **Jetpack Infinite Scroll** is on for the site and claims the `lis_listing` archive. Its inline settings showed `posts_per_page: 10` and `posts_per_archive_page: 36`, so our hook was running and Jetpack still overrode it. It also replaces numbered pages with a "More Listings" button.
- Listing archives (`lis_listing` post-type archive, `lis_listing_category` and `lis_listing_feature` terms) now opt out through `infinite_scroll_archive_supported`. Blog archives keep infinite scroll.
- The 0.48.1 changes (hook at `PHP_INT_MAX`, `posts_per_archive_page`) stay as belt-and-braces.

## [0.48.1] — 2026-10-02 — D15 fix: archive page size

- Verifying 0.48.0 live: `[lis_listing_grid]` paged correctly (36 / 36 / 36 / 2), but the `/listings/` archive came out at **10 per page, 11 pages**. Something else on the site resets the main archive query's page size to the 10-post Reading setting at the default `pre_get_posts` priority. The old `-1` value happened to slip past it.
- `lis_directory_set_listings_page_size()` now runs at `PHP_INT_MAX`, so it's last, and sets `posts_per_archive_page` as well as `posts_per_page`, since WP_Query prefers the former on archives.

## [0.48.0] — 2026-10-02 — Audit follow-ups: B13, B25, D15, D17, D19, D22

From the 2026-09-30 site audit (brief: "LIS Directory — Plugin Build Brief (Audit Follow-ups)", 2026-10-01). D2 (slug cleanup) ships separately.

### D19: no empty section headings on a listing

- **Description** renders only when the listing has a description (text once tags, shortcodes, whitespace and `&nbsp;` are stripped, or an image/embed). With no description, `the_content()` still runs headless, because Jetpack hangs its Related Posts placeholder off it.
- **Related** (Jetpack Related Posts): Jetpack prints its "Related" headline server-side and fills the items later over AJAX, so a listing with nothing related shipped an empty `<h3>Related</h3>`. On listings the headline is now filtered out (`jetpack_relatedposts_filter_headline`), and `listing-related-posts.js` puts the same `h3.jp-relatedposts-headline` markup back once at least one item has loaded. A listing with related items looks the same as before.

### D22: alt text on listing images

- `lis_directory_listing_image_alt()` returns the attachment's own alt, or the listing title when that's empty. Used on single gallery images, the single hero thumbnail, archive cards, `[lis_listing_grid]` / author-profile cards and the edit-form photo thumbnails.
- Jetpack Related Posts thumbnails of other listings get the related listing's title as `alt_text` when theirs is empty (`jetpack_relatedposts_returned_results`).
- Meta description: **decided in SEOPress, not here** (Titles & Metas → Post Types → Listings, built from the excerpt). No plugin change.

### B25: branded fallback image

- A listing with no photo gets `lis_directory_render_listing_fallback_image()`: the LIS logomark (inline SVG, `currentColor`) on a Pine tint, `role="img"` with the listing title as its label. Card size matches a real card thumb (170px, 200px wide in List view). The single version is 280px with the container radius.
- Colours: `--lis-dir-fallback-bg` → `--lis-dir-color-accent-soft` → `--lis-pine-100`, `--lis-dir-fallback-mark` → `--lis-dir-color-accent` → `--lis-pine-700`. No new literals beyond the existing palette fallbacks. Both are in THEMING.md.
- Cards from `lis_directory_render_listing_card()` now always have a thumb wrap, so Featured/Popular/Verified and the category badge overlay the fallback the same way they overlay a photo. The old no-photo branch that moved badges into the meta row is gone.

### D17: Popular is rule-based

- **Rule:** a listing is Popular when it's in the top **`LIS_DIRECTORY_POPULAR_TOP_PERCENT` = 10%** of published listings by views over the last **`LIS_DIRECTORY_POPULAR_WINDOW_DAYS` = 30 days**, with at least **`LIS_DIRECTORY_POPULAR_MIN_VIEWS` = 5** views in that window (so a quiet month doesn't badge whoever got one view). Constants are at the top of `includes/listings-badges.php`. Slots = ceil(published × 10%), so 11 of 110 today.
- **Counting moved to the browser.** The site is behind the WordPress.com edge cache (`x-ac: … STALE`), so most anonymous page views never reached the old `template_redirect` counter, which only saw cache misses. `listing-actions.js` now sends a `navigator.sendBeacon` to `admin-ajax.php?action=lis_directory_listing_view`. There's no nonce because cached HTML would carry a stale one.
- **Beacon protections:**
  1. **Once per listing per browser session.** `sessionStorage` key `lis_viewed_<id>`; reloads and back/forward don't recount.
  2. **Bots skipped.** An empty user agent, or one matching `bot|crawl|spider|slurp|preview|headless|lighthouse`, gets a 200 but isn't counted. Most crawlers don't run JS, so they never send the beacon anyway.
  3. **Per-IP rate limit.** At most **`LIS_DIRECTORY_VIEW_RATE_LIMIT` = 30** counted hits per IP per minute (fixed one-minute window; the counter is a transient keyed by a salted hash of the IP, so no raw IP is stored). Hits over the limit get a 200 and aren't counted.
  4. The endpoint only counts **published `lis_listing`** IDs (anything else → 400), and editors (`edit_others_posts`) aren't counted.
- Per-day counts live in `_lis_listing_views_by_day` (`Ymd => count`, pruned to the window on write). `_lis_listing_views` is still the all-time total.
- The ranked set is computed once and cached in the `lis_directory_popular_ids` transient for an hour.
- The listing edit screen's Badges box shows 30-day and all-time views and why the badge is or isn't showing.
- **Ramp-up:** the 30-day counts start at zero on deploy, so badges disappear until listings collect at least 5 views in the window. Under the old rule (≥ 20 lifetime views) 31 of 109 cards were badged.

### D15: pagination

- **`LIS_DIRECTORY_LISTINGS_PER_PAGE` = 36** on the `lis_listing` archive, `lis_listing_category` archives and `[lis_listing_grid]` (the `/services/local-directory/local-business/` page). It used to show all ~110 on one page.
- Plain numbered links (`paginate_links()`, `nav.lis-listing-pagination`), no JS. They use `/page/N/`, and page 2+ is a real crawlable URL. `get_pagenum_link()` keeps the query string, so search, category, features and sort carry across pages.
- **Open now** stays on one page: that filter runs after the SQL query, so paging it would give short or empty pages.
- `[lis_listing_grid count="N"]` with an explicit count is still a fixed preview with no pagination.
- Map view plots the current page's listings.
- Pagination colours are `--lis-dir-pagination-*` (THEMING.md).

### B13: directory rules out of the inline Page Skin

- The 266 KB of inline CSS on `/listings/cafe-95/` is mostly the site's own Code Snippets (`lis-page-skin` 72 KB, `lis-page-skin-v2` 28 KB, printed on **every** page), not plugin output. By decision, only the directory rules moved. Footer, calendar, heroes, account and the other site-wide sections stay in the snippets.
- New **`assets/css/directory-skin.css`** (12.4 KB) holds, verbatim and in order: Page Skin "Directory search: glass bar" (`.uagb-block-3ad17e27 …`), the search bar's Glass Rim rule, the 600px search-bar padding, "Listing card tags", and all of Page Skin v2 "[Single Listing v1]".
- It loads only on directory requests (`lis_directory_is_directory_request()`: single/archive/term templates, `listings.css` already enqueued, or a page containing a `[lis_listing_grid|search|author_profile|dashboard]` shortcode). It's printed as a `<link>` from `wp_head` at priority `LIS_DIRECTORY_SKIN_HEAD_PRIORITY`, just before the snippets, so the rules keep the same cascade position.
- Parity check: on the live pages (Page Skin snippet #44 prints at `wp_head` 100, so the `<link>` at 99 lands just before `lis-nav-glass` and the skin), the moved rules were swapped from the inline snippets into a stylesheet at that position, and every element's computed style (plus `::before`) was diffed. **0 differences** on Cafe 95, the Local Directory hero search and the Local Business archive, at desktop width and at 390px.

### Site snippets (for Lucca)

- Removed the moved rules from **snippet #44** "LIS Page Skin v1.1" (3,902 chars: search glass bar, its Glass Rim rule, the 600px search padding, Listing card tags) and **snippet #46** "LIS Page Skin v2" (8,449 chars: [Single Listing v1]). Snippet #36 brand overrides are untouched. Inline CSS on Cafe 95 went from 273,781 to 261,430 chars, and every page sheds about 12 KB. Site Changelog v2.20.15. To roll back, paste the matching blocks from `directory-skin.css` back at their old anchors.

## [0.47.0] — 2026-09-26 — Themeable through CSS custom properties

Requested: make the plugin restylable by setting variables instead of overriding selectors with `!important`, with defaults that already match the brand. **THEMING.md** (new, plugin root) is the contract: every variable, its default chain, the exact selector and property it styles, and the stable class hooks.

### Architecture

- Every color, radius, shadow and font now reads `var(--lis-dir-<component>-<part>, var(--lis-dir-<shared role>, var(--lis-dir-color-<palette>, var(--lis-<token>, <literal>))))`. **221 component variables**, plus 19 palette variables (`--lis-dir-color-*`), `--lis-dir-radius-control` / `--lis-dir-radius-container` (falling back to the site's `--lis-radius-control` 6px / `--lis-radius-container` 12px), `--lis-dir-font-heading` / `--lis-dir-font-body`, and `--lis-dir-focus-ring`.
- **The plugin no longer defines any custom properties.** The old per-file `:root { --lisdir-*: … }` / `--lisjob-*` alias blocks are gone. Defining component variables on `:root` from plugin CSS would have made site overrides depend on stylesheet order (`listings.css` loads *after* the site's custom CSS), and those `:root`-computed aliases couldn't see values scoped to a section. Reading with inline fallbacks has neither problem.
- Existing class names are unchanged. No selector specificity changed, no `!important` or `@layer` added. The one new rule is `.lis-listing-search-input:focus, .lis-listing-search-select:focus` (focus ring).
- Search form container reads `--lis-dir-search-bg / -backdrop / -border / -shadow / -radius / -padding`, which is everything the glass recipe needs. Verified by setting the recipe on `:root` over the Local Directory hero: computed background `rgba(22,40,31,.24)`, `backdrop-filter: blur(8px) saturate(1.2)`, border `1px solid rgba(251,250,246,.14)`, radius 12px.
- Status colors (open/closed, verified, sold, published/pending/draft/expired, job live/pending/expired) are `--lis-dir-status-*` / `--lis-dir-job-status-*` with their current meaning-bearing defaults.

### Audit: what was hardcoded (0.46.0)

- **Colors:** only the fallback hexes inside the `:root` alias blocks (all brand values already, from the 0.36.x token migration), plus four `rgba(0,0,0,…)` shadows (card, card hover, feature suggestions, Places menu) and the business-card shadow. All are now component variables with the same literal as the last fallback.
- **The Add Listing wizard green `rgb(87,104,70)` was already gone.** It was mapped to Pine 700 in the token migration. Checked live: Continue and the progress bar compute `rgb(44,82,64)` (#2C5240). What *was* still off-brand there was the 8px button radius.
- **Category and Featured badges** were already tokenized. Featured text defaults to Clay 700 now, matching what the site's `lis-brand-overrides` snippet already forces live (Clay 600 on Clay 100 was the plugin's own default).
- **Fonts:** `font: italic 700 11px/1 Georgia, serif` and `font: 500 12px/1.4 -apple-system, …` on the vendor-card / heading info icons and tooltips (each immediately overridden by `font-family: inherit`). Split into longhands, with the tooltip keeping `font-style: normal`, which the old shorthand used to reset inside the italic icon.
- **Radii:** 25× 8px, 14× 999px, 14× 12px, 12× 10px, 7× 6px, 3× 14px, 3× 4px, plus geometric 50% / 0. Mapped to the brand scale below.
- **Front-end inline styles in PHP:** the legacy Showcase thank-you box (`#7ad03a` / `#f7fff0`, off-brand green) now uses the success-notice variables (Pine 700 / Pine 100, 12px). The editor-only card admin hint (`#c00`) uses the error token.

### Intentional visual changes (everything else is computed-style identical)

Checked by swapping 0.46.0 and 0.47.0 CSS on saved copies of the live `/listings/`, a single listing, the home page (logo ticker), Local Directory (business-card ticker + search), and `/jobs/`, plus a fixture with every wizard / dashboard / badge / notice / job / vendor-card state. Every computed color, border, radius, shadow, font and spacing was compared, with transitions disabled:

1. **Controls → 6px:** search submit (was 8px; the site forced 6px with `!important`, which is no longer needed), "More filters", view toggle, all buttons (wizard Back/Continue, Save & finish later, Submit, thank-you, claim, offer, bookmark/share, job buttons), inputs/selects (8px → 6px), tooltips, photo/gallery thumbnails (4/8px → 6px), Places menu items.
2. **Badges and chips → 6px (were 999px pills):** category, Featured/Popular/Verified/Sold, open/closed, dashboard status and filter tabs, plan Save/Included tags, social links, job type, job chips and job status. The brand scale puts badges and chips on the control radius. To get pills back, set `--lis-dir-badge-radius` / `--lis-dir-chip-radius` / `--lis-dir-filter-radius` / `--lis-dir-job-chip-radius` to `999px`.
3. **Containers → 12px:** search "more filters" panel (10px), feature suggestions dropdown (6px), Places menu (10px), meta/hours/facts boxes, map, video (10px), gallery and hero photo (14px), dropzone, notices and error boxes (8/10px), report form, edit-asset box, job card logo, job notices, job single header (14px), vendor card (8px).
4. **Heading font:** listing card titles, the vendor card name and job card titles are Gabarito, not Source Sans 3. Real `<h1>`/`<h2>` headings were already Gabarito from the theme and don't change. Gabarito is wider, so some long card titles wrap one more line.
5. **Search category `<select>` text:** Ink 600 (#5C6159), was Astra's #666.
6. **Search input focus:** Pine 700 border plus a 3px Pine-15% ring (was a Pine 100 border and no ring).
7. Featured badge text: Clay 700 (see above; no change on the live site).

### Not converted

- The search text input's typed-text color is still Astra's (#666). Astra's `input[type="text"]` outranks the plugin's single-class selector, and raising specificity is off the table. Documented in THEMING.md.
- wp-admin-only inline colors (`showcase-slots.php`, `listings-features.php`, `admin.php`, `directorist-migration.php`) keep WordPress-admin colors.
- `assets/img/lis-logomark-green.svg` (`fill: #576846`) is an `<img>`, which page CSS can't reach. `lib/plugin-update-checker` is vendored.
- One pre-existing `!important` (layout margin on `.lis-pv-heading`) is untouched.

Verification: a paren-aware scan of all 8 plugin stylesheets finds **zero** hex/rgb literals outside a `var()` fallback. Hover states weren't in the computed-style comparison, but they read the same base values through the same palette mapping.

## [0.46.0] — 2026-09-22 — Cancelling the last paid tier drafts the listing

Asked directly: does cancelling a subscription put the listing back to draft? It didn't — cancelling only stripped the paid perks (Featured badge, Standard-active flag, the Showcase slot) and left the listing sitting in the directory published, for free, indefinitely. Confirmed there is no free tier: every listing is either admin-created (never went through checkout, so no subscription event ever targets it) or has to be on at least Standard ($9/mo).

- **`lis_directory_maybe_unpublish_unpaid_listing()`** (`includes/listings-pricing.php`): drafts a *currently published* listing if `lis_directory_listing_has_any_active_tier()` — Standard active, Featured, or an active Vendor Showcase — is false. Called at the end of all three subscription-ended paths: `lis_directory_handle_featured_listing_subscription_ended()`, `lis_directory_handle_standard_listing_subscription_ended()`, and `lis_directory_sync_featured_with_showcase()` (Showcase's own ending, reached via `lis_directory_handle_subscription_ended()` in `includes/woocommerce.php` → `lis_directory_set_vendor_status()` → the `lis_directory_vendor_status_changed` hook). Re-derives the *current* state after that handler's own flag updates, so a listing kept alive by a different still-active tier is correctly left published.
- **Found and fixed while testing this:** `lis_directory_handle_standard_listing_subscription_ended()` still unconditionally cleared `_lis_listing_featured` and expired the linked Showcase vendor — a cascade left over from before Featured/Showcase became flat, self-contained tiers that *grant* Standard rather than requiring it as a bundled line. Under the current model that cascade ran backwards: cancelling an unrelated standalone Standard subscription would wrongly cancel a separate, still-paid Featured or Showcase on the same listing. It now only clears Standard's own flag, and only when nothing else (Featured, active Showcase) is currently granting it.
- **Not done:** no retroactive sweep of already-published listings whose subscription already ended before this shipped — this only applies going forward, from the next subscription-ended event.

Verified in the local WordPress harness (real WooCommerce 11.1, subscription-ended handlers called directly since WooCommerce Subscriptions itself isn't installable there): Standard-only listing drafts when its subscription ends; Featured-only drafts (and Standard, which Featured had granted, is revoked too); a Showcase-only listing (Jaden DuMars's real case: order #8669/subscription #8670) drafts when the vendor is expired; a listing with an independent Standard subscription that ends while its separate Showcase stays active correctly remains published and keeps Standard true; an admin-created listing with no subscription is untouched; calling the check on an already-draft listing is a no-op.

## [0.45.1] — 2026-09-21 — Fix: the Featured $24/$240 migration never ran

Reported from the live claim page: Featured still read $19/mo after updating to 0.45.0.

- **Cause:** the migration was hooked on `woocommerce_init`, which fires at `init` priority 0 — before WooCommerce registers the `product` post type and its taxonomies — so `wc_get_product()` couldn't resolve the variable product yet and the function returned early, every request, without ever setting its flag. Now hooked on `init` at priority 30.
- **Why it wasn't caught:** the 0.45.0 test called `lis_directory_migrate_featured_flat_price()` directly, in a request where WooCommerce had long finished loading, so it never exercised the hook timing. This time it's tested the way it runs: reset the variations to 19/190, start a *fresh* request, and check the prices and flag after WordPress boots on its own.
- Verified on real WooCommerce 11.1: with the old hook the fresh request left 19/190 and no flag (reproduced the bug); with the fix it lands on 24/24 and 240/240 with the flag set, and a later request doesn't overwrite an edited price.

## [0.45.0] — 2026-09-21 — Featured flat $24/$240; claim-page header fix

- **Featured is flat $24/mo, $240/yr and includes Standard** (requested "to match" Showcase's flat pricing). Previously $19/$190 stacked on Standard's $9/$90 ($28).
  - `lis_directory_migrate_featured_flat_price()` (`woocommerce_init`, once, option `lis_directory_featured_flat_24_240`) sets the configured Featured product's Monthly/Annually variations to 24/240 — regular price, price and `_subscription_price`, then re-syncs the variable product. Runs once so a price edited in WooCommerce afterwards is never overwritten; existing subscriptions keep the price they were created at (WooCommerce Subscriptions stores it per subscription). The Featured product generator's defaults are now 24/240 as well.
  - `lis_directory_handle_bundle_checkout()` no longer bundles a Standard line for *any* upgrade tier; both Featured and Showcase are one line.
  - Paying for Featured grants Standard (`_lis_listing_standard_active`, flag `_lis_listing_standard_via_featured`) unless it's already active; the Featured subscription ending takes it back only if Featured granted it; paying for Standard clears the flag. Showcase's existing grant/revoke is unchanged.
  - Cards in the claim flow and the Add Listing wizard: Standard $9 · Featured $24 · Showcase $100 (annual $90 · $240 · $1,000).
  - Not handled: someone already on a paid Standard subscription who then buys Featured pays for both — cancel Standard by hand.
- **Claim-page menu bar:** the private claim page is served from the home URL, so it inherited the home page's Astra *transparent header* (white nav text designed to sit over a hero photo) — invisible on the page's plain background, with content also riding up under it. `lis_directory_maybe_render_claim_token_page()` now returns false from `astra_is_transparent_header` before `get_header()`, which also stops the transparent-logo swap. Confirmed against Astra's source: `is_transparent_header()` is what both the `ast-theme-transparent-header` body class and the logo replacement key off, and it ends in that filter.

Verified on real WooCommerce 11.1: migration sets 24/24 and 240/240 (and doesn't re-run over a later edit); cards $9/$24/$100 and $90/$240/$1,000; Featured checkout is exactly one line, $24 monthly / $240 annual; a real Featured order publishes, grants Featured + Standard, and its ending takes both back; every Showcase behaviour from 0.44.0 re-passed. Header: with the transparent-header filter forced on, its value at `get_header()` on the claim page is false. (Astra itself isn't installed in the harness, so the visual result on your site is unconfirmed.)

## [0.44.0] — 2026-09-21 — Vendor Showcase is a flat $100 / $1,000 again

Requested: "put vendor showcase back at a flat $100/m and $1000/yr." In v0.42.0 the Showcase card and checkout were Standard + Showcase ($109), because Standard was always bundled in.

- **Bundle:** `lis_directory_handle_bundle_checkout()` no longer adds a Standard line when Showcase is in the cart — Showcase is the top tier and already includes it. Featured is unchanged (Standard + Featured = $28).
- **Cards** (claim flow + Add Listing wizard): Showcase shows its own price ($100/mo, $1,000/yr); copy says "Everything in Featured (Standard included)".
- **Standard is granted, not bought:** `lis_directory_sync_featured_with_showcase()` now also sets `_lis_listing_standard_active` (flag `_lis_listing_standard_via_showcase`) while the showcase vendor is Active, and takes it back when it ends — only if Showcase granted it. Paying for Standard clears the flag. `standard_active` is what stops a later Featured upgrade from re-adding a Standard line, so a Showcase holder buying Featured is not charged Standard.
- **Not handled:** someone already on a paid Standard subscription who then buys Showcase pays for both; nothing here touches billing, so cancel the Standard subscription by hand.

Verified on real WooCommerce 11.1 (variable Standard/Featured/Showcase products with Monthly/Annually variations, real cart and a real checkout-created order): cards read $9 / $28 / $100 and $90 / $280 / $1,000; Showcase checkout is exactly one line — $100 monthly, $1,000 annual (cart total exactly $1000); Featured still $28 across two lines; the Showcase order publishes the draft, activates the vendor, and grants Standard and Featured; a later Featured upgrade adds no Standard line; Showcase ending takes both back; a paid Standard survives it.

## [0.43.2] — 2026-09-21 — Back to homepage button on the order-received page

Requested after the first real $1 card test succeeded (Visa debit, order #8664): the thank-you page had no way forward.

- `lis_directory_thankyou_home_button()` on `woocommerce_thankyou` at priority 100 — after WooCommerce's order details and billing address (which sit at 10) — for every order, listing/job/test alike. The listing and job thank-you blocks keep their own more specific buttons above it. Reuses `.lis-listing-thankyou-btn`, left-aligned to match the page.
- Verified on real WooCommerce 11.1 in the local harness: rendered once, links to the home URL, and appears after both the order details and the billing address.

## [0.43.1] — 2026-09-21 — Remove items from the checkout page

Reported: no way to X a line out of the cart while on checkout (the theme's checkout has no remove control; only /cart/ does).

- `lis_directory_checkout_remove_link()` on `woocommerce_cart_item_name`, checkout only (`is_checkout()`, which is also true during the order-review AJAX refresh). Uses WooCommerce's own nonce'd `wc_get_cart_remove_url()`; its handler returns you to the page you clicked from, so you stay on checkout.
- No × on a Standard tier line while a Featured/Showcase line for the same listing is in the cart — Standard is the required foundation for both, and a × there would let a buyer strip it and still get the upgrade. Remove the upgrade line (Standard then gets its own ×), or change plan.
- Note: the stale $60 "Standard - Local Business" line in the reported cart survived because it predates the cleanup — that only runs when a claim/upgrade checkout is started, and the Payment Test deliberately leaves the cart alone. Its × is the way to clear it now.

Verified on real WooCommerce 11.1 in the local harness: × present on the stale line, payment-test line and Featured line; absent on bundled Standard, absent off checkout; clicking × through WooCommerce's real remove handler removed the line and redirected back to `/checkout/`, other lines untouched; Standard gets its × once alone. Same run confirmed the foreign-plan cleanup against a real cart (adding our tier lines removed a "Standard - Local Business" line).

## [0.43.0] — 2026-09-21 — $1 Payment Test

Requested: a one-time $1 test purchase that's deleted afterward, to run a real card through checkout.

- **`includes/payment-test.php`, Vendor Showcase → Payment Test** (manage_options / manage_woocommerce). "Start $1 test" creates a **private**, catalog-hidden, virtual, tax-free, sold-individually simple product at exactly $1.00 (or reuses the existing one), removes any earlier test line from your cart (leaving the rest), adds it, and redirects to checkout. `woocommerce_is_purchasable` additionally refuses anyone without admin caps, so a leaked URL can't be used.
- **Auto-delete:** on `processing`/`completed` for an order containing it, the order gets a note, is remembered as "last test", and a single cron event ~60s later force-deletes the product. Deliberately not inline — deleting a product while WooCommerce is still finishing the order that references it (stock, emails) invites warnings. The paid order keeps its own copy of the line item, so it still reads correctly. "Delete test product now" does the same on demand, for an abandoned test.
- The page shows the last test's order, status, total, payment method and transaction id.
- **Scope:** gateway + WooCommerce order processing only. It intentionally does not run the listing/claim/job handlers (they key off the real tier products), so it cannot publish, transfer or grant anything.

Verified against real WooCommerce 11.1 (installed in the local SQLite WordPress harness, replacing the earlier stubs): product attributes (private/hidden/virtual/$1/no tax), admin-only purchasability, add-to-cart and a cart total of exactly $1.00, a paid order → note + scheduled cleanup + product still present until the cleanup runs → product force-deleted while the order still reads correctly, the admin page in both states, start/delete handlers with nonce and capability checks. The same real-WooCommerce harness also exercised, for the first time, the Job Posting product creation (draft $25, no duplicate on second click), real cart tagging, a real checkout-created order, and the payment handler (publish, ~30-day expiry, no double extension on processing→completed).

## [0.42.0] — 2026-09-20 — Single-select tiers that include the ones below

Requested: "only let one plan be selected at a time so each tier above includes the ones below", and Vendor Showcase should include the Featured benefits.

- **Picker (Add Listing wizard + Claim flow):** radios `lis_listing_plan` = `standard` | `featured` | `showcase` replace the Standard-locked + two-checkbox model. Standard is preselected. Card price = the whole tier total (Standard $9 · Featured $9+$19 = $28 · Showcase $9+$100 = $109), so the card matches checkout. Prices are unchanged in WooCommerce; only how they're presented/bundled changed. Taken Showcase slots stay disabled and named (claim flow); the wizard keeps its client-side "category occupied" warning.
- **Server mapping:** `lis_directory_read_plan_upgrades()` turns the choice into at most one upgrade product (Standard is still bundled in by the checkout builder). A page rendered before this update still posts `lis_listing_upgrades[]` checkboxes: those are honored, and Featured+Showcase collapses to Showcase only so nobody is double-charged.
- **Showcase includes Featured:** `lis_directory_sync_featured_with_showcase()` on `lis_directory_vendor_status_changed` — vendor Active ⇒ listing Featured (flagged `_lis_listing_featured_via_showcase`); vendor leaves Active ⇒ Featured revoked only if that flag is set. Featured that was paid for (handler clears the flag), or ticked by an admin, is never revoked. Because everything already routes through `lis_directory_set_vendor_status()`, payment, manual approval, release and subscription-end all behave the same.
- **Catch-up:** one-time `init` backfill (option `lis_directory_showcase_featured_backfill`) makes already-Active Showcase listings Featured.
- **Not changed:** someone already paying for Featured who later buys Showcase is charged for both — the earlier Featured subscription has to be cancelled by hand in WooCommerce (nothing here touches billing).

Verified in the local WordPress harness (stubbed WooCommerce): picker markup/totals/default/disabled state; plan mapping incl. legacy and both-boxes; Featured granted/revoked with the vendor status and never revoked when hand-set or paid for; a full Showcase payment (draft → published, vendor Active, listing Featured, no Featured product in the order); HTTP claim submissions for each tier and the stale both-boxes post; the wizard form render and real multipart wizard submissions for each choice (checkout URL, `_lis_listing_pending_tier`, pending vendor created only for Showcase); backfill runs once.

## [0.41.0] — 2026-09-20 — Showcase Slots admin page, checkbox Features box, false "slot taken" fix

- **Showcase Slots** (`includes/showcase-slots.php`, Vendor Showcase → Showcase Slots): held slots table with Release (status → Expired via `lis_directory_set_vendor_status()`, so stock sync etc. react as for a subscription ending; does not touch billing), Waiting table (pending entries, Approve/Reject reuse the existing handlers), and a Slot lookup by listing category showing Open/Taken, the matched Showcase category, and the holder.
- **False "taken" fix.** Reported live: the claim picker said an Insurance listing's slot was taken though nobody held Insurance. Two causes found in the code, either of which produces it: (1) `lis_directory_get_active_vendor_for_category()` used WP's default `include_children => true`, so an active vendor under any CHILD category counted as holding the parent; now exact-category. (2) The picker/handler judged a listing by `get_the_terms()[0]`, arbitrary when a listing has several categories (e.g. a broad parent + "Insurance Agencies"); now `lis_directory_get_listing_showcase_term()` uses the most specific one (also used by the bundle-checkout taken check). I could not inspect the live data, so which of these (or a genuinely stale active vendor) applies there is unconfirmed — the new page shows the holder, and the picker message now names the category and holder.
- **Picker copy:** taken → "The <Category> showcase slot is currently held by <Vendor>."; the listing's own active showcase → "Already active on this listing." (disabled either way).
- **Features box** (`includes/listings-features.php`): checkbox list of every feature on the listing edit screen + an add-new field (admin-created features are live, not pending); pending suggestions are flagged. WordPress's default tag box is removed (`meta_box_cb => false`) and the block editor's own panel hidden (REST `visibility.show_ui`) so there's a single writer. Saves only when the box's nonce is present, so front-end saves, quick edit and bulk edit are untouched; only real terms of the taxonomy are attached.

Verified in the local WordPress harness: features box render/save/clear/no-nonce/no-capability, default box removal, REST panel hiding; a parent/child category tree proving the parent is no longer "taken" by a child's vendor, the most-specific-category choice, holder lookup, all Slots page sections, Release with nonce/capability enforcement; and the three Showcase card states in the claim picker.

## [0.40.1] — 2026-09-20 — Claim checkout: Vendor Showcase option, Standard-only means Standard-only

Reported from the live claim page ("Choose a plan" → checkout): Vendor Showcase wasn't offered, and checkout showed a $60 "Standard - Local Business" line on top of the $9 Standard.

- **Picker rewritten to the wizard's model** (`lis_directory_render_claim_plan_form()`): Standard shown locked as *Included* at its own price; **Featured** and **Vendor Showcase** as independent checkboxes with `+price`; live running total; Monthly/Annual toggle. Old single-select radios are gone, but `lis_directory_handle_claim_listing()` still honors a stale `lis_listing_plan` post from a page rendered before the update.
- **Vendor Showcase on a claim:** needs a pending `lis_preferred_vendor` for the payment hook to activate (it only activates one that exists), which the Add Listing wizard makes at submit time and the claim path never did — buying it would have charged $100 and activated nothing. New `lis_directory_ensure_pending_showcase_vendor()` builds it from the listing's saved tagline/logo/card/email and is idempotent (retrying checkout doesn't stack duplicates). Offered only when the listing has a category; shown locked when that category's slot is already taken, and re-checked server-side.
- **The $60 line:** *inferred, not confirmed.* It isn't one of this plugin's three tier products (it carried no `lis_listing_id` tag, and it can't be the Standard product itself — a second Standard line would have tripped the existing one-subscription-per-cart guard), and it isn't in the public product list. Most likely a leftover Directorist plan product in the buyer's persisted WooCommerce cart, but the site's cart/product data was never inspected. `lis_directory_purge_foreign_plan_cart_items()` now removes cart lines whose product (or parent) is Directorist's `listing_pricing_plans` type or is named "… - Local Business", on both checkout entry points (the bundle handler and a Standard-only `?add-to-cart=` via the `woocommerce_add_to_cart` hook), and tells the buyer. Nothing else in the cart is touched (extendable via the `lis_directory_is_foreign_plan_cart_item` filter). **If a $60 line still appears, its product is neither of those — tell me its product type/ID.**
- `?lis_claim=…` error flags the handler always set are now displayed (`lis_directory_claim_notice_html()`).

Verified in the local WordPress harness with stubbed WooCommerce: picker markup and totals data, Standard-only / +Featured / +Showcase / both / legacy-radio submissions and their checkout URLs, vendor entry created once (pending, linked to the listing, branding copied), taken-slot rejection + locked card, nonce enforcement, and the cart purge (Directorist plan + "Local Business" variation removed; an unrelated product and our own tier line kept).

## [0.40.0] — 2026-09-20 — Job Board (separate from the business directory)

New, deliberately standalone system for job postings. Nothing here reuses the
business directory's URLs, templates, taxonomy, stylesheet or checkout meta.

- **Post type / URLs:** `lis_job` at `/jobs/` (archive) and `/jobs/<slug>/`; taxonomy `lis_job_category` at `/job-category/<slug>/`. Starter categories are seeded once (deletable).
- **Files:** `includes/jobs-cpt.php` (CPT, fields, admin meta box + columns, expiry), `jobs-template.php` (routing, filters, board, cards, JobPosting JSON-LD), `jobs-submission.php` (`[lis_job_submit]`, save handler, `[lis_job_dashboard]`), `jobs-pricing.php` (settings page, product, checkout, payment); `templates/archive-job.php`, `templates/single-job.php`; `assets/css/jobs.css` (own `--lisjob-*` tokens, hex only in `:root`).
- **Employer flow:** logged-in user fills the form → job saved as a draft flagged awaiting-payment → WooCommerce checkout for the one-time **Job Posting** product → on `processing`/`completed` the job publishes and its expiry is set (or extended, for a renewal). Each order line is stamped `_lis_job_applied` so `processing` followed by `completed` never double-counts. Until the product is published/purchasable, new jobs go to `pending` and the site admin is emailed. Users who can edit others' posts publish directly.
- **Lifecycle:** daily cron drops expired jobs to draft (`_lis_job_expired`); dashboard offers Renew/Extend; "Mark filled" hides a job from the board and removes its structured data without unpublishing it.
- **Search/board:** keyword, category, type, and workplace filters on `/jobs/`, category archives, and `[lis_job_board]`. Every open job on one page (same choice as the business directory).
- **SEO:** live jobs print `JobPosting` JSON-LD (employment type, location or `TELECOMMUTE`, salary, `validThrough`); filled/expired/preview jobs get `noindex` instead. Country defaults to US (`lis_directory_job_country` filter).
- **Settings:** LIS Jobs → Job Settings: Job Posting product id (with a one-click "Create Job Posting product", made as a draft at $25 to edit and publish), posting length in days (0 = never expires), and one-click creation of the "Post a Job Opening" / "My Job Postings" pages.
- **Security:** nonces on every write, ownership checks (author or `edit_post`), buying the product requires a job the buyer owns, filters validated against fixed option lists, logo upload restricted to real PNG/JPG under 2MB, JSON-LD description run through `wp_kses_post`.
- Category is set only by the front-end handler; in wp-admin WordPress's own Job Categories box is the single writer, and the admin meta box only overwrites a job's expiry when the admin actually changes it (the first publish stamps a default expiry before the meta box saves).

Verification: `php -l` on every plugin file; a throwaway local WordPress (SQLite) exercised the archive/single/category/filter pages over HTTP, the full employer flow (validation errors with form re-fill, creation with logo upload, edit, non-owner denial, mark-filled/reopen/delete with nonce enforcement), expiry and renewal logic, and the payment handler against stubbed WooCommerce objects (publish, expiry set/extended, idempotent replay, wrong-product items ignored). Also ran the v0.39.0 private claim-link flow there for the first time (logged-out/logged-in/invalid/claimed states, token-scoped edit access, saves rejected without or with a wrong token).

## [0.39.0] — 2026-09-17 — Private claim link for a draft listing

New: an admin can build a `lis_listing` as a DRAFT — for a business that
hasn't touched the site yet — and generate a private "claim link" for it
from the existing **Claim** meta box (`includes/listings-claim.php`, "Claim
it by subscription" from earlier releases). The recipient opens the link,
logs in (or creates an account), reviews and **edits** the draft (the real
front-end edit form, `[lis_listing_edit]`, not a read-only preview), then
picks a plan from the same tier/billing picker the existing public "Claim
it" box uses. Paying transfers ownership (`post_author`) to them and
publishes the listing — both already-existing behaviors of
`lis_directory_handle_claim_order()` / `lis_directory_handle_featured_listing_order()`
(`includes/listings-pricing.php`), completely unchanged; the new link only
adds a way to *reach* that same tier picker for a listing with no public
permalink yet.

- New `_lis_listing_claim_token` (40-char random hex) + "Generate/Regenerate
  claim link" action in the Claim meta box. Regenerating immediately
  invalidates the old URL — the only revocation method for now.
- New standalone page at `?lis_claim_token=…` (any URL, via `template_redirect`
  — no rewrite rules), gated: invalid/already-claimed token → generic "no
  longer valid"; not logged in → log-in prompt; logged in → the real edit
  form pre-filled with the draft, then the tier picker below it. Sent with
  `X-Robots-Tag: noindex` since it's a bearer link, not a page meant to be
  found.
- `includes/listings-edit.php`'s ownership gate (render **and** save) now
  also accepts a listing-specific claim token in place of being the
  post's author — scoped to exactly one listing, only while it's still
  claimable, via the shared `lis_directory_claim_token_grants_edit_access()`.
- The existing public "Claim it" box's tier/billing picker was extracted
  into `lis_directory_render_claim_plan_form()` so both entry points share
  one implementation. Incidental fix while extracting it: the billing
  toggle's price-sync script was reading `document.currentScript.closest('form')`,
  but the `<script>` tag is a sibling *after* `</form>`, not a descendant of
  it — `closest()` can't reach a preceding sibling, so the displayed price
  never actually updated when switching Monthly/Annually (the correct
  billing value was still submitted regardless). Now reads
  `previousElementSibling` instead.

## [0.38.0] — 2026-08-22 — Resolve the two colors v0.37.0 flagged (CSS only)

v0.37.0 correctly reported two hue families as "no token fits" rather than force-mapping them. Per `LIS_Listings_v0.38.0_Spec.md`, here are the resolved decisions — one new token plus six component remappings, all onto tokens that already exist:

- **New token — Gold** (`--lisdir-gold: var(--lis-gold-600, #96701E)`, `--lisdir-gold-tint: var(--lis-gold-100, #F5EBD2)`): the one case where hue itself carries meaning and nothing else substitutes. Star ratings only, never text (below the 4.5:1 text-contrast bar on Canvas). `.lis-listing-review-stars` → Gold.
- **Featured badge** (`.lis-listing-badge--featured`) → Clay (text) on Clay-tint (bg). Directorist's own Featured badge already reads as Clay from an earlier phase; a different color here would contradict that.
- **Offer banner** (`.lis-listing-offer-banner` / `-eyebrow` / `-button` / `-button:hover`) → Clay family throughout: Clay-tint background, Clay-200 border, Clay text/button fill, Clay-700 on hover (same "darken to the deepest available shade on hover" pattern already used for Pine buttons in v0.37.0). A promotion is transaction-adjacent, which is what Clay means.
- **"Category occupied" warning** (`.lis-listing-showcase-occupied`) → Ink 900 text on Clay-tint background/Clay-200 border — amber would have collided visually with the now-Clay Featured/Offer treatment; Ink-on-Clay-tint doesn't.
- **Dashboard "Pending" status** (`.lis-listing-dashboard-status--pending`) → Info (text) on a 12%-mix Info tint (background) — same `color-mix()`-derived-tint technique v0.37.0 already used for the Error status colors, since Info likewise has no dedicated light-tint counterpart in the given palette. Pending review is exactly what Info exists for.
- **"Popular" badge** (`.lis-listing-badge--popular`) → Pine 700 on Pine 100. Deliberately distinct from Featured (Clay): one is a paid placement, one is an organic status, and they should not read the same.

New `--lisdir-clay-tint` (`--lis-clay-100`), `--lisdir-clay-border` (`--lis-clay-200`), and `--lisdir-clay-hover` (`--lis-clay-700`) also added — all pre-existing tokens from the original palette that v0.37.0 simply had no use for yet, not new hues. The pre-existing `--lisdir-clay-600` (used by `.lis-listing-price`) was renamed to `--lisdir-clay` to match this spec's naming and avoid two variables holding the same value.

Left untouched, as instructed: `#000626` / `#64748b` / `#c73a3a` (not this repo's — Directorist's, handled elsewhere), `assets/img/lis-logomark-green.svg`, and the vendored `plugin-update-checker` CSS.

Verified via `grep -rE '#[0-9a-fA-F]{3,8}' assets/` (only `:root`-block fallback literals remain, now including `#96701E`/`#F5EBD2`) and `grep -rE 'rgba?\([0-9]' assets/` (only brand-agnostic black box-shadows remain).

## [0.37.0] — 2026-08-17 — Adopt the site-wide design-token system (CSS only)

Followed the pattern from `lis-events` v1.3.1: own variables namespaced `--lisdir-*`
(never bare `--lis-*`, which is the design system's own namespace), each pointing
at a real `--lis-*` token with **the actual brand value as its fallback** — never
the old pre-migration color, which is the exact mistake `lis-events` v1.3.0 made
and had to fix in 1.3.1.

### Full inventory (before this change)

Every distinct hardcoded color found by `grep -noE '#[0-9a-fA-F]{3,8}'` across all
7 of this plugin's stylesheets (`listings.css`, `vendor-card.css`,
`vendor-directory.css`, `vendor-heading.css`, `vendor-ticker-bizcards.css`,
`vendor-ticker-logos.css`, `vendor-ticker.css`) — **~70 distinct hex values, ~380
occurrences total** in `listings.css` alone, plus a handful in `vendor-card.css` /
`vendor-heading.css` / `vendor-ticker-bizcards.css`. `vendor-directory.css`,
`vendor-ticker.css`, and `vendor-ticker-logos.css` had none. This is a much larger
set than the 14-color sample audit (that sample was a *whitelist scan of one
rendered page* — the archive — so it only caught colors actually visible there;
wizard-only, dashboard-only, and single-listing-only rules in the same
`listings.css` file didn't render on that page and so didn't show up, even though
they're the same off-token problem). One more off-token color was found beyond
the hex grep: `rgba(87, 104, 70, 0.15)` in a focus-ring box-shadow — a literal
channel-by-channel decomposition of the old `#576846` green.

| Mapped to | Colors (hex) | Rough instance count |
|---|---|---|
| `--lisdir-pine-700` | `#576846`, `#3a5a2c`, `#2e7d32`, `#2271b1`, `#b5462b`→clay (see below) | ~45 |
| `--lisdir-pine-900` | `#46552f`, `#465538`, `#2f3a20` | ~10 |
| `--lisdir-pine-100` | `#eef1e9`, `#eef1e8`, `#f7faf4`, `#f5f7f1`, `#f0f2ec`, `#dfe6d6`, `#f2f5ee`, `#e6f4ea` | ~16 |
| `--lisdir-pine-200` | `#c9d4bd`, `#b9c4a8` | 2 |
| `--lisdir-clay-600` | `#b5462b` | 1 |
| `--lisdir-surface` | `#fff` / `#ffffff` | ~35 |
| `--lisdir-canvas` | `#fafafa`, `#f5f5f0`, `#f7f7f2`, `#f7f7f5`, `#f2f2f2`, `#f2f2f0`, `#efece0`, `#e8e8e0`, `#fafaf7`, `#fafbf8`, `#f0f0ee`, `#f7f8f4`, `#f6f7f7`, one `#eee` instance | ~20 |
| `--lisdir-line` | `#ddd`, `#eee` (all but one instance), `#e2e2e2`, `#e2e2da`, `#d8d8d0`, `#d5d5d5`, `#ccc`, `#c9ccd1` | ~35 |
| `--lisdir-ink-600` | `#666`, `#888`, `#999`, `#777`, `#555`, `#444`, `#787c82`, `#7a8288`, `#50575e`, `#3c434a` | ~50 |
| `--lisdir-ink-900` | `#333`, `#262420` | ~9 |
| `--lisdir-error` | `#a12a2a`, `#7a1f1f`, `#9a2b2b` | ~8 |
| `--lisdir-error-bg` (derived) | `#fbe9e9`, `#fbe6e6`, `#fbeaea` | 3 |
| `--lisdir-error-border` (derived) | `#e6c3c3` | 1 |
| **flagged, unmapped** (amber family) | `#8a5a00`, `#fdf0d5`, `#f3dba8`, `#6e4700`, `#d99a2b`, `#fdf6e3`, `#f0d58a`, `#6b5410`, `#fff4e0`, `#a1701f` | ~12 |
| **flagged, unmapped** (magenta) | `#a13a7a`, `#fbe9f4` | 2 |

### Architecture

- Each stylesheet gets its own self-contained `:root { --lisdir-*: var(--lis-*, #brand-fallback); }` block — not one shared block in a single "root container selector" — because these files don't all nest under one common wrapper (a vendor ticker can render on a page that never enqueues `listings.css`), and duplicate `:root` declarations of the same value across files are harmless.
- `--lisdir-error-bg` / `--lisdir-error-border` have no dedicated light-tint token in the palette (only one solid `--lis-error`), so they're **derived from the token itself** via `color-mix(in srgb, var(--lisdir-error) 12%/32%, var(--lisdir-canvas))` rather than a second invented literal — still connected to the token, still updates if it changes.
- `font: italic 700 11px/1 Georgia, serif;` / `font: 500 12px/1.4 -apple-system, ... sans-serif;` (4 instances, `vendor-card.css` + `vendor-heading.css`) — a following `font-family: inherit;` declaration was added after each, which correctly overrides just the family sub-property from the shorthand while keeping the shorthand's weight/size/line-height. `listings.css` named no font faces.

### Judgement calls (reported, not silently decided)

- **Open/closed status** (`.lis-listing-open-status`) carries functional meaning — collapsing both to one Pine tone would destroy the distinction the ticket warned about. Mapped **is-open → Pine 700/100** (reusing brand green for "positive/active," since no dedicated success token exists) and **is-closed → Error/error-bg** (the one available danger tone). Same "no success token, reuse Pine" logic extended to the *other* existing green-success instances that share `#2e7d32`/`#e6f4ea`: the Verified badge, the Places "address confirmed" text, the Dashboard "Published" status pill, and the submission "success" banner — all the same semantic (positive/confirmed), all now Pine.
- **`.lis-listing-badge--popular`** (`#a13a7a` / `#fbe9f4`, magenta) — no token in the given palette covers this hue, and Clay is explicitly reserved for transactions, not general accents. Left as `--lisdir-magenta` / `--lisdir-magenta-bg`, **deliberately not wired to a `--lis-*` token**, clearly commented in the CSS as flagged for a design decision — not silently forced into Pine or Clay.
- **Amber/gold family** — the same problem, bigger: `.lis-listing-badge--featured`, the Vendor Showcase offer banner (+ its hover), the review-star color, the "category occupied" warning box, and the Dashboard "Pending" status pill are *all* the same unmapped amber hue family (`#8a5a00` and its relatives). Consolidated into `--lisdir-amber*` variables, same "flagged, not wired to a token" treatment as Popular — reported as one gap rather than five, since forcing five different amber-family UI meanings onto Info/Clay/Pine would each individually misrepresent the palette **and** contradict each other (all currently read as "the same warm accent," so scattering them across tokens would newly *introduce* an inconsistency that doesn't exist today).
- **`#2271b1` (Dashboard "link button")** — this is literally WordPress admin's own link blue, evidently copy-pasted into a front-end account-dashboard control rather than a deliberate design choice. Mapped to Pine 700 as the site's general interactive/link color.
- **`.lis-listing-price` (`#b5462b`)** — not in the sample audit, found during the full inventory. Numerically very close to `--lis-clay-600` (`#A94F2C`, off by single-digit RGB) and semantically a price/cost cue, which reads as transaction-adjacent — mapped to Clay 600 rather than folded into Pine.

### Out of scope / not found

- The ticket's sample table also listed `#000626` (`user-refund-modal__title`), `#64748b` (`a.at-modal-close`), and `#c73a3a` (`span.asterisk`). **None of these classes exist anywhere in this plugin's repository** — confirmed by grepping all PHP/CSS/JS. They're rendered on the audited page by something else entirely (another plugin, a snippet, or the theme) and are out of this ticket's stated scope ("Anything in another plugin, snippet, or the theme").
- `assets/img/lis-logomark-green.svg` has a hardcoded `fill: #576846` and technically matches the verification grep's pattern over `assets/`, but it's an image asset, not CSS — out of the declared "CSS only" scope. Flagged rather than touched; also worth noting an `<img>`-loaded SVG can't consume page-level CSS custom properties at all (would need inlining or a `currentColor` pattern to ever be token-driven).
- `lib/plugin-update-checker/css/puc-debug-bar.css` is vendored third-party library code (not this plugin's own styling) — left untouched.

### Verification

`grep -rnE '#[0-9a-fA-F]{3,8}' assets/` returns only the fallback literals inside
each file's `:root` block, plus the (out-of-scope, non-CSS) SVG logomark file
noted above.

## [0.36.40] — 2026-08-15 — Remove pagination — show every listing on one page

- By request: "more listings per page just put them all on one page, endless scroll vibe." Two separate query paths fed listings pages, so both needed fixing:
  - The main `lis_listing` archive and `lis_listing_category` term archives (`templates/archive-listing.php`) use WordPress's global main query, which was falling back to Settings → Reading's "Blog pages show at most" with standard numbered pagination (`the_posts_pagination()`) — no plugin-side override existed at all. New `lis_directory_show_all_listings_on_one_page()` (includes/listings-search.php, hooked to `pre_get_posts` alongside the existing search-filter hook) sets `posts_per_page => -1` whenever the query targets either archive. `the_posts_pagination()` removed from the template (dead code now — a single page never has a second page to link to).
  - The `[lis_listing_grid]` shortcode (includes/listings-account.php) — which is what actually renders the site's real "All Listings" page (`/services/local-directory/local-business/`, confirmed live) — took its own separate `get_posts()` path with **no pagination UI at all**, just a hard `count` cap defaulting to 12; past the 12th listing was simply unreachable. Default changed from `12` to `-1` (unlimited), with `-1` explicitly exempted from the `max( 1, ... )` clamp so it doesn't get coerced to a 1-listing cap. A caller can still pass an explicit `count` for a genuine small preview widget.

## [0.36.39] — 2026-08-15 — Plan step redesign: checkboxes for Featured/Showcase

- By request: replace the "Choose your plan" single-select (Standard/Featured/Vendor Showcase as three mutually-exclusive radio cards) with a model matching how Standard actually works since v0.36.37 — it's a required foundation, not a competing choice. New heading "Want more eyes on your listing?"; Standard renders as its own locked/checked card tagged "Included" showing its own price; Featured and Vendor Showcase render as independent checkboxes (`name="lis_listing_upgrades[]"`), each showing its own incremental price (e.g. "+$19/mo") rather than a bundled total, since Standard is now visible on its own line. A new `.lis-listing-plan-total` line sums Standard + any checked upgrades live via JS as billing/checkboxes change, so nothing is a surprise at checkout.
- Backend generalized to support buying Featured AND Showcase together in the same checkout (previously the wizard only ever sent one tier). `lis_directory_get_listing_upgrade_url()` (single-tier, still used by the Dashboard's two separate upsell buttons) now delegates to a new plural `lis_directory_get_listing_upgrades_url( $listing_id, array $tiers, $billing )`; `lis_directory_handle_bundle_checkout()` parses `tier` as a comma-separated list and loops, applying the same per-product WC-Subscriptions cart-conflict check (from v0.36.38) to Standard and every requested upgrade. `lis_directory_build_listing_checkout_url()` now takes either the new upgrades array or the legacy single-tier string — the claim-listing flow (includes/listings-claim.php) still posts a single `lis_listing_plan` value and keeps working unchanged.
- `_lis_listing_pending_tier` now stores a comma-joined list (e.g. `standard,featured,showcase`) instead of one tier — the Dashboard's "Plan" column (includes/listings-account.php) joins the mapped labels with " + " for display. The wp-admin "Listing Details" meta box's single `<select>` for manually granting a tier is unchanged (lower-priority admin tool, not customer-facing) — it just won't pre-select anything for a multi-tier listing.

## [0.36.38] — 2026-08-15 — Fix silent cart conflict in Standard bundling

- Found while card-testing v0.36.37's bundle checkout on staging (after syncing production → staging via WordPress.com's built-in staging tools and confirming WooPayments/WC Subscriptions both auto-detect staging and run in test mode): a second test listing's Featured upgrade reached checkout missing its bundled Standard line. Root cause confirmed via a temporary debug log written directly through wp-admin's Plugin File Editor on staging (deployed as an isolated diagnostic, not a release) — checkout was showing WooCommerce Subscriptions' own notice, "You cannot add another '[Product]' to your cart", because a *different* listing's Standard/Featured line was already sitting in the same customer's cart (e.g. from an earlier, unfinished upgrade). WC Subscriptions rejects a second cart line for the same product outright; `WC()->cart->add_to_cart()` just returns `false` with a queued notice, no exception, and `lis_directory_handle_bundle_checkout()` never checked the result — so checkout proceeded anyway, silently short one line item.
- Fixed in `lis_directory_handle_bundle_checkout()` (includes/listings-pricing.php): before adding either product, a new `lis_directory_cart_has_product_for_other_listing( $product_id, $listing_id )` scans the cart for that same product tagged to a *different* `lis_listing_id`. On a conflict, the buyer is redirected to their cart with a clear notice ("Your cart already has '[Product]' for a different listing...") instead of continuing to a checkout that would be missing a line item.

## [0.36.37] — 2026-08-14 — Standard as a required foundation for Featured/Showcase

- By request: "everyone has to have a standard listing to be featured or in the vendor showcase." Implemented as automatic bundling rather than UI gating — less friction, and the codebase already tracked Featured (`_lis_listing_featured`) and Vendor Showcase (the linked vendor's own status) as independent flags with their own cancel-revoke logic, so bundling Standard in was a smaller, safer change than restructuring the wizard into a forced two-phase signup.
- New `lis_directory_get_listing_upgrade_url( $listing_id, $tier, $billing )` in includes/listings-pricing.php — shared by the Dashboard's upsell links and the initial wizard's Plan step. Returns a URL to a new `lis_directory_handle_bundle_checkout()` admin-post handler, which adds Standard to the cart (via `WC()->cart->add_to_cart()`) only when the listing doesn't already have `_lis_listing_standard_active`, then the Featured/Showcase product, then redirects to WooCommerce's normal checkout — the buyer sees both line items before paying, same as adding two products by hand.
- New meta: `_lis_listing_standard_active` (bool) / `_lis_listing_standard_order_id` (int), set on order completion the same way Featured already tracks itself. New `lis_directory_handle_standard_listing_subscription_ended()` cascades a Standard cancellation/expiration to clear `_lis_listing_featured` and expire the linked Vendor Showcase vendor (`lis_directory_set_vendor_status( $vendor_id, 'expired' )`) — Vendor Showcase's own subscription ending already does this independently (includes/woocommerce.php), so either one ending is now enough to take the slot down.
- New `lis_directory_get_showcase_upgrade_url()` and a "Join the Vendor Showcase" link on the Dashboard, alongside the existing "⭐ Feature this listing" one — previously there was no way to add Showcase to an already-published listing after the fact.
- `lis_directory_build_listing_checkout_url()` (the initial wizard) now delegates 'featured'/'showcase' to the same `lis_directory_get_listing_upgrade_url()`, so both entry points share one bundling implementation. Fixed a bug caught during review: the wizard's `$can_checkout` pre-validation calls this with `listing_id = 0` (before the post exists yet) — the new function initially required a truthy listing_id and would've silently broken the paid-checkout path for Featured/Showcase, falling back to the free-pending queue instead. Fixed by only gating on listing_id where a real post is actually needed.
- Plan step pricing (includes/listings-submission.php): Featured/Showcase now display the *real bundled total* (their own price + Standard's), not just their own upgrade price — a brand-new listing always needs Standard bundled in, so showing just the add-on price would have understated the actual checkout total.

## [0.36.36] — 2026-08-14 — Card sponsored badge → info tooltip

- `lis_directory_render_vendor_card_html()` (includes/shortcodes.php): replaced the plain "SPONSORED" text badge (`.lis-pv-card-badge`) with the same info-icon + tooltip pattern already used on `[lis_preferred_vendor_heading]` — a small circled "i", "Sponsored — this business paid to be featured here." on hover/focus, anchored to its own right edge so it doesn't clip.
- New `.lis-pv-card-info` / `.lis-pv-card-tooltip` CSS in assets/css/vendor-card.css, `.lis-pv-card-badge` removed (no other usages).

## [0.36.35] — 2026-08-14 — Wizard/card layout pass + map view restructure

- `.lis-listing-submit-form` max-width raised from an arbitrary 900px to 1400px, matching `.lis-listing-archive`'s real content-column width. Applies to both the Add Listing wizard and the flat Edit form (they share the base class).
- `.lis-listing-wizard-progress` thickened from 6px to 10px.
- "Save & finish later": previously a standalone bar above the wizard with its own hint text. Now a single real button re-parented by JS (`listing-form-wizard.js`) into whichever panel's new `.lis-listing-wizard-panel-section-row` is currently active, mirroring the section label on the same row instead of occupying its own. The redundant "Saves what you've got so far..." hint text was removed from listings-submission.php — it's already shown on the Draft Saved confirmation screen.
- `.lis-listing-thankyou-text` margin-bottom reduced 28px → 20px for a tighter, more consistent rhythm with the icon/title spacing above it.
- `.lis-listing-card-excerpt` was missing an explicit `line-height`, inheriting the theme's loose 1.7em body default — set to 1.5.
- `lis_directory_render_listing_card()` (includes/listings-account.php): Featured/Popular/Verified badges and the category badge moved from their own row in the card body onto the thumbnail as overlays (status badges top-left, category top-right), with a fallback to the old body-row placement when a listing has no photo. New `.lis-listing-card-thumb-wrap` / `.lis-listing-card-thumb-badges` CSS.
- Search results List view: `.lis-listing-grid--list .lis-listing-card` had `align-items: stretch` with the thumb at `height: auto`, so a portrait photo's own intrinsic aspect ratio dictated the row height — a tall photo blew the row out, stranding short text at the top with a wall of empty space below. Fixed with an explicit `height: 150px` on the row and `height: 100%; object-fit: cover;` on the thumb.
- Search results Map view: previously hid the results grid entirely and showed only the map. Restructured (templates/archive-listing.php markup order + assets/js/listing-view-toggle.js `setView()`) so the map renders above the results instead, with results staying visible underneath in the same compact List-view layout — map-on-top, cards-below, similar to LIS Events' full calendar view.
- Price filter (`$` / `$$` / `$$$` / `$$$$` / Any) removed from the `[lis_listing_search]` "More Filters" panel for now, per request — wrapped in an `if ( false )` guard in includes/listings-search.php rather than deleted, and `lis_directory_get_price_tiers()` / the `lis_price` query-filtering logic are untouched, so it's a one-line flip to bring back.
- Removed the "All Directories" `<select>` from `[lis_listing_search]` entirely, by request — the underlying `directory="…"` type-lock still works via a hidden field for pages that pass it, there's just no visible picker for it anywhere now. Removed the now-dead `$current_type` local in `lis_directory_render_search_form_shortcode()`.
- `[lis_listing_grid]` (`lis_directory_render_grid_shortcode()`) brought to real feature parity with the category archive template, by request — it was the reason "All Listings" (a `[lis_listing_grid type="local-business"]` page) looked and behaved differently from a real `lis_listing_category` term archive: no toolbar, no sort, no map. Now calls the same `lis_directory_render_listing_toolbar()`, applies `lis_sort` to its own `get_posts()` query, and renders the same `data-lis-listing-map-view` block — map view works because `lis_directory_render_listing_card()` now emits the same `data-address`/`data-title` attributes the archive template's own card markup already had.
- Not done in this pass, flagged as a larger follow-up: fully unifying "browse all listings" and "single category" into one template/URL structure (the user's stated ideal) would mean either turning listing `type` into a real taxonomy or building custom rewrite-rule-based archives for it — a bigger architectural change than the feature-parity fixes above, which get both surfaces showing/behaving identically without it.

## [0.36.34] — 2026-08-14 — Flat edit form

- `[lis_listing_edit]` no longer loads `listing-form-wizard.js` (the one-question-at-a-time flow `[lis_listing_submit]` uses for onboarding a new listing). By request: editing an existing listing is a find-and-fix-one-field job, not an onboarding flow — it should look like the wp-admin "Listing Details" meta box, not a step-by-step wizard.
- Added a `.lis-listing-edit-flat` class on the edit form; new CSS in assets/css/listings.css keeps every `.lis-listing-panel` visible at once and surfaces each panel's existing `data-panel-question`/`data-panel-hint` attributes as plain visible text via `::before`/`::after` generated content — no PHP markup changes needed, since those attributes were already being written for the (now-unused-here) wizard JS to read.
- `[lis_listing_submit]` is unaffected — still the full guided wizard for new listings. Updated the doc comment at the top of listing-form-wizard.js to reflect that it now only runs against the submit form.

## [0.36.33] — 2026-08-14 — Remove unnecessary account-page takeover code

- 0.36.32's `the_content` capture-and-override hack for page 4364 was solving a problem that didn't exist the way it assumed. Fetching the page's raw content in full (not truncated) showed Directorist's dashboard comes from a literal `wp:shortcode` block — `[directorist_user_dashboard]` — saved directly in the page's own content. No filter injection involved.
- Removed `lis_directory_capture_clean_account_listings_content()` / `lis_directory_takeover_account_listings_content()` from includes/listings-account.php. The actual fix is a one-time content edit — replacing that shortcode with `[lis_listing_dashboard]` directly in the page — done outside plugin code, same as any other content change.

## [0.36.32] — 2026-08-14 — Account Listings takeover, corrected + dashboard parity

- 0.36.29's takeover targeted `woocommerce_account_listings_endpoint`, assuming /account/listings/ was a WooCommerce My Account endpoint. It isn't — it's a real WP page (id 4364, slug "listings", child of "Account" id 4361) whose own saved content is just an "Add Listing" button + the shared account-nav reusable block; Directorist appends its dashboard on top via a `the_content` filter. Diagnosed live via a temporary gettext-style debug dump (0.36.31) showing `is_account_page() === false` and `query_vars => page,pagename`.
- Replaced with a `the_content`-based takeover in includes/listings-account.php: captures the page's own clean content at priority 1 (before Directorist's filter runs), then at `PHP_INT_MAX` discards whatever's accumulated by then (Directorist's dashboard included) and returns the captured clean content with `[lis_listing_dashboard]` appended. Scoped to page ID 4364 only.
- Enhanced `lis_directory_render_dashboard_shortcode()` to match Directorist's reference more closely, per request: filter tabs (All Listings / Published / Pending / Draft / Expired, via `?lis_dash_status=`), plus Expiration Date and Plan table columns. "Expired" is computed (not a real post_status — the daily expiry sweep drops a listing to draft and sets `_lis_listing_expired`), not queried directly. No "Rejected" tab — this system doesn't have that moderation state, so it wasn't fabricated to match Directorist feature-for-feature.
- New CSS: `.lis-listing-dashboard-filters` / `.lis-listing-dashboard-filter` / `.lis-listing-dashboard-status--expired`.

## [0.36.31] — 2026-08-14 — diagnostic build

- Temporary: dumps is_account_page()/query_vars/hook state into an HTML comment on the /account/listings/ page, gated behind ?lis_debug_account=1, to find why the 0.36.29 takeover of that tab isn't taking effect live. No visible behavior change.

## [0.36.30] — 2026-08-14 — Info icon + tooltip polish

- `.lis-pv-heading-info-icon`: added a 1px left padding nudge — the italic serif "i" glyph's slant threw off visual centering inside the circle even with flex centering already in place.
- `.lis-pv-heading-tooltip`: added `letter-spacing: 0.02em` — text was reading as cramped at 12px.

## [0.36.29] — 2026-08-14 — Vendor Showcase offer button + account Listings takeover

- New `_lis_listing_offer_url` / `_lis_listing_offer_label` meta on `lis_listing`, gated on `lis_directory_listing_is_active_showcase()` (new helper in includes/listings-pricing.php). Renders as a button on templates/single-listing.php, right under the header, only while the listing has an active linked Vendor Showcase entry.
- Editable in two places: the wp-admin "Listing Details" meta box (always visible, admin-only), and a new "Vendor Showcase" panel in `[lis_listing_edit]` (only rendered — and only saved — while the listing's Showcase spot is active, so a non-Showcase business never sees an offer field they can't use).
- The account hub's existing "Listings" tab (`/account/listings/`, a WooCommerce My Account endpoint Directorist registers) previously rendered Directorist's own dashboard. `lis_directory_takeover_account_listings_endpoint()` in includes/listings-account.php now clears that one specific action hook (`woocommerce_account_listings_endpoint`) via `remove_all_actions()` — chosen over `remove_action()` since Directorist's exact callback signature isn't discoverable without reading its source on the server — and renders `[lis_listing_dashboard]` there instead. The endpoint registration, its nav link, and every other tab (Profile, Events, Orders, Bookmarks, Settings) are untouched.
- New CSS: `.lis-listing-offer-banner` / `.lis-listing-offer-button` in assets/css/listings.css (amber tone, matching the existing "Featured" badge).

## [0.36.28] — 2026-08-14 — Related Posts relocation, working version

- 0.36.27 tried to relocate Jetpack Related Posts by removing its the_content filter and re-adding it via the [jetpack-related-posts] shortcode — didn't work live. Jetpack renders a single element with a fixed id (`#jp-relatedposts`), left empty at PHP render time and filled in by Jetpack's own client-side JS/AJAX after load. Disabling the filter didn't stop the auto-injection (wrong assumption about which callback was hooked), and the shortcode call added no second copy since Jetpack doesn't support multiple instances.
- Replaced both with `assets/js/listing-related-posts.js`: a small script that moves the actual `#jp-relatedposts` DOM node to a fixed anchor (`#lis-listing-related-anchor`) right after the Claim/Report section, once at DOM-ready. Since it's the same live node (not a copy), Jetpack's own script still finds and fills it normally regardless of where it ends up in the page.
- Confirmed order live: Description → Claim/Report → Related → Reviews.
- Removed the temporary gettext diagnostic from 0.36.26 — the 0.36.25 Jetpack Comments "Leave a Review" relabel is confirmed working (`greeting=Leave+a+Review` in the live iframe URL).

## [0.36.27] — 2026-08-14 — Reorder single-listing sections

- New section order on `templates/single-listing.php`: Description block(s) → Claim this listing → Report this listing → Related → Reviews (was: Description → Related → Reviews → Claim → Report).
- Jetpack Related Posts auto-appends to `the_content`, which is why it previously landed right after Description regardless of anything else on the page. Added `lis_directory_disable_auto_jetpack_related_posts()` in `includes/listings-template.php` (hooked on `wp`, scoped to `is_singular('lis_listing')` only) to turn off that auto-placement, and the template now inserts it manually via the `[jetpack-related-posts]` shortcode in its new spot — Jetpack's own documented way to relocate it. Blog posts elsewhere on the site are unaffected.

## [0.36.26] — 2026-08-14 — diagnostic build

- Temporary: captures gettext calls containing "reply"/"comment" on lis_listing pages into an HTML comment, gated behind `?lis_debug_gettext=1`, to find the exact string/domain Jetpack Comments uses for its greeting after two failed relabel attempts (0.36.24, 0.36.25). No visible behavior change.

## [0.36.25] — 2026-08-14 — Jetpack Comments relabel, take 2

- v0.36.24's fix didn't take live: the domain==='jetpack' check in the gettext filter never matched, most likely because Jetpack builds this greeting via WP core's own `comment_form_title()`, which translates "Leave a Reply" against core's 'default' domain rather than 'jetpack'.
- Removed the domain check; `lis_directory_relabel_jetpack_comment_form()` now matches on the exact original strings + `lis_listing` post type only, regardless of domain.

## [0.36.24] — 2026-08-14 — Jetpack Comments "Leave a Review" fix

- The comment/review form on `lis_listing` single pages was showing WordPress/Jetpack's default "Leave a Reply" title and "Comment" submit button, not "Leave a Review" / "Submit Review" as intended.
- Root cause: this site's Jetpack Comments module replaces the native comment form with its own cross-domain iframe (`jetpack.wordpress.com/jetpack-comment/`) for JS-enabled visitors. The existing `comment_form_defaults` filter (`lis_directory_relabel_comment_form()`, shipped in v0.16.1) only reaches the hidden no-JS fallback markup — never what visitors actually see.
- Added `lis_directory_relabel_jetpack_comment_form()` on the `gettext` filter, scoped to Jetpack's own text domain and `lis_listing` post type only, to relabel the strings Jetpack's iframe is actually built from.

## [0.36.23] — 2026-08-14 — "More Filters" contrast fix

- `.lis-listing-search-more summary` ("More Filters") was bare green text with no background. Flagged during the mobile pass on the "local directory" page, where the search form overlaps a hero photo — plain text has no reliable contrast against an arbitrary image. Now a solid white chip (`background:#fff; padding:8px 14px; border-radius:8px;`), matching the look of the search input/select fields next to it.

## [0.36.22] — 2026-08-14 — Mobile search widget dead-space fix

- Fixed a flex-basis bug in `[lis_listing_search]` on mobile: `.lis-listing-search-input`/`-select`/`-submit` use `flex: 1 1 200px` as a width basis for the desktop row layout. The `max-width: 600px` breakpoint switches `.lis-listing-search-row` to `flex-direction: column`, which reinterprets that same flex-basis as a *height* basis — each field ballooned to a 200px-tall box with a big dead-space gap below its text. Reset to `flex: 1 1 auto; width: 100%` inside that breakpoint.
- This also fixes the form's total height overshooting and visually pushing "More Filters" up into the hero photo above it on mobile — same root cause, not a separate layout bug.

## [0.36.21] — 2026-08-14 — Mobile tooltip clipping fix

- Fixed the "Sponsored" tooltip on `[lis_preferred_vendor_heading]` running off the right edge of the viewport on mobile. It was horizontally centered under the info icon, but the icon sits at the end of the heading row (near the right edge on narrow screens), so the centered tooltip overflowed. Now anchored to the icon's right edge, growing leftward, so it always stays on-screen.

## [0.36.20] — 2026-08-14 — Vendor Showcase info tooltip + browse-all page

- Added a small "i" info icon next to the `[lis_preferred_vendor_heading]` lockup with a "Sponsored" tooltip (hover/focus), disclosing that showcased businesses paid to be featured.
- Added `[lis_preferred_vendor_directory]` — a card grid of every active Vendor Showcase vendor, reusing the existing card markup/CSS.
- The heading's lockup image now links to a new "Vendor Showcase" page running that shortcode. The page is self-provisioned (slug `vendor-showcase`) the first time an admin screen loads post-update, so no manual setup is needed; its ID is stored in the `lis_directory_vendor_directory_page_id` option.
- New files: `assets/css/vendor-directory.css`.

# LIS Directory — Detailed Changelog

All notable changes to the LIS Directory plugin. Format inspired by [Keep a Changelog](https://keepachangelog.com/).
For each version: user-facing changes, files touched, data model deltas, technical decisions, and known limitations.

This file is the authoritative project history.

---

## [0.36.19] â 2026-08-14 â No more hero photo cropping

`.lis-listing-single-thumb` (and the lone-gallery-photo hero variant) used
`object-fit: cover` inside a fixed max-height, so a portrait photo (a headshot)
got zoom-cropped â chin and forehead cut off. Switched to `height:auto` +
`object-fit: contain` inside the height cap, with a neutral background fill for
letterboxing: the full photo always shows, at its native aspect ratio, never
cropped. **Files:** assets/css/listings.css.

---

## [0.36.18] â 2026-08-12 â No ticker start flash

The random start applied on `window.load`, so the row painted at offset 0 then
jumped. Now the track renders `visibility:hidden` inline and the script measures +
random-positions + reveals it at DOM-ready (item sizes are CSS-fixed, so images
arenât needed). A `<noscript>` rule keeps it visible without JS. **Files:**
includes/shortcodes.php, assets/js/vendor-ticker.js.

---

## [0.36.17] â 2026-08-12 â Random ticker start

Each ticker seeds its initial offset to a random point in the loop on load, so it
doesnât always begin at the same place. **Files:** assets/js/vendor-ticker.js.

---

## [0.36.16] â 2026-08-12 â Logo ticker spacing

More breathing room between logos in `[lis_preferred_vendor_ticker style="logos"]`
(item padding 16px â 44px per side). **Files:** assets/css/vendor-ticker-logos.css.

---

## [0.36.15] â 2026-08-12 â Guard the showcase checkbox

The listing meta boxâs Vendor Showcase checkbox deactivated the linked vendor
whenever a save posted no checkbox value â including editors loaded before the
checkbox shipped, which silently set active vendors to pending. Added a hidden
`lis_listing_showcase_present` marker; the toggle only runs when that marker is
in the POST. **Files:** includes/listings-meta.php.

---

## [0.36.14] â 2026-08-12 â Showcase branding follows the listing

The showcase card / logo ticker / business-card ticker read the vendorâs own
`_lis_pv_*` assets, so a business card set on the *listing* never showed. Now
they prefer the vendorâs LINKED `lis_listing` branding
(`_lis_listing_logo_id` / `_lis_listing_business_card_id` / `_lis_listing_tagline`)
and fall back to the vendorâs own â so editing a listingâs logo/card/tagline
updates the showcase immediately. **Files:** includes/shortcodes.php.

---

## [0.36.13] â 2026-08-12 â Vendor links + directory parity

- **Link Vendor Showcases to listings.** New Settings button backfills
  `_lis_pv_listing_id` on every vendor to its matching `lis_listing` (existing
  link â same-slug â title match) and refreshes the link URL to that permalink.
- **Directory parity report.** Compares `at_biz_dir` to `lis_listing`: totals,
  matched, and which Directorist listings have no LIS twin.

**Files:** includes/directorist-migration.php, includes/woocommerce.php.

---

## [0.36.12] â 2026-08-12 â Dedupe tool + manual showcase checkbox

- **De-duplicate listings.** An earlier import left an admin-owned copy of most
  listings; the real migration added the correct real-owner copy (tagged
  `_lis_migrated_from`). New Settings tool groups by title and, only where a
  migrated twin exists, moves the un-migrated stray to Trash â batched, reversible,
  never touching a unique listing, a migrated copy, or one a vendor links to.
  (`includes/directorist-migration.php`, `includes/woocommerce.php`.)
- **Manual Vendor Showcase checkbox** on the listing editor. Ticking it creates/
  activates the linked `lis_preferred_vendor` from the listingâs own category,
  tagline, logo, and business card (held Pending if the category is already taken);
  unticking deactivates it. (`includes/listings-meta.php`.)

---

## [0.36.11] â 2026-08-12 â Ticker links point at the new listings

Showcase ticker items (card / logo / business card) linked to the vendorâs stored
`_lis_pv_link_url`, which for older/migrated vendors is a Directorist URL. Added
`lis_directory_vendor_listing_url()` which resolves the NEW `lis_listing`:
linked `_lis_pv_listing_id` â stored URL if itâs already a lis_listing â a
lis_listing with the same slug (migration preserved slugs) â stored URL as a
last resort. **Files:** includes/shortcodes.php.

---

## [0.36.10] â 2026-08-12 â JS ticker: pause-in-place + wheel/drag scrub

Replaced the pure-CSS marquee (a `@keyframes` translate paused via `:hover`) with
a small JS transform loop (assets/js/vendor-ticker.js):
- **Hover pauses in place.** The CSS version repainted from the keyframe start on
  pause, so hovering jumped the row back to the beginning. JS freezes the exact
  offset.
- **Wheel / two-finger scrub.** `wheel` (deltaX or deltaY) moves the row; auto-
  scroll yields ~1.5s after each scrub. Loops seamlessly both directions off the
  duplicated group.
- Same 40s cadence; honors `prefers-reduced-motion` (CSS falls back to a plain
  horizontal scroll area, JS does not animate).

**Files:** assets/js/vendor-ticker.js (new), assets/css/vendor-ticker.css,
includes/shortcodes.php (enqueue).

---

## [0.36.9] â 2026-08-12 â Full admin editing + card fills

- **Everything editable in the admin meta box.** Added to Listing Details:
  Tagline, Logo, Business Card (media pickers, reusing admin.js), Google Business
  link, Owner (reassign to any user â admins only, guarded against save re-entry),
  Plan/Tier + Billing, Featured, Payment reference (order/subscription ID, with an
  "Open order" link), and Expiry (date + "Never expires").
- **Logo -> listing image.** When a listing has no featured image, its logo is used
  automatically â in the admin box AND the front-end submit/edit flows.
- **Business-card ticker fills the frame.** Dropped the 8px padding and switched
  the image to `object-fit: cover`, so cards fill 350x200 edge-to-edge with no dead
  white margins (exact-ratio cards donât crop at all).

**Files:** includes/listings-meta.php, includes/listings-submission.php,
includes/listings-edit.php, assets/css/vendor-ticker-bizcards.css.

---

## [0.36.8] â 2026-08-11 â Top-category vendor card shortcode

Added `[lis_preferred_vendor_top_category_card]`. Placed on the listings
archive / search results / category archive, it tallies the `lis_listing_category`
of the listings in the current main query, picks the most frequent, maps it to
its Vendor Showcase category (by slug, same as the single-product model), and
renders that categoryâs active vendor via the existing single-card path. So a
results page thatâs mostly Lodging shows the Lodging showcase vendor, etc.
`fallback="slug"` covers the no-results case; renders nothing (not an error) when
thereâs no matching showcase slot. **Files:** includes/shortcodes.php.

---

## [0.36.7] â 2026-08-11 â Cleaner checkout line item

The listing name was showing twice on the Vendor Showcase checkout line â once
appended to the product name ("â Featuring: X") and once as a "Listing: X" row.
Dropped the name-append filters (woocommerce_cart_item_name /
woocommerce_order_item_name) so it shows once, cleanly. **Files:**
includes/listings-pricing.php.

---

## [0.36.6] â 2026-08-11 â Whole-dollar plan prices

Plan-step prices dropped the trailing `.00` on whole-number amounts ($9/mo, not
$9.00/mo) via the `decimals` arg to `wc_price()`; non-round prices still show
decimals. **Files:** includes/listings-submission.php.

---

## [0.36.5] â 2026-08-11 â Branding step, save-as-draft, optional assets

- **Early Branding step.** Tagline + logo + business card moved out of the plan
  step into an optional "Branding" step for ALL listings (stored as
  `_lis_listing_tagline` / `_lis_listing_logo_id` / `_lis_listing_business_card_id`).
  Uploaded once and reused by the Vendor Showcase vendor. The plan step now just
  points back to Branding.
- **Save & finish later.** A draft-save button submits without validation, stores
  whatever is present as a draft the user owns, and lands on a "Draft saved" screen
  with a Continue-editing link. Resume via the dashboard (already lists drafts) or
  the edit form.
- **Branding on the edit form.** Editable with Remove options; kept in sync with a
  linked Vendor Showcase entry so tickers/cards reflect edits.
- **Optional assets + warnings.** Tagline/logo/business card are no longer required;
  the form warns that without them the business wonât appear where those assets are
  needed. The tickers already skip vendors missing the asset.
- **Tagline display.** Shown under the business name on the single-listing page.

**Files:** includes/listings-submission.php, includes/listings-edit.php,
templates/single-listing.php, assets/css/listings.css.

---

## [0.36.4] â 2026-08-11 â Single-product Vendor Showcase

Replaced the per-category Showcase model (one WooCommerce variation per vendor
category + a mirrored `lis_vendor_category` per listing category â hundreds of
variations that bogged wp-admin down) with a single Monthly/Annually
subscription product, the same shape as Standard/Featured.

- **Category comes from the listing.** A Showcase buyer occupies the category
  they already picked for their listing (`lis_listing_category`). That one
  category is mirrored to a `lis_vendor_category` term just-in-time at submit
  time, so the proven one-active-vendor-per-category exclusivity engine keeps
  working with zero pre-created bloat.
- **Exclusivity in PHP, not stock.** The checkout-URL builder returns '' (and
  the plan step warns) when the chosen category already has an active showcase
  vendor; the submit handler re-checks server-side.
- **Occupied warning.** âThis category is currently occupied â recommend a new
  one or ask about this spot, contact us.â
- **Optional assets.** Tagline, logo, and business card are no longer required.

**Files:** includes/woocommerce.php (generator + settings copy),
includes/listings-pricing.php (checkout URL + variation resolver),
includes/listings-submission.php (plan step + submit handler),
assets/css/listings.css.

---

## [0.36.3] — 2026-08-09 — Batched Showcase cleanup

Deleting ~228 vendor-category terms in one request timed out (504). Reworked
`lis_directory_showcase_cleanup()` to trash the product first, then delete empty
terms in bounded batches of 40, reporting how many remain; the settings page
auto-re-submits until clear. Safe, no more timeouts.

**Files:** includes/vendor-category-sync.php, includes/woocommerce.php.

---

## [0.36.2] — 2026-08-09 — Retire category-mirror + cleanup tool

User chose the single-product Showcase model. Removed the live category-mirror
hooks entirely and added `lis_directory_showcase_cleanup()` + a "Showcase category
cleanup" settings button: deletes empty `lis_vendor_category` terms (keeps any
held by an active vendor) and trashes the bloated per-category Showcase product,
clearing the ground for a single Showcase product that uses the listing's own
category. The mirror helper functions remain but are unhooked/dead.

**Files:** includes/vendor-category-sync.php, includes/woocommerce.php (settings
button), lis-directory.php, readme.txt.

---

## [0.36.1] — 2026-08-09 — Hotfix: category reconcile was too heavy

0.36.0's `admin_init` reconcile mirrored all 233 listing categories and re-ran
the whole Showcase product generator (~466 variations). It timed out before
setting its done-flag, so it re-fired on every admin page load and bogged down
wp-admin. Removed the `admin_init` reconcile and the `created_lis_vendor_category`
full-regenerate. Kept only the lightweight live hooks (one listing category
created/renamed/deleted -> mirror that one term). The mass 233-slot approach was
wrong anyway; the Showcase should use the listing's selected category directly
(next step) rather than a variation per category.

**Files:** includes/vendor-category-sync.php, lis-directory.php, readme.txt.

---

## [0.36.0] — 2026-08-09 — Showcase categories mirror the directory categories

New `includes/vendor-category-sync.php`. The Vendor Showcase taxonomy
(`lis_vendor_category`) is now kept mirrored to `lis_listing_category` by slug:
`created/edited_lis_listing_category` create/rename the matching vendor category;
`delete_lis_listing_category` removes it (only if no vendor holds that slot). A
one-time `admin_init` reconcile mirrors existing categories, and
`created_lis_vendor_category` tops up the Showcase product so a new category is
immediately buyable. Helpers `lis_directory_is_listing_category_showcase_taken()`
and `_vendor_category_for_listing_category()` support the next step (Showcase
using the listing's already-selected category with an occupied warning).

**Files:** includes/vendor-category-sync.php (new), lis-directory.php.

---

## [0.35.4] — 2026-08-09 — Fix hidden logo/business-card uploads

The photo dropzone visually hides its file input via `.lis-listing-panel input[type="file"]`,
which also hid the Vendor Showcase logo and business-card file inputs (no visible
"choose file"). Scoped the hide to `#lis_listing_photos` only; other uploads now
render as normal visible file inputs.

**Files:** assets/css/listings.css, lis-directory.php, readme.txt.

---

## [0.35.3] — 2026-08-09 — "No set hours" toggle

Business Hours step now leads with a "No set hours (by appointment / not
applicable)" checkbox on both the add-listing wizard and the edit form (and the
admin Business Hours metabox). Checking it hides the day grid (JS) and, on save,
sets `_lis_listing_no_hours` and clears every hours meta — so a by-appointment
business (insurance agent, consultant) isn't forced to invent hours, and any
hours Google prefilled get wiped. The public display already omitted the hours
box + open/closed badge when no hours are set, so no display change was needed.

**Files:** includes/listings-hours.php (meta + metabox toggle + save), includes/listings-submission.php
(wizard toggle + save), includes/listings-edit.php (edit toggle), assets/css/listings.css,
lis-directory.php, readme.txt.

---

## [0.35.2] — 2026-08-09 — Claim: button, not the whole block, on the listing

Per feedback, the full claim plan-block was too much to sit on every claimable
listing. `lis_directory_render_claim_box()` now returns a compact "Is this your
business? Claim it →" button by default; the button links to `?claim=1`, and
only that focused view renders the plan block (heading + Standard/Featured cards
+ billing toggle + Claim & subscribe / log-in prompt), anchored `#lis-claim`.

**Files:** includes/listings-claim.php, assets/css/listings.css, lis-directory.php,
readme.txt.

---

## [0.35.1] — 2026-08-09 — Hotfix: single-listing fatal

The claim-box include added to templates/single-listing.php in 0.35.0 put the
closing `}` after a `//` line comment, so PHP treated the brace as commented
out — a `syntax error, unexpected token "endwhile"` fatal on every single
listing page. Reformatted onto its own lines. (The linter only scanned
`includes/`, not `templates/`, so it wasn't caught pre-ship; templates are
linted now too.)

**Files:** templates/single-listing.php, lis-directory.php, readme.txt.

---

## [0.35.0] — 2026-08-09 — Claim-by-subscription (#16)

New `includes/listings-claim.php`. A listing flagged `_lis_listing_claimable`
(a "Claim" checkbox metabox on the listing editor) shows a **Claim box** on its
public single-listing page (`lis_directory_render_claim_box()`, injected at the
top of `.lis-listing-main`):

- Not logged in → a log-in prompt (returns to the listing).
- Logged in → a plan picker (Standard / Featured, monthly/annual, reusing the
  `.lis-listing-plan-*` cards + billing-toggle) → posts to `admin-post`
  `lis_directory_claim_listing` → builds the tier checkout URL (reusing
  `lis_directory_build_listing_checkout_url()`), tags it `lis_listing_claim=1`,
  and redirects to checkout.
- On payment, `lis_directory_handle_claim_order()` (order processing/completed)
  transfers **ownership** to the buyer (`post_author`), clears the claimable
  flag, and records `_lis_listing_claimed_by`/`_at`. The existing pricing hook
  publishes + grants the tier in parallel — so claiming is always tied to an
  active subscription, never free.

The claim flag rides cart→order via its own `woocommerce_add_cart_item_data` /
`woocommerce_checkout_create_order_line_item` filters, decoupled from the
pricing plumbing.

**Files:** includes/listings-claim.php (new), lis-directory.php (require +
version), templates/single-listing.php (claim box), assets/css/listings.css,
readme.txt.

**Not payment-tested** — verified the claimable flag, box render, and login
gate; real card claim → ownership transfer must be confirmed live.

---

## [0.34.0] — 2026-08-09 — Directorist migration writer + listing expiration

**Migration (#14).** `includes/directorist-migration.php` gained the real writer:
`lis_directory_migrate_map()` (pure field mapping) + `lis_directory_migrate_one()`
(idempotent create, records `_lis_migrated_from`). Maps, per confirmed data model:
title/content, **post_author (owner preserved)**, status (expired→draft+flag),
`_address/_phone/_email/_website`, `_featured`, **`_expiry_date`→`_lis_listing_expiry`**,
`_directory_type` 1374 → `local-business`, `at_biz_dir-category` names →
`lis_listing_category` (created if missing), and `_listing_prv_img`+`_listing_img`
(JSON) → featured image + `_lis_listing_gallery_ids` (attachments reused, not
re-uploaded). Settings page shows a **mapped dry-run preview** ("what would be
created") + raw source dump, and a guarded **Run migration** button (JS confirm,
nonce, admin-only). Not auto-run. (Business hours `_bdbh` mapping deferred — its
format is complex; noted as follow-up.)

**Expiration (#15).** New `includes/listings-expiry.php`: `_lis_listing_expiry`
meta + a daily cron (`lis_directory_daily_expiry_check`) that sets any published
listing past its expiry to draft and flags `_lis_listing_expired`. `_lis_listing_never_expire`
opts out. Gives migrated expirations (and paid terms) a real effect.

**Files:** includes/directorist-migration.php, includes/listings-expiry.php (new),
includes/woocommerce.php (settings section), lis-directory.php, readme.txt.

---

## [0.33.3] — 2026-08-09 — Directorist migration groundwork (dry-run preview)

First step of moving Directorist listings into `lis_listing`. Added
`includes/directorist-migration.php` + a "Directorist → LIS migration" section on
the Settings page: shows how many `at_biz_dir` listings exist and how many are
already migrated, and a **read-only dry-run preview** that dumps a few real
listings' author, status, taxonomies, and every meta key/value — so the field
mapping (owner, expiration, category, photos, hours, contact, featured) is built
against the actual data model, not assumed. The run handler is a guarded stub;
no listing is written yet. Idempotent design: created listings will record
`_lis_migrated_from` so re-runs skip them.

**Files:** includes/directorist-migration.php (new), lis-directory.php (require +
version), includes/woocommerce.php (settings section), readme.txt.

---

## [0.33.2] — 2026-08-09 — Business-name step: one box, not two

The merged Google flow (0.32.1) still rendered two fields: Google's
`PlaceAutocompleteElement` is a self-contained web component with its own input,
so it sat as a separate "Search for your business" box above the real
business-name field. Rewrote the autocomplete to the new **programmatic** Places
API (`AutocompleteSuggestion.fetchAutocompleteSuggestions` +
`AutocompleteSessionToken`), which lets us hang a **custom suggestions dropdown**
directly off `#lis_listing_business_name` — one box: type, pick a Google match
to auto-fill address/phone/website/hours (with the "✓ Pulled from Google…"
confirmation), or just keep typing to enter it manually. Debounced (220ms, 3+
chars), keyboard nav (↑/↓/Enter/Esc), session-token billing, and a graceful
no-op if the programmatic API isn't available.

**Files:** assets/js/listing-places-autocomplete.js (rewrite), includes/listings-submission.php
(placeholder on the input), assets/css/listings.css (dropdown + confirmation),
lis-directory.php, readme.txt.

---

## [0.33.1] — 2026-08-09 — Featured as a monthly/annual subscription (real annual price)

The Featured tier was a simple one-price product, so the plan step showed the
same amount for monthly and annual. Added a Featured Listing generator (mirrors
the Standard one): a variable **subscription** with Monthly ($19) and Annually
($190) variations, marked `_lis_featured_listing_product`, and generating it
repoints `lis_directory_featured_listing_product_id` at the new product. Draft +
hidden; adjust prices and publish. The old simple "Feature My Listing" product
is left untouched (trashable once the new one is live).

**Files:** includes/listings-pricing.php (generator + handler + hook),
includes/woocommerce.php (settings button), lis-directory.php, readme.txt.

---

## [0.33.0] — 2026-08-09 — Vendor Showcase folded into the one wizard (#13)

Vendor Showcase is now the third selectable plan on the add-listing wizard's
"Choose your plan" step — the whole application lives in the one wizard, no
separate `[lis_preferred_vendor_submit]` page needed.

- **Plan step:** "Vendor Showcase" appears only when its product exists and at
  least one category slot is open. Selecting it reveals inline fields — the open
  **category slot** (taken categories aren't listed), **tagline**, **logo**
  (transparent PNG, required for this tier), and an optional **business card**.
  A small JS toggles these fields + their `required` state with the plan choice.
- **Submit:** creates the `lis_listing` as a draft (as the other tiers do) *and*
  a **pending** `lis_preferred_vendor` entry linked to it (`_lis_pv_listing_id`,
  `_lis_pv_link_url` = the new listing's permalink, tagline/logo/card/category/
  contact-email reusing the existing `lis_directory_handle_logo_upload` /
  `_business_card_upload`), then hands off to the **category-scoped subscription
  variation** at checkout. Logo/category are validated server-side.
- **Payment:** the order-complete hook publishes the listing and **activates**
  the vendor (`set_vendor_status('active')`, guarded by the category-conflict
  check), storing the subscription id in `_lis_pv_wc_order_id` so the existing
  cancelled/expired handler can expire it later. Exclusivity holds because a
  taken category's variation is out of stock → `build_listing_checkout_url()`
  returns '' for it and it isn't offered.
- **Enforcement:** `lis_directory_is_valid_directorist_url()` now also accepts a
  published `lis_listing` (not just Directorist `at_biz_dir`), so admin
  re-approval of a merged-flow vendor isn't blocked.

The standalone `[lis_preferred_vendor_submit]` form and its post-checkout
thank-you link still exist as a fallback for any direct product purchase, but
the wizard is now the path.

**Files:** includes/listings-submission.php (showcase card + fields + JS + vendor
creation on submit), includes/listings-pricing.php (showcase tier recognition,
category-variation resolver, showcase checkout URL, order-complete activation),
includes/enforcement.php (accept lis_listing), assets/css/listings.css,
lis-directory.php, readme.txt.

**Not payment-tested** — verified the plan card, field reveal, and validation
paths; real card checkout + auto-activation must be confirmed live.

---

## [0.32.1] — 2026-08-09 — One merged business-lookup flow (no Google/manual fork)

Removed the intro fork panel ("How do you want to add your listing? Find it on
Google / Enter details manually"). The wizard now opens directly on the
business-name step, and the Google Places search box is always shown there:

- Start typing → pick your business from Google → it fills business name,
  address, phone, website, and hours; an inline **confirmation** ("✓ Pulled from
  Google: address, phone, website, hours. Everything's editable…") makes it
  obvious what was prefilled and that it's all editable.
- Ignore the search and just type → everything stays manual, no path to choose
  up front.

This works because the autocomplete script already inserted its search box
immediately whenever a form had no fork panel (that's how [lis_listing_edit]
always behaved) — removing the fork panel from [lis_listing_submit] makes both
forms behave the same. The address/phone/website/hours steps now always show
(previously skipped on the Google path), so a Google-filled listing is reviewed
step by step and any field can be overridden. The old `data-google-fillable`
attributes are now inert but harmless.

**Files:** includes/listings-submission.php (fork panel removed), assets/js/listing-places-autocomplete.js
(always-insert + confirmation), assets/css/listings.css (confirmation style),
lis-directory.php, readme.txt.

---

## [0.32.0] — 2026-08-09 — Unified paid submission: plan step → checkout → auto-publish

Implements the all-paid model (#4b–#4d) for the Standard and Featured tiers:

- **#4b — plan step.** `[lis_listing_submit]` gains a final "Choose your plan"
  panel: a Monthly/Annually toggle and one card per tier whose product exists
  (Standard, Featured), each showing the live price for the selected billing
  (JS swaps month/year). Plan choice is required. Vendor Showcase is linked from
  here (its exclusive per-category flow stays separate — full merge is later).
- **#4c — submit → checkout.** When the chosen tier's product is published and
  purchasable, the listing is created as a **draft** ("awaiting payment"),
  tagged `_lis_listing_pending_tier`/`_billing`, and the buyer is redirected to
  WooCommerce checkout with that product/variation in the cart (tagged with the
  listing id, reusing the existing Featured add-to-cart→order-item pattern,
  generalised to all tier products).
- **#4d — order complete.** `woocommerce_order_status_processing|completed` now
  **auto-publishes** the draft listing for any tier product and grants Featured
  when that's the tier; `woocommerce_thankyou` shows a post-payment confirmation
  ("…is now live in the directory", View my listing / Browse).

**Safety fallback:** if the tier's product isn't published/purchasable yet
(they're generated as drafts), `lis_directory_build_listing_checkout_url()`
returns '' and submission falls back to the **original free pending** flow — so
the live form keeps working while prices/publishing are still being set up.

Standard placeholder price set to $9/mo · $90/yr.

**Files:** includes/listings-pricing.php (tier resolver, checkout URL, generalised
cart tag + order-publish + thank-you), includes/listings-submission.php (plan step +
submit branch), assets/css/listings.css (plan cards), lis-directory.php, readme.txt.

**Not payment-tested** — no real transaction was run. Verified: plan step renders,
required-plan gating, and the free fallback. Real card checkout + auto-publish
must be confirmed live once the products are published. Vendor Showcase full
in-wizard merge (its logo/tagline/business-card + category slot) is still to do.

---

## [0.31.13] — 2026-08-09 — Standard Listing product (base paid tier) — groundwork for the all-paid unified checkout

Decision (with Lucca): every listing becomes paid, all three tiers hand off to
WooCommerce checkout at the end of the wizard, and a listing auto-publishes when
its order completes. Featured (#6598) and Vendor Showcase (generated) products
already exist; the missing piece was a product for a plain Standard listing.

This version adds that: a "Standard Listing product" generator on the LIS
Directory Settings page — a variable **subscription** with Monthly/Annually
billing variations (placeholder $15/mo · $150/yr the admin edits in WooCommerce),
no category exclusivity. Marked with `_lis_standard_listing_product` meta and
found via `lis_directory_get_standard_listing_product_id()`; idempotent top-up
like the Showcase generator. Created as a hidden draft to price + publish.

This is groundwork only — the wizard plan-selection step, the submit→checkout
handoff, and the order-complete auto-publish come next (tracked as #4b–#4d).

**Files:** includes/listings-pricing.php (generator + setting), includes/woocommerce.php
(settings-page button), lis-directory.php (version), readme.txt.

---

## [0.31.12] — 2026-08-09 — Thank-you screen after submit

A successful `[lis_listing_submit]` used to show a green success banner on top
of the still-rendered wizard (so the whole form sat there under it). It now
renders a dedicated, centered thank-you screen — checkmark, "Thanks — your
listing is in!", a short review-queue message, and Submit-another / Browse-the-
directory buttons — and returns early so the form isn't shown. Same PRG redirect
(`?lis_listing_submitted=1`) as before; only the success view changed. The edit
form's "changes saved" banner is unchanged (a banner is right for an edit).

**Files:** includes/listings-submission.php, assets/css/listings.css,
lis-directory.php (version), readme.txt.

---

## [0.31.11] — 2026-08-09 — Suggest-a-feature with admin veto

The Features step of the add-listing / edit-listing forms now has a "Don't see
it? Suggest one" text field. A suggestion is turned into a real
`lis_listing_feature` term immediately (so it can attach to the listing) but
flagged pending via `_lis_feature_pending` term meta.

Pending suggestions are kept **out of every public surface** until approved:
the submission/edit checkbox lists, the search widget's Features filter, and
the public single-listing feature list all use a new
`lis_directory_get_public_feature_terms()` / `lis_directory_filter_public_features()`
that exclude pending terms. The edit form still shows a listing's own pending
suggestion (so editing doesn't silently drop it).

**Admin veto/approve:** the Features taxonomy screen (Listings → Features) gets
a Status column ("● Pending review — suggested by X — Approve" vs "● Live") and
an "Approve suggestion" row action (nonce-checked `admin-post` handler clears
the pending meta). Deleting the term is the veto. New terms are created case-
insensitively deduped against existing ones; max 3 suggestions per submit, 40
chars each.

**Files:** includes/listings-features.php (new), lis-directory.php (require +
version), includes/listings-submission.php (save + form), includes/listings-edit.php
(form + keep-own-pending), includes/listings-search.php (filter list),
templates/single-listing.php (hide pending), assets/css/listings.css, readme.txt.

---

## [0.31.10] — 2026-08-09 — Search on per-type landing grids + fix archive width

Two parity/layout fixes from live review:

1. **Search box on the per-type landing pages.** `[lis_listing_grid type="..."]`
   (the Local Business / Real Estate / Job Listings landing grids) now renders
   the keyword + category search box above the grid by default, scoped to that
   directory (so no "All Directories" box) — matching what Directorist's "All
   Listings" page has. `search="no"` hides it; `search="yes"` forces it on for
   an all-types grid. No page edits needed — behaviour is baked into the
   shortcode. The form submits to the archive with the filters applied.

2. **Archive width.** Astra's `.ast-container` is a flex row, so the block
   `.lis-listing-archive` shrank to its content width and `margin:0 auto` then
   left ~100px of dead space on each side (in a 1200px content area it rendered
   at ~965px). Added `width:100%; flex:1 1 auto` so it fills the theme content
   width instead of sitting in a narrow centered column.

**Files:** includes/listings-account.php, assets/css/listings.css,
readme.txt, lis-directory.php (version).

---

## [0.31.9] — 2026-08-09 — Local-Directory-scoped search, bigger fields, rectangular business cards

Three small polish items from live review:

1. **Directory-scoped search shortcode.** `[lis_listing_search]` gained a
   `directory="..."` attribute (any key from `lis_directory_get_listing_types()`
   — `local-business`, `real-estate-sale`, `real-estate-rent`, `job-listing`).
   When set, the "All Directories" `<select>` is replaced by a hidden `lis_type`
   field, so the widget is a single-directory search box. `[lis_listing_search
   directory="local-business"]` is the Local-Directory-only variant that was
   requested. No new shortcode name — same one, opt-in attribute.

2. **Slightly larger search fields.** Input/select padding 10→13px vertical,
   font 0.95→1.02em, submit padding bumped to match. Just a touch bigger.

3. **Business-card ticker cards are perfect rectangles.** The bizcard image had
   `border-radius: 6px`; since a business-card image is a full-bleed rectangle,
   rounding clipped the corners and left dead white space. Set to 0.

**Files:** includes/listings-search.php, assets/css/listings.css,
assets/css/vendor-ticker-bizcards.css, readme.txt, lis-directory.php (version).

---

## [0.31.8] — 2026-08-09 — Add-listing photos: live previews + client-side validation (stop the wizard wipe)

Two problems on the "Photos & Video" step of the add-listing / edit-listing
wizard, both reported from live testing:

1. **No thumbnail previews.** The preview container is authored inside a
   `<p>` in the template, but the HTML parser hoists a block-level `<div>`
   out of a `<p>`, so it ended up as a sibling — and the JS looked for it via
   `input.closest('p').querySelector(...)`, which then returned `null`, so
   `renderPreview()` bailed and no thumbnails ever showed. Fixed by scoping
   the lookup to the whole `.lis-listing-panel`, and by moving the preview
   `<div>` out of the `<p>` in both templates so the markup is valid.

2. **An oversized photo wiped the entire wizard.** A photo over 2MB (or a
   non-PNG/JPG) was only caught server-side, which reloads the page — and a
   browser can never repopulate a file input, so the whole multi-step form
   (everything already typed) was lost, dumping the person back at step 1.
   Now photos are validated the instant they're picked or dropped: bad files
   are rejected before they can ever be submitted, with an inline message
   ("Skipped 'x.jpg' — it's 3.4MB, over the 2MB limit…"), the count is capped
   at 6, and `input.files` is rebuilt (via DataTransfer) from just the valid
   ones. The destructive server round-trip no longer happens for this case.

Also revokes each preview's object URL on load to avoid leaking blob URLs.

**Files:** assets/js/listing-photos.js, includes/listings-submission.php,
includes/listings-edit.php, assets/css/listings.css, lis-directory.php (version).

**Known limitation:** other (text-field) server-side validation errors still
reload the wizard to step 1 — addressed separately when the submission flow
is unified around the scope picker.

---

## [0.31.7] — 2026-08-09 — Single listing gallery adapts to image count

Continued page review: a listing with a single photo showed it as a lone
quarter-width thumbnail (the strip was a fixed 4-column grid). The gallery
now uses an auto-fit grid, and a single image fills full-width as a proper
hero (380px tall); two or three photos split the row evenly.

**Files:** assets/css/listings.css, lis-directory.php (version).

---

## [0.31.6] — 2026-08-09 — Single listing: balanced two-column layout

Reviewing the new directory pages against Directorist: a single listing
with no business hours left its right sidebar empty, so the whole page sat
in a narrow left column with a big blank gap on the right. Moved the
contact box (address/phone/website/email) and the map out of the main
column into the sidebar, so the two-column layout is reliably filled and
the description stays a readable width. Sidebar is now sticky, its map is
taller to suit the narrower column, and if a listing genuinely has no
contact/map/hours the layout collapses to a single centered column instead
of leaving dead space (via :has()).

**Files:** templates/single-listing.php, assets/css/listings.css, lis-directory.php.

---

## [0.31.5] — 2026-08-09 — Vendor Showcase generator: initial stock sync

Bug found in live testing: the Vendor Showcase get_variation lookup showed
taken categories (e.g. Lodging, already held by an active vendor) as "1 in
stock" and therefore buyable. The generator created every variation
in-stock, and categories taken *before* the product existed never fired
the stock-sync hook against these new variations. Fix: after building/
repairing variations, call lis_directory_sync_stock_for_category() for every
category, so taken ones go to 0 / out-of-stock. Re-run the generator to
apply to an existing product.

**Files:** includes/woocommerce.php, lis-directory.php (version).

---

## [0.31.4] — 2026-08-09 — Vendor Showcase: $0 test-spot dev tool

Adds a "Create $0 test spot" button on the settings page. A real Vendor
Showcase purchase is a subscription, which requires a saved card at
checkout — awkward to verify end-to-end without real billing. This button
creates a disposable $0, non-subscription variable product whose single
variation is tagged (`_lis_pv_category_term_id`) to the first vendor
category with no active vendor. Buying it is free and needs no payment
method, so the pay -> thank-you submission-link -> category-lock chain can
be exercised for real. Throwaway: delete the product, its order, and any
test vendor afterward.

**Files:** includes/woocommerce.php, lis-directory.php (version).

---

## [0.31.3] — 2026-08-09 — Vendor Showcase generator: reliable category attribute

Follow-up to 0.31.2. The generated variations all carried the correct
`_lis_pv_category_term_id` tag (so stock-sync and the thank-you submission
link worked), but the WooCommerce **Vendor Category** *display* attribute
was empty on most variations, so the product page's category dropdown read
"Any" and couldn't resolve to a specific variation. Cause: term names like
"Arts & Entertainment" come back HTML-encoded, and `set_attributes`' fuzzy
option-matching dropped anything with `&`, em dashes or accents.

Fix (includes/woocommerce.php):
- Decode entities once (`html_entity_decode`) and use the decoded name for
  both the parent attribute options and each variation's value.
- Added a **repair pass** that writes `attribute_vendor-category` /
  `attribute_billing` post meta directly from each variation's own
  category tag + billing marker — guaranteeing it equals the parent
  option. Because it's driven by the marker meta, **re-running the
  generator repairs a product built by 0.31.2** (no need to delete and
  rebuild).

**Files:** includes/woocommerce.php, lis-directory.php (version).

---

## [0.31.2] — 2026-08-09 — Vendor Showcase product generator

Lucca settled the monetization model on **upgrades, not tiers**: a base
listing (the existing front-end submission), a paid **Featured** upgrade
(the existing "Feature My Listing" product), and a **Vendor Showcase**
(preferred-vendor) upgrade. This ships the last piece.

**New: one-click Vendor Showcase generator** (includes/woocommerce.php,
on the LIS Directory settings page). Building the showcase by hand meant a
variable WooCommerce Subscription product with a variation per vendor
category × billing period — ~50 variations, each needing the
`_lis_pv_category_term_id` tag and stock-of-1. A button now does it:

- Creates a single **"Vendor Showcase"** product
  (`WC_Product_Variable_Subscription` when WooCommerce Subscriptions is
  active, else `WC_Product_Variable`), as a **draft**, catalog-hidden,
  virtual, sold-individually.
- Attributes: **Vendor Category** (every `lis_vendor_category` term) ×
  **Billing** (Monthly / Annually).
- One variation per (category, period): **$100/mo** or **$1,000/yr**
  (annual = 2 months free), `manage_stock` on with **stock = 1** so a
  category can only be held by one vendor, tagged with
  `_lis_pv_category_term_id` (drives the existing stock-sync +
  thank-you-page submission link) and a `_lis_pv_billing_period` marker.
- **Idempotent** — keyed on that marker, so re-running only fills gaps
  (e.g. after a new category is added) and never overwrites prices edited
  by hand. Button label flips to "Top up…" once the product exists, and
  the page shows the current product + status.

Nothing is charged or published automatically — the product stays a draft
until an admin publishes it.

**Files:** includes/woocommerce.php, lis-directory.php (version).

**Known limitations:** the generator sets flat $100 / $1,000 across every
category; per-category price overrides are done by hand afterward.
Publishing, and pointing the vendor-recruitment page at the product, are
still manual.

---

## [0.31.1] — 2026-08-08 — Listings archive card polish

Lucca's ask, from a screenshot of the live Listings page: "fix the view
icons and move the category to around the pink area" (top-right of each
card).

**Grid/List/Map view-toggle icons** (assets/css/listings.css): the SVG
icons and the correct `width: 38px` button sizing were both deployed, but
the buttons still rendered full-width and empty on the live site. Root
cause: the Astra theme styles every `<button>` globally (padding,
box-shadow, appearance), which inflated the toggle buttons and hid the
inline SVGs. Fixed by resetting `padding`/`min-width`/`box-shadow`/
`appearance` on `.lis-listing-view-btn`, adding a one-level-deeper
`.lis-listing-view-toggle .lis-listing-view-btn` block so those resets
out-specify the theme, and pinning the SVG to `18×18` with
`stroke: currentColor` (so it's grey when inactive, white on the green
active button).

**Category badge moved to the card's top-right**
(templates/archive-listing.php + assets/css/listings.css): the category
badge used to sit in the meta-row below the title; it now lives in a new
`.lis-listing-card-title-right` group inside the title-row, pushed to the
right edge via `margin-left: auto` (the title-row is already flex +
space-between). The meta-row (Sold/Featured/Popular/Verified/rating) is
now only rendered when it actually has content, so cards whose only badge
was the category — the common case — no longer leave an empty gap under
the title.

**Files:** assets/css/listings.css, templates/archive-listing.php,
lis-directory.php (version).

**Known limitation:** unverified in a live browser at ship time — Claude
in Chrome was disconnected when this shipped, so the theme-specificity
fix is reasoned from the deployed CSS/HTML, not confirmed on-screen. If
the toggle buttons are still inflated after deploy, the reset block needs
another specificity bump (add `.lis-listing-toolbar` in front).

---

## [0.31.0] — 2026-08-06 — Vendor Showcase: business card upload + new ticker style

Lucca's ask: a new Vendor Showcase display where the "panels" are each
vendor's own business card image, uploaded during onboarding.

**New optional upload**, both places a vendor's fields get set:
- Front-end submission form (`[lis_preferred_vendor_submit]`,
  includes/submission.php): new "Business Card (optional)" file field,
  PNG or JPEG, 2MB cap — deliberately optional (unlike the required
  logo) since this is a brand-new field and shouldn't block anyone
  from completing signup. Handled by a new
  `lis_directory_handle_business_card_upload()`, same validation shape
  as the existing logo handler (real-image check via getimagesize(),
  restricted upload_mimes) but PNG-or-JPEG rather than PNG-only - this
  is a photo/scan of an already-designed printed card, not something
  that ever needs the logo's CSS black/white recolor trick.
- Admin meta box ("Vendor Details", includes/meta.php): new "Business
  Card" row reusing the same media-picker field UI as Logo
  (`lis_directory_render_logo_field()`, now takes an optional
  `$description` override so its help text isn't wrong for a
  non-logo field) - so staff can add or update a vendor's business
  card themselves, including backfilling one for a vendor who signed
  up before this field existed.
- New meta key `_lis_pv_business_card_id`, registered alongside the
  existing vendor meta fields.

**New ticker style**: `[lis_preferred_vendor_ticker style="business-cards"]`
shows each vendor's uploaded card image directly - no constructed
name/tagline overlay, since the card graphic already has whatever
design the vendor wants on it. Sized to standard US business card
proportions (3.5in x 2in = 1.75:1, displayed at 350x200px,
`object-fit: contain` so nothing gets cropped). Vendors with no
business card uploaded are skipped, same pattern as vendors with no
logo in the existing `style="logos"` ticker.

Nothing about the existing `style="cards"` (default) or `style="logos"`
tickers changed - this is purely additive, a third option alongside
them.

**Known limitation**: none of the existing real vendor entries have a
business card uploaded yet (the field is brand new) - the new ticker
style will show nothing until at least one vendor has one added, either
through a fresh submission or an admin backfill via the meta box.

---

## [0.30.9] — 2026-08-06 — Ticker vendor cards: match the Single Card's slim proportions

Lucca's feedback on the live "Preferred Vendor Preview" page: the
"Ticker — all active vendors" cards were much taller than the standalone
"Single card" example, and he wanted the ticker to have that same
slimmer look.

Both use the exact same card markup
(`lis_directory_render_vendor_card_html()` - one function, shared by
both the single-card shortcode and the ticker's "cards" mode), so the
height difference was pure CSS: `vendor-ticker.css` constrained each
ticker card to `width: 320px`, while the standalone card
(`vendor-card.css`) only caps at `max-width: 420px`. At 320px, a longer
vendor name or tagline (e.g. "Bonner Mobile Detailing" / "Professional
mobile detailing, wherever you are.") wraps onto 2-3 lines, and since
`.lis-pv-card-inner` is a flex row (logo left, text right), that extra
wrapped height stretches the whole card taller - exactly what showed up
live. Widened `.lis-pv-ticker .lis-pv-card` to `420px`, matching the
Single Card's own width, so ticker cards get the same amount of room
for text and wrap (or don't) exactly the same way.

---

## [0.30.8] — 2026-08-05 — Removed Compare Listings

Removed by request. Was one of the original Directorist-parity pieces
(DIRECTORIST_PARITY_PLAN.md phase 3) - a cookie-backed "+ Compare"
button on every listing card/single page, feeding a `[lis_listing_compare]`
side-by-side comparison table (up to 4 listings, no login required,
same as Directorist's own).

Removed entirely rather than just hidden:
- `[lis_listing_compare]` shortcode and its render function
- The "+ Compare" button from the archive card, single-listing header,
  and the shared `lis_directory_render_listing_card()` helper (used by
  Author Profile and the `[lis_listing_grid]` shortcode)
- `assets/js/listing-compare.js` (client-side cookie list logic) - file
  deleted
- Its enqueue path (`lis_directory_enqueue_compare_assets()`, the
  `wp`-hooked `lis_directory_enqueue_compare_on_listing_views()`) and
  the cookie reader (`lis_directory_get_compare_ids()`)
- All `.lis-listing-compare-*` CSS

`includes/listings-account.php`'s top docblock updated - it now
describes two remaining pieces (Author Profile, Dashboard) instead of
three. No other feature depended on Compare Listings, so this was a
clean removal with no follow-on changes needed elsewhere.

---

## [0.30.7] — 2026-08-05 — Correction: this site's Cart/Checkout are classic, not Blocks

0.30.6 misdiagnosed the cause: it assumed this site's Cart/Checkout use
WooCommerce Blocks (registered Store API extension data + a
`registerCheckoutFilters` front-end script) because the theme's styling
looks modern. Live-tested the actual add-to-cart flow again and
inspected the real DOM: `.woocommerce-cart-form`, `table.shop_table`,
`form.woocommerce-checkout`, `#order_review` are all present on both
`/cart/` and `/checkout/` - these are 100% classic-template markers, no
`wp-block-woocommerce-cart`/`-checkout` wrapper anywhere. The Store API
registration and its matching JS filter never had any effect and are
removed (`assets/js/feature-listing-cart-filter.js` deleted).

Separately, the ORIGINAL classic `woocommerce_get_item_data` hook
(`lis_directory_show_listing_in_cart_item_data()`, from the initial
Pricing Plans build) also wasn't rendering - not because it's broken,
but because inspecting the live cart HTML showed *neither* cart line
(not just "Feature My Listing") has the `<dl class="variation">` item-
data block at all. This theme's cart/checkout templates simply don't
call `wc_get_formatted_cart_item_data()` for any product.

Real fix: `woocommerce_cart_item_name` and `woocommerce_order_item_name`
filters, which wrap the product name text/link itself rather than a
separate optional meta block - confirmed present and rendering on both
cart rows in the live DOM. These now append " — Featuring: <listing
name>" to "Feature My Listing" everywhere the theme actually shows an
item name: cart, checkout review, order-received, admin order view, and
emails. The old `woocommerce_get_item_data` hook is left in place
(harmless, would work automatically if the cart template ever changes
to one that does render item data).

---

## [0.30.6] — 2026-08-03 — Show which listing "Feature My Listing" is for, in the cart

Built and live-tested the Featured Listing payment flow end to end this
session: created the "Feature My Listing" WooCommerce product ($19,
virtual, hidden from shop browsing), assigned it in LIS Directory
Settings, and confirmed add-to-cart works. Found one gap while testing:
the cart line just said "Feature My Listing" with no indication of
*which* listing was being paid for - functionally fine (the order-item
meta linking it to the right listing was always correct, see
`lis_directory_persist_listing_id_to_order_item()`), but confusing for
someone with more than one listing.

Root cause: this site's Cart/Checkout use WooCommerce Blocks, not the
classic templates, so `lis_directory_show_listing_in_cart_item_data()`'s
classic `woocommerce_get_item_data` filter (added in the original
Pricing Plans work) is silently ignored by Blocks - it's still there for
any classic-template context, but does nothing here.

Fixed properly rather than working around it: registered the listing
name as Store API extension data
(`lis_directory_register_feature_listing_store_api_data()`, hooked on
`woocommerce_blocks_loaded`), and added a matching front-end filter
(`assets/js/feature-listing-cart-filter.js`, using
`wc.blocksCheckout.registerCheckoutFilters`'s `cartItemName` filter) that
appends "— Featuring: <listing name>" to the cart line. This is the
supported extensibility path for WooCommerce Blocks; the classic filter
was never going to work here no matter how it was written.

---

## [0.30.5] — 2026-08-03 — Pin progress bar + section label to the top

Follow-up to 0.30.4: the progress bar and each panel's small section
label (e.g. "GET STARTED") were being vertically centered along with
everything else, when they should stay pinned at the top like a normal
page header, with only the question/hint/field/controls block below
them centering in the remaining space.

Restructured `listing-form-wizard.js` so each panel now wraps
everything except the section label in a new `.lis-listing-wizard-panel-body`
div (question, hint, the real field markup, and Back/Continue), applied
to both the regular panels and the review panel. CSS chains `flex: 1`
from `.lis-listing-submit-form` down through `.lis-listing-wizard` →
`.lis-listing-wizard-stage` → the active `.lis-listing-wizard-panel`,
with the progress bar and section label as `flex-shrink: 0` and
`.lis-listing-wizard-panel-body` as `flex: 1; justify-content: center`.

---

## [0.30.4] — 2026-08-03 — Correction: vertical, not horizontal, centering

0.30.3 misread the ask as horizontal centering (moving the whole block
to the middle of the page width, center-aligning its text). What was
actually wanted was vertical centering - the wizard block sitting
centered in the empty space between the breadcrumb and the footer,
staying left-aligned as before. Reverted the `margin: 0 auto` on
`.lis-listing-submit-form` and the `text-align: center` on the
section/question/hint text. Added `.entry-content:has(.lis-listing-submit-form)
{ display:flex; flex-direction:column; justify-content:center;
min-height:60vh; }` - scoped via `:has()` to only the page(s) that
actually contain this form, so ordinary long-form pages/posts are
unaffected.

---

## [0.30.3] — 2026-08-03 — Center the onboarding wizard on the page

The wizard block (`.lis-listing-submit-form`) was left-anchored inside
its much wider page container, so on wide viewports it hugged the left
edge with a large empty gap on the right - especially noticeable now
that the page banner/title is disabled and there's nothing else on the
page to anchor against. Added `margin: 0 auto` to center the whole
900px block. Also center-aligned the small section label, the big
question heading, and the hint text (`.lis-listing-wizard-panel-section`,
`-panel-question`, `-panel-hint`) so each step reads as a centered
Q&A card rather than left-aligned copy sitting inside a centered box.
Controls (Back/Continue) and multi-field panels (Business Hours, Social
Media) are unaffected - only the short label/heading/hint lines that
appear identically on every panel.

---

## [0.30.2] — 2026-08-03 — Fork panel visual cleanup + layout fixes

Follow-up to Lucca's design feedback on the live Add Listing page:

- Removed the page's H1 title and intro paragraph (done directly on the
  WordPress page/Astra "Disable Banner Area" setting, not plugin code -
  the breadcrumb stays, only the banner/title block is hidden).
- Fixed a layout regression from disabling that banner: the wizard's
  progress bar was left sitting flush against the breadcrumb bar with
  no breathing room. Added `padding-top` to `.lis-listing-submit-form`.
- Tightened `.lis-listing-wizard-progress`'s bottom margin (32px to
  14px) so the "GET STARTED" section label reads as part of the
  progress bar instead of a separate floating element.
- Simplified the intro fork cards: each was showing a title plus a
  permanently-visible description paragraph, which read as busy for a
  first screen. Now each card shows only the title with a small "?"
  info bubble; hovering or focusing it reveals the same explanation
  text in a tooltip. Added `event.target.closest()` guard in
  `listing-form-wizard.js` so clicking the "?" doesn't also trigger
  that card's fork choice.
- Site-wide (via Customizer Additional CSS, not this plugin - applies
  to every page, not just listing pages): footer now sticks to the
  bottom of the viewport on short pages instead of leaving a gap below
  it, using the standard flex-column `#page` / `flex:1 0 auto`
  `#content` pattern.

---

## [0.30.1] — 2026-08-03 — Fix: Submit button was invisible on the review screen

Found via live click-through verification of v0.30.0 in Chrome (search
Google → Starbucks Coffee Company → walked every panel to the review
screen). The real "Submit for Review" / "Save Changes" button element
was present in the DOM and correctly moved into the review panel's
controls, but never had its `display: none` (set at wizard init, when
every button was expected to stay hidden until the review step) cleared
back to visible once it landed there — so on both `[lis_listing_submit]`
and `[lis_listing_edit]`, the review screen rendered with no way to
actually submit. This has been true since the wizard was first rewritten
into the one-question-per-panel format earlier this cycle, so no real
submission could have gone through the new flow at all until now.
One-line fix in `listing-form-wizard.js`: reset `submitWrap.style.display`
to `''` at the same point it's appended into `reviewControls`.

---

## [0.30.0] — 2026-08-03 — Real onboarding-flow rebuild + Google-search-vs-manual fork

### Add Listing is now a real onboarding flow, not a form

Lucca's spec: "progress bar, little section name, big bold questions,
clean input below that, one question per panel, a nice elegant
transition, and a final preview at the end." Rebuilt
`listing-form-wizard.js` from scratch — the v0.28.0/0.29.x sidebar-nav
wizard (numbered step list down the side) is gone entirely. Both
`listings-submission.php` and `listings-edit.php` markup went from 7
grouped `.lis-listing-submit-section` blocks to ~13 flat
`.lis-listing-panel` divs (one question each), carrying
`data-panel-section` / `data-panel-question` / `data-panel-hint` so the
actual copy lives in the PHP templates, not hardcoded in JS. Panels
crossfade sequentially (200ms) rather than all animating at once. A
dynamically-built review panel at the end summarizes every field
(handles TinyMCE, checkboxes, per-day hours, photo counts, selects,
grouped social links) with the real Submit button moved into it.

### New: search Google or enter manually, right at the start

Follow-up ask: fork the flow up front so Google-found businesses skip
straight past the fields Google already knows. `[lis_listing_submit]`
now opens on a choice panel — "Find it on Google" vs "Enter details
manually." Choosing Google keeps the existing Places search (see
0.29.1) but now only inserts it after that choice, and the wizard skips
the Address/Phone/Website/Business Hours panels entirely for the rest
of the walkthrough (marked via `data-google-fillable="true"`) since
Google already filled them — landing the user on Category next instead.
Those fields still show up on the review screen so they can double
check what Google filled in before submitting. Picking "Enter manually"
shows every panel in the original order, no search box at all.
`[lis_listing_edit]` is untouched by the fork (no fork panel, all
panels always shown) since an existing listing already has real values.

### Fixed: submission-form inputs were unstyled and the raw file input was showing

Found while updating the CSS for the above: `assets/css/listings.css`
still styled inputs/selects/the hidden file-input via
`.lis-listing-submit-section`, a wrapper class the panel markup stopped
using entirely earlier this cycle when the wizard rewrite began. Every
text/email/url/time input and select on the live Add Listing and Edit
Listing forms has been rendering completely unstyled (default browser
chrome) and the native file picker for photos wasn't hidden — since
nothing else on the standalone Add Listing page happens to render a
`.lis-listing-submit-section`, this had zero visual signal pointing at
it. Retargeted every rule at `.lis-listing-panel`. Also removed the now
fully-dead sidebar-nav CSS (`.lis-listing-wizard-nav*`,
`-body`, `-steps`, `-progress-label`) and the dead
`.lis-listing-submit-section h3` rules (no more `<h3>` — replaced by
the JS-injected `.lis-listing-wizard-panel-question`).

### Known limitation

If someone picks "Find it on Google" but then backs out without
actually selecting a business, Address/Phone/Website/Hours stay empty
but are still skipped from the walkthrough — they'd need to go back to
`.lis-listing-fork-choice[data-fork-choice="manual"]`'s panel... there's
no in-flow way to switch from Google mode back to manual mode once
chosen (only a page reload). Acceptable for now; revisit if this comes
up in practice.

---

## [0.29.1] — 2026-08-02 — Places autocomplete rebuilt; SurveyMonkey-style typography

### Places autocomplete: rebuilt on PlaceAutocompleteElement

v0.29.0's Places autocomplete used `google.maps.places.Autocomplete`, the
classic widget bound directly onto the existing Business Name `<input>`.
Live-tested it on the actual deployed form (Claude in Chrome) and hit a
real console error: "You're calling a legacy API, which is not enabled
for your project" — `google.maps.places.Autocomplete` was retired for
any Google Cloud project created after March 2025, and this one was
created today. Not a config problem, a hard platform cutoff.

Rebuilt on `google.maps.places.PlaceAutocompleteElement`
(`google.maps.importLibrary('places')`) — a self-contained web component
with its own shadow-DOM input, so it can't attach to an existing plain
`<input>` the way the old class did. Inserted as a separate "Search for
your business (optional)" field above Business Name instead; picking a
result still fills Business Name plus Address/Phone/Website/Hours, same
as originally intended. Field/event names are the new camelCase Places
API (New) shape (`displayName`, `formattedAddress`,
`regularOpeningHours.periods` with `{hour, minute}` instead of the old
`"HHMM"` string), not the old snake_case Places API fields.

### Typography: less form-section, more "question"

Lucca pointed at a SurveyMonkey-style reference (bold single question,
small "Question X of Y" label directly above it, generous whitespace,
no visual clutter). Moved `listing-form-wizard.js`'s progress label from
the top of the whole wizard to sit immediately above each step's own
heading, and restyled `.lis-listing-submit-section h3`: bold sans-serif
instead of italic, larger, non-italic. Sidebar step nav kept as-is for
now (real navigation utility, not something asked to remove) — can drop
it later if the reference was meant literally rather than as a tone cue.

### Files touched

- `assets/js/listing-places-autocomplete.js` (rewritten)
- `assets/js/listing-form-wizard.js` (progress label placement)
- `assets/css/listings.css` (search field styling, heading typography, label styling)

---

## [0.29.0] — 2026-08-02 — Progress bar + Google Places autocomplete

### Progress bar

SurveyMonkey-style thin bar above the wizard sidebar, filled
`(step / total) * 100%`, with a "Step X of Y" label — Lucca's request,
straightforward addition to `listing-form-wizard.js`'s existing
`goToStep()`.

### Google Places autocomplete

Lucca had already enabled Places API and Places API (New) in Google
Cloud (alongside a long list of other Maps Platform APIs enabled at the
same time — only Places API, Places API (New), and Maps JavaScript API
are actually used by anything in this plugin; the rest is harmless but
unused). New `assets/js/listing-places-autocomplete.js`, binds
`google.maps.places.Autocomplete` to `#lis_listing_business_name` on
both `[lis_listing_submit]` and `[lis_listing_edit]`. Picking a real
business from the dropdown auto-fills Address, Phone, Website, and
per-day Business Hours from Google's Place Details response
(`opening_hours.periods`, converted from Google's `{day: 0-6, time:
"HHMM"}` shape into this form's per-weekday `HH:MM` open/close time
inputs). Purely additive — typing a name without picking a suggestion
leaves every field exactly as before.

New shared `lis_directory_enqueue_places_autocomplete()` (in
`listings-submission.php`, called from both forms) loads the Maps
JavaScript API with `libraries=places`, no-ops entirely if no Maps API
key is configured yet.

Also gave the two per-day closing-time inputs actual `id` attributes
(`lis_listing_hours_{day}_close`) — they only had `name` before, which
the autocomplete script needs for reliable targeting, and which the
opening-time inputs already had for their own `<label for>`.

### Files touched

- `assets/js/listing-places-autocomplete.js` (new)
- `assets/js/listing-form-wizard.js` (progress bar)
- `assets/css/listings.css` (progress bar, wizard body wrapper restructure)
- `includes/listings-submission.php` (shared enqueue helper, close-input id)
- `includes/listings-edit.php` (enqueue call, close-input id)

### Known limitation

A business open past midnight (close time on the following calendar
day) isn't handled specially — the close time still lands on the open
day's row, which is what this form's one-shift-per-day model can
represent anyway. Rare enough for local listings that it wasn't worth
a more complex data model.

---

## [0.28.1] — 2026-08-02 — Wizard polish: Submit button on the last step only

First real live-tested fix this session: clicked through the actual
deployed v0.28.0 wizard via the newly-connected Claude in Chrome
extension (navigate, screenshot, fill fields, click Continue/Back — the
whole flow, not just a static screenshot) and caught one redundancy —
the real "Submit for Review" button sat outside the stepped sections, so
it showed on every step alongside "Continue," not just the final one.
`listing-form-wizard.js` now hides it (or its wrapping `<p>`) except on
the last step.

### Files touched

- `assets/js/listing-form-wizard.js`

---

## [0.28.0] — 2026-08-02 — Real multi-step wizard for Add/Edit Listing

The bigger rebuild explicitly deferred in v0.27.0 ("not something to risk
without being able to see it live") — became buildable once Lucca
connected the Claude in Chrome extension mid-session, which finally let
this get visually verified against the real draft page instead of
reasoned about blind.

New `assets/js/listing-form-wizard.js`, applied to both
`[lis_listing_submit]` and `[lis_listing_edit]` automatically (any
`.lis-listing-submit-form` with 2+ `.lis-listing-submit-section`
children gets wizard-ified — no per-shortcode wiring). Deliberately
**not** a real multi-page wizard with server-side partial saves — every
field still lives in the same `<form>` and posts in one request exactly
as before. This only changes which section is visible at a time, driven
entirely client-side:

- Sidebar step list, auto-generated from each section's own `<h3>` text
  (can't drift out of sync if a section is ever renamed/reordered/added).
- Numbered steps, checkmark on completed ones, current step highlighted.
- Back/Continue buttons per step; Continue is gated on that step's own
  `:invalid` fields before advancing (native HTML5 validation).
- Sidebar items are freely clickable regardless of step (jump ahead or
  back anytime) — only Continue-driven linear flow is gated.
- Final backstop on the real submit button: reveals every section right
  before checking `form.checkValidity()`, so a required field on a
  step you jumped past can't silently block submission — if invalid,
  jumps to the offending step and calls `reportValidity()` on it.

### Files touched

- `assets/js/listing-form-wizard.js` (new)
- `assets/css/listings.css` (sidebar/step layout, `.lis-listing-submit-form` widened to fit two columns)
- `includes/listings-submission.php` / `includes/listings-edit.php` (enqueue)

---

## [0.27.0] — 2026-08-02 — Rich-text description, airier form styling

Lucca shared a screenshot of Directorist's own real "Add Listing" flow —
a multi-step wizard with a rich-text editor and clean, underline-input
typography — asking for the submission form to take cues from it. A full
multi-step wizard is a much bigger rebuild (real step navigation, partial
validation per step) than a CSS pass, and not something to risk without
being able to see it live myself — deliberately not attempted here. Took
the two changes that mattered most and were safely scoped:

- **Description is now a real rich-text editor** (`wp_editor()` — WordPress's
  own TinyMCE, `teeny` mode for a simpler toolbar, `quicktags` for the
  Visual/Text tab pair, `media_buttons` off since inline images would be
  redundant with the listing's own photo gallery) instead of a plain
  `<textarea>`, on both `[lis_listing_submit]` and `[lis_listing_edit]`.
  Save handlers switched from `sanitize_textarea_field()` to
  `wp_kses_post()` accordingly — this field can now legitimately contain
  HTML.
- **Section styling reworked** to match the airier, minimal look in the
  reference: no more gray boxed cards — a thin divider between sections,
  italic accent-colored headings (the plugin's existing green, not
  Directorist's own gold — staying consistent with the rest of this
  plugin's palette rather than importing a second accent color), and
  underline-only inputs instead of bordered boxes.

### Files touched

- `includes/listings-submission.php`
- `includes/listings-edit.php`
- `assets/css/listings.css`

### Known limitation

Still could not visually verify — no wp-admin login session for the
draft page. Built carefully from the markup and the reference
screenshot, but another screenshot after this deploys would confirm it.

---

## [0.26.0] — 2026-08-02 — Fixed: Add Listing form was rendering unstyled

### Real bug found and fixed

User feedback: the Add Listing page "looks ass." Root cause:
`lis_directory_render_listing_submission_form_shortcode()`
(`includes/listings-submission.php`) never called `wp_enqueue_style()` for
`listings.css` — every `.lis-listing-submit-*` rule that's existed since
this form was first built has simply never applied on a page that only
has this one shortcode on it (which is exactly the standalone "Add
Listing" page's situation). The form has been raw, completely unstyled
browser-default HTML the entire time. Fixed by adding the missing
enqueue call. `[lis_listing_edit]` already had it (that one was fine).

Found the same *class* of bug in the older Vendor Showcase submission
form (`includes/submission.php`, `[lis_preferred_vendor_submit]`) —
except there, no CSS was ever written for its `lis-pv-submit-*` classes
at all, not just a missing enqueue. Bigger job, flagged separately
rather than scope-creeping it into this fix.

### While in there: redesigned the photo upload

The bare native `<input type="file" multiple>` was very likely the
single ugliest part of an otherwise reasonably-styled form. Replaced
with a proper dropzone: the raw input is visually hidden (still real,
still what actually submits), a styled `<label>` triggers it on click,
and new `assets/js/listing-photos.js` adds drag-and-drop onto the
dropzone plus live thumbnail previews of exactly what's selected before
upload. Shared by both `[lis_listing_submit]` and `[lis_listing_edit]`
since they use identical `#lis_listing_photos` markup.

Also: mobile-responsive breakpoint for the whole submit form (hours
table, checkbox grid, full-width submit button under 600px), better
section card styling (white cards with subtle shadow instead of flat
gray), and focus states on inputs.

### Files touched

- `includes/listings-submission.php` (missing enqueue, dropzone markup)
- `includes/listings-edit.php` (dropzone markup, photo-preview enqueue)
- `assets/js/listing-photos.js` (new)
- `assets/css/listings.css`

### Known limitation

Could not visually verify this against the live draft "Add Listing" page
— no wp-admin login session, and Application Passwords don't authenticate
normal page loads (REST-only). Built and reasoned through carefully, but
a screenshot after this deploys would confirm it actually looks right.

---

## [0.25.0] — 2026-08-02 — Grid/List/Map view toggle + Sort By

Matches a toolbar Lucca pointed to on Directorist's real listings page:
view-mode buttons (Grid/List/Map) plus a Sort By dropdown, rendered by
the new `lis_directory_render_listing_toolbar()` just above the results
grid in `templates/archive-listing.php`.

- **Grid/List** is a pure client-side display preference — same query
  results, different layout — handled by `assets/js/listing-view-toggle.js`
  toggling a `.lis-listing-grid--list` class and remembering the choice
  in `localStorage`. Deliberately not a URL param since it doesn't change
  what's queried.
- **Map** view only appears if a Google Maps API key is configured
  (Settings > LIS Directory Settings) — same key used for the
  single-listing map. Lazy-loads the Maps JavaScript API only when
  actually clicked (no point loading it for visitors who never do),
  geocodes every visible card's address client-side, drops a marker per
  result, and fits the map bounds to show them all. Clicking a marker
  goes to that listing.
- **Sort By** (`lis_sort` GET param: Newest/Oldest/A→Z/Z→A) is a real
  `pre_get_posts` change, handled in `lis_directory_apply_search_filters()`
  in `includes/listings-search.php` — added to the same guard/dispatch
  function that already owns the archive query rather than a second
  competing hook. The sort `<select>` auto-submits via `onchange`, but
  it's a real GET form with every other active filter re-emitted as
  hidden fields, so it still works with JavaScript off.
- **Not built**: sorting by rating. Ratings are computed on the fly from
  approved comments, not stored as queryable post meta, so `ORDER BY`
  can't reach it without a denormalized rating field kept in sync on
  every new review — a real follow-up if it turns out to matter, not
  something to fake with a wrong sort.

### Files touched

- `includes/listings-search.php` (sort options, toolbar render function, `pre_get_posts` sort handling)
- `templates/archive-listing.php` (toolbar placement, `data-address`/`data-title` on cards, map view container)
- `assets/js/listing-view-toggle.js` (new)
- `assets/css/listings.css`

---

## [0.24.4] — 2026-08-02 — Features filter: checkbox wall → type-to-filter

User feedback on the search widget's "More Filters" panel: the Features
list was a wall of plain checkboxes, wanted something you type into
instead. New `assets/js/listing-search.js`, progressive enhancement —
the server still renders the full checkbox grid unchanged (that's what
actually submits with the form, and is what a no-JS visitor sees and
uses), but on page load JS hides that grid and replaces it with a
type-to-filter input: type to narrow a dropdown of remaining feature
names, click one to add it as a removable chip, chips stay in sync with
the underlying (now hidden) checkboxes. No new dependency — vanilla JS,
matching this plugin's existing pattern (`assets/js/listing-compare.js`).

### Files touched

- `assets/js/listing-search.js` (new)
- `includes/listings-search.php` (enqueue + `data-feature-field`/`data-feature-checkboxes` hooks)
- `assets/css/listings.css`

---

## [0.24.2] — 2026-08-02 — Maps: switched to the Maps JavaScript API

v0.24.0's map used the Maps Embed API (a plain iframe — no JS SDK, no
billing account needed historically). Once the key was actually live,
Google rejected it: "This API is not activated on your API key" — the
key Lucca provisioned was scoped to Maps JavaScript API + Geocoding API,
not Embed API. Rather than ask him to also enable Embed API, rebuilt the
map to use what was actually provisioned:
`templates/single-listing.php` now loads the Maps JavaScript API
(async, via a `callback=` query param — Google's current recommended
loading pattern) and geocodes the listing's plain address string
client-side with `google.maps.Geocoder`, then drops a `google.maps.Map`
+ marker into a plain `<div>`. Same trigger condition as before (address
+ API key both present), same fallback (plain "open in Google Maps"
link) otherwise.

CSS: `.lis-listing-map iframe` → `.lis-listing-map-canvas` (a plain div
now, not an iframe), same absolute-fill-inside-aspect-ratio-box technique.

### Files touched

- `templates/single-listing.php`
- `assets/css/listings.css`

---

## [0.24.1] — 2026-08-02 — Fix: settings never actually visible via REST

Real bug, caught immediately after v0.24.0 deployed: every
`register_setting( ..., array( 'show_in_rest' => true ) )` call added
this session (`lis_directory_listing_edit_page_id`,
`lis_directory_featured_listing_product_id`,
`lis_directory_google_maps_api_key`) was hooked on `admin_init` — which
never fires on a REST API request (that's not a wp-admin page load), so
none of them ever actually appeared via `/wp-json/wp/v2/settings`,
regardless of plugin version or deployment. Moved all three to `init`,
which fires on every request type (front-end, admin, REST, AJAX) and is
just as safe for the wp-admin Settings form. Confirmed via REST
immediately after this deployed.

### Files touched

- `includes/woocommerce.php`
- `includes/listings-edit.php`
- `includes/listings-pricing.php`

---

## [0.24.0] — 2026-08-02 — Embedded map, plus two new WooCommerce pricing products

### Maps

`templates/single-listing.php`'s doc comment previously flagged this as
"not built — needs a Google Maps API key this project doesn't have." Lucca
provided one. New Settings > LIS Directory Settings field
(`lis_directory_google_maps_api_key`), and when both that key and a
listing's address are present, a Google Maps Embed API iframe (`place`
mode — geocodes the plain address string, no lat/long stored on the
listing) renders right after the contact info block. No key or no
address: falls back to exactly the previous behavior (address just links
out to Google Maps).

### Two new WooCommerce products (created as drafts — review before publishing)

Per Lucca's direction, created via the WooCommerce REST API (same
Application Password used all session — no real purchase was made,
creating a draft catalog product isn't a transaction):

- **Featured Listing** (product 6439, variable): Monthly $18 (variation
  6440) / Annual $150 (variation 6441). Configure Settings > LIS Directory
  Settings > Featured Listing Product to point at 6439 once published —
  `includes/listings-pricing.php` already matches on the parent product
  ID regardless of which variation was purchased, so both prices work
  with no code change.
- **Standard Listing** (product 6442, variable): Monthly $8 (6443) /
  Annual $60 (6444). **Not wired to anything** — submitting a listing via
  `[lis_listing_submit]` is still completely free. Gating submission
  behind payment would be a real behavior change to existing, live
  functionality and wasn't something to decide unilaterally; flagged
  here rather than silently built. Say the word if that's actually
  wanted and it's a straightforward follow-up.

Both products used `type: "variable"` with subscription meta
(`_subscription_price`/`_subscription_period`/etc.) set at the variation
level — WooCommerce's REST API on this site rejects a bare
`type: "subscription"` (its product-type enum here is only `simple,
grouped, external, variable, listing_pricing_plans` — the last one being
Directorist's own pricing-plan product type, not something this plugin's
generic cart/order hooks integrate with), which is also exactly how the
existing, already-working Vendor Showcase product is structured.

### Files touched

- `includes/woocommerce.php` (Maps API key + settings field)
- `templates/single-listing.php` (map embed)
- `assets/css/listings.css` (map container)

---

## [0.23.1] — 2026-08-02 — PHP syntax fix

Fixed a mismatched brace/alt-syntax `if` in `includes/woocommerce.php`'s
Settings page (the Featured Listing Product dropdown block) that CI
caught via `php -l` before it ever reached a release — v0.23.0's zip was
deleted and never installed anywhere.

---

## [0.23.0] — 2026-08-02 — Featured Listing paid upgrade

### What changed

Directorist Pricing Plans parity, scoped down to one real upgrade
(Featured) instead of a general multi-tier plan builder — see
`DIRECTORIST_PARITY_PLAN.md`. New `includes/listings-pricing.php`, follows
the exact same pattern as the existing Vendor Showcase WooCommerce
integration (`includes/woocommerce.php`): a WooCommerce product configured
by hand in wp-admin (Settings > LIS Directory Settings > Featured Listing
Product), one-time or WC Subscriptions — this plugin only reacts to order
completion, it doesn't care which.

Dashboard now shows a "⭐ Feature this listing" link on any of the user's
own published, not-yet-featured listings (hidden if no product is
configured yet). Clicking it adds the configured product to the cart via
a plain add-to-cart URL carrying which listing it's for
(`woocommerce_add_cart_item_data` → `woocommerce_checkout_create_order_line_item`
→ order line item meta, same linking approach as Vendor Showcase's
category-tagged variations, just listing-tagged instead). On
`woocommerce_order_status_completed` **and** `processing` (many payment
gateways for virtual products only ever reach `processing`), the matching
order item's linked listing gets `_lis_listing_featured` set. If WC
Subscriptions is active, `cancelled`/`expired` un-features it, same as
Vendor Showcase's expiry handling.

**No real purchase was executed while building or testing this** —
completing a real transaction isn't something done autonomously,
regardless of framing. The code is ready for one real test purchase, which
is on you to run before trusting it fully.

### Known limitation

A one-time (non-subscription) purchase features a listing indefinitely —
there's no automatic time-boxed expiry for one-time purchases, only for
WC Subscriptions cancellation/expiry. Building real expiry (a cron job
checking purchase date against some configured duration) is a reasonable
follow-up if a one-time "Featured for 30 days" model turns out to be what's
actually wanted, rather than guessing a duration now.

### Files touched

- `includes/listings-pricing.php` (new)
- `includes/listings-account.php` (Dashboard "Feature this listing" link)
- `includes/woocommerce.php` (Settings: Featured Listing Product dropdown)
- `lis-directory.php`

---

## [0.22.1] — 2026-08-02 — Prep for real-listing migration

New `_lis_listing_migrated_from` meta (integer, REST-registered) on
`lis_listing` — stores the original Directorist `at_biz_dir` post ID once
the bulk migration of the 108 real Local Business listings runs. Purely
prep: lets the migration script (run via REST, not shipped as UI) check
"have I already migrated this one?" before creating a duplicate, so a
retried/resumed run given the site's occasional REST flakiness is safe.
No user-facing change in this version by itself.

Also confirmed via Directorist's own REST namespace
(`/wp-json/directorist/v2/listings/{id}`) that real listing data —
address/phone/email/website/categories/hours/price/gallery (as *existing*
attachment IDs already in the media library, not new uploads) — is
cleanly readable there, which is what the migration script will read
from rather than reverse-engineering Directorist's raw postmeta storage.

---

## [0.22.0] — 2026-08-02 — Reviews fix, Mark as Sold, front-end edit form

### Reviews: fixed a real dead-end bug

Reviews were never actually not-built — `includes/listings-reviews.php` has
had a full working submission mechanism since early on (WordPress's own
comment system, extended with a required 1–5 star rating, forced to
`pending` for moderation regardless of the site's general Discussion
setting). What was broken: **Talus Rock Retreat** (the one real listing,
post 6386) had `comment_status: closed`, because it was created before
this CPT supported comments at all — so `comments_open()` was false and
`$review_count` was 0, meaning `templates/single-listing.php`'s
`if ( comments_open() || $review_count )` guard never rendered anything
under "Reviews," not even a login prompt. Fixed live via a one-time REST
PATCH (`comment_status` → `open`). The 6 demo listings were already fine
(created after comment support existed). Hardened
`includes/listings-submission.php`'s `wp_insert_post()` call to explicitly
set `'comment_status' => 'open'` going forward, instead of relying on the
site-wide Discussion default.

### Mark as Sold / Rented

New `_lis_listing_sold` meta (Real Estate Sale/Rent only). Admin checkbox
in the meta box, a "Sold"/"Rented" badge on the card and single page
(label depends on sale vs. rent), and a Dashboard toggle button so the
listing owner can flip it themselves without wp-admin access — ownership
enforced by `post_author` match, not just being logged in.

### Front-end listing edit form

New `[lis_listing_edit]` shortcode + `includes/listings-edit.php`,
deliberately a separate file/functions from `[lis_listing_submit]` rather
than one shared form — real differences (photos optional vs. required,
`wp_update_post` vs. `wp_insert_post`, ownership check instead of "anyone
logged in") made a merged version harder to follow than two smaller ones.

Editing does **not** reset a published listing back to `pending` — an
owner fixing a typo shouldn't have to wait for re-approval every time.
Existing gallery photos show with a "Remove" checkbox each; new photos are
optional (unlike submission, where at least one is required). Type-specific
fields (bedrooms/bathrooms/sqft, salary/employment type, directory type)
are **not editable here** — the original submission form never collected
them either (admin-only, set via the wp-admin meta box) — the form says so
inline rather than silently omitting them.

New "Listing Edit Page" setting (Settings > LIS Directory Settings,
`lis_directory_listing_edit_page_id`, `show_in_rest` so it can be set via
the REST settings endpoint too) — the Dashboard's Edit link uses it when
configured, falling back to the wp-admin edit link otherwise. New draft
page "Edit Listing" (post 6438) added under "LIS Directory (Preview)"
with the `[lis_listing_edit]` shortcode, matching the existing 8-page tree.

### Files touched

- `includes/listings-reviews.php` (unchanged — confirmed correct, not
  the source of the bug)
- `templates/single-listing.php` (Sold/Rented badge)
- `templates/archive-listing.php` (Sold/Rented badge)
- `includes/listings-meta.php` (`_lis_listing_sold` meta + admin checkbox)
- `includes/listings-account.php` (Dashboard toggle + smarter Edit link)
- `includes/listings-submission.php` (explicit `comment_status`)
- `includes/listings-edit.php` (new)
- `assets/css/listings.css`

### Known limitation

The edit form can't touch directory type or its type-specific fields
(bedrooms/bathrooms/sqft, salary, employment type) — same gap as the
original submission form, just not newly introduced here. A reasonable
follow-up if it turns out to matter in practice.

---

## [0.21.0] — 2026-08-02 — Search widget on the real archive page

### What changed

Fixed a real, user-reported gap: the `[lis_listing_search]` filter widget
(keyword, directory type, category, price, open now, features) was only
ever placed on the separate draft "LIS Directory (Preview)" page — it was
never embedded into `templates/archive-listing.php`, so the actual live
`/listings/` archive (and any `lis_listing_category` term archive) had no
visible search/filter UI at all, unlike Directorist's real site where the
search bar sits directly atop the results.

`templates/archive-listing.php` now calls
`lis_directory_render_search_form_shortcode()` directly at the top of
`.lis-listing-archive`, right after the page title, before the listing
grid. Existing `pre_get_posts` filtering logic in `listings-search.php`
needed no changes — it was already scoped to the archive/category query,
just never had a form on that page pointing at it.

Added one CSS override
(`.lis-listing-archive .lis-listing-search-form`) — the form's own
`max-width`/padding were sized for standalone shortcode placement inside
a narrower page-content column; nested inside `.lis-listing-archive`
(which already provides matching width/padding), those would have
doubled up. Reset to `padding: 0` and `max-width: none` in that context.

### Files touched

- `templates/archive-listing.php`
- `assets/css/listings.css`

### Known limitation

The form's `action` always points at the plain `/listings/` archive
(via `get_post_type_archive_link()`), not the current category term
archive — so filtering from inside a category page redirects to the
unscoped archive rather than staying scoped to that category. Existing
behavior, unchanged by this fix; not in scope of the reported bug.

---

## [0.20.1] — 2026-08-01 — QA pass

Read back through every file touched this session (v0.16.4 → v0.20.0) with
fresh eyes: cross-checked shortcode tag names against what's actually
registered and what the 9 new draft pages use (all match), cross-checked
every `<input name="...">` in the search widget against the `$_GET[...]`
keys the `pre_get_posts` handler reads (all match), cross-checked every
`lis-listing-*` type-slug string literal across templates/includes for
typos (none found), and diffed every CSS class referenced in the new PHP
against what's actually defined in `listings.css`.

Found one real gap: `.lis-listing-search-field` (the wrapper around each
filter group in the "More Filters" panel — Open Now, Price, Features,
Reset) had no width rule, so it could shrink awkwardly inside the flex
row. Added `min-width: 160px`. Everything else the diff flagged
(`lis-listing-author-missing`, `lis-listing-dashboard-login-required`) is
intentionally unstyled — matches the existing, already-established
convention for login-required messages elsewhere in this plugin
(`lis-listing-submit-login-required` has never had dedicated CSS either).

---

## [0.20.0] — 2026-08-01 — Directorist parity, phase 5: listing FAQs

### What changed

`lis_listing` listings can now have FAQs — the one gap explicitly flagged
as "not built" in `templates/single-listing.php`'s own doc comment since
the framework's early passes ("needs a dynamic add/remove-row admin UI,
not yet built").

* New `_lis_listing_faqs` post meta (`includes/listings-meta.php`) — a
  JSON-encoded array of `{question, answer}` pairs in one meta field.
  There's no fixed number of FAQs (that's the whole point of a dynamic
  add/remove UI) and WordPress has no built-in repeatable-field-group
  primitive, so JSON-in-one-field is the pragmatic choice over one meta
  row per question.
* Admin meta box: a plain `<template>` + vanilla-JS clone/remove pattern
  (matching the existing type-field-toggle script already in this file,
  not a new dependency) — "+ Add FAQ" clones a blank row, each row has its
  own Remove button. Submits as parallel `lis_listing_faq_question[]` /
  `lis_listing_faq_answer[]` arrays rather than assembling JSON
  client-side; the save handler zips them together, drops any row missing
  either half, and JSON-encodes the result server-side.
* `lis_directory_get_listing_faqs( $post_id )` — always returns a clean,
  re-indexed array, never trusts the stored JSON blindly (defensive
  against anything else that might one day write to that meta key
  outside this admin UI).
* `templates/single-listing.php` — new FAQs section, plain `<details>`/
  `<summary>` accordion (no JS needed for the front-end, browsers handle
  `<details>` natively), positioned between Social and Reviews.
* `assets/css/listings.css` — matching accordion styles. No new admin CSS
  for the meta box rows — consistent with the rest of this plugin's admin
  UI, which has never had custom styling beyond default wp-admin form
  table markup.

---

## [0.19.0] — 2026-08-01 — Directorist parity, phase 4: demo listings + draft page tree

### Found mid-phase: the live site was still on v0.16.4

Six new demo listings' type-specific meta (`_lis_listing_type`, bedrooms,
bathrooms, sqft, salary, employment_type) came back missing from a REST GET
immediately after being set via REST POST. Root cause: every zip since
v0.16.4 (v0.17.0, v0.18.0) had only been pushed to GitHub / handed to Lucca
as a download — nothing had actually been installed on the live site yet.
WordPress's REST API only persists submitted meta for keys that are
actually registered via `register_post_meta()`; the still-running old code
doesn't register any of the new Phase 1 fields, so they were silently
dropped, no error. The category assignments and the pages themselves saved
fine — those only depend on taxonomies/post types that already existed in
v0.16.4. Sent v0.18.0 to Lucca to install; **once confirmed live, the
type/bedrooms/bathrooms/sqft/salary/employment_type meta for listing IDs
6415–6420 needs to be re-submitted**, since it never actually saved the
first time.

### What changed

* New `[lis_listing_grid type="real-estate-sale" count="12"]` shortcode
  (`includes/listings-account.php`) — a standalone grid pre-filtered to one
  directory type, for embedding on an ordinary page. Needed because the
  real filtered-browsing experience is the `lis_listing` post-type/taxonomy
  archive (a real WP query against `templates/archive-listing.php`), which
  a plain page can't embed directly.
* 6 demo listings created (2 each: Real Estate Sale, Real Estate Rent, Job
  Listing). Confirmed via REST first that Real Estate/Job Listing have
  **zero real Directorist data on this site** — all 108 real published
  listings are Local Business Directory only — so these are honestly
  `[Demo]`-prefixed fictional entries, not real business data repurposed.
  Local Business needed no demo addition; the existing real "Talus Rock
  Retreat" listing already covers that type.
* New draft page tree: **"LIS Directory (Preview)"** (draft, top-level,
  unlinked from live nav, contains the search widget) with 8 draft
  children — Local Business, Real Estate — For Sale, Real Estate — For
  Rent, Job Listings, Add Listing, Compare Listings, Vendor Profile, My
  Dashboard. Mirrors the live Directorist page tree's actual structure
  minus what was already ruled out of scope (WooCommerce checkout pages)
  or made redundant by how this framework works (Search Result — the
  search widget already routes to the real archive; Single Category — the
  taxonomy archive handles this natively, no page needed).

---

## [0.18.0] — 2026-08-01 — Directorist parity, phases 2+3

### What changed

**Phase 2a — full category tree.** `lis_listing_category` was ~1 term deep;
imported Directorist's real `at_biz_dir-category` tree 1:1 via the REST API
(both taxonomies are `show_in_rest`, so no direct DB access was needed) —
233 terms total, confirmed exactly 2 levels deep (29 top-level, 204
children) before importing, two-pass (parents first, building an old-ID →
new-ID map, then children against that map). Idempotent by name, so it was
safe to re-run after the browser tab's 30-second tool-call timeout cut the
first attempt off partway through — it just skipped what already existed
and picked up where it left off. Verified after: 233 terms, 0 orphaned
children, spot-checked hierarchy (e.g. "Acupuncturists" correctly parented
under "Health & Wellness").

**Phase 2b — search/filter widget.** New `includes/listings-search.php`:
`[lis_listing_search]` shortcode — keyword, directory type, category, price
tier ($/$$/$$$/$$$$, matching how this site's listing prices are actually
stored — free text, not a strict number, so no numeric range slider),
open-now, and features. Deliberately GET-based with no AJAX and no separate
results page: the form submits to the existing `lis_listing` archive (or a
category archive) and a `pre_get_posts` hook (plus a `the_posts` filter
specifically for open-now, since that's derived at request time from hours
meta, not a single stored value a `meta_query` can match) applies the
filters to that same query. Only touches the query when one of this
plugin's own filter params is present, so a plain `/listings/` visit is
unaffected.

**Phase 3 — Compare, Author Profile, Dashboard.** New
`includes/listings-account.php`:
* `[lis_listing_compare]` — up to 4 listings side by side (photo, category,
  price, rating, address, features). Cookie-backed (`assets/js/listing-compare.js`),
  not a DB record, so it works for anonymous visitors the same way
  Directorist's own Compare does. "+ Compare" buttons added to archive
  cards, the single listing page, and author-profile cards.
* `[lis_listing_author_profile]` — public page for one vendor
  (`?author_id=`): avatar, display name, bio, grid of their published
  listings.
* `[lis_listing_dashboard]` — logged-in user's own listings (any status)
  with a status pill and View/Edit actions. **Scope note:** no front-end
  edit form. The existing `[lis_listing_submit]` form requires a fresh
  photo upload every submit, which is right for a first submission and
  wrong for an edit — a real pre-filled edit variant is separate work, not
  something to rush. Edit links only appear when the user's role actually
  has `edit_post` capability (Author/Contributor+, not the default
  Subscriber most front-end registrants get) — honest about current
  capability rather than a dead link.

### Deliberately unchanged

`templates/archive-listing.php` keeps its own inline card markup rather
than being refactored to call the new `lis_directory_render_listing_card()`
helper (used by Author Profile) — a mid-flight refactor of the one template
every listing view already depends on wasn't worth the risk this pass; the
duplication is small and contained.

---

## [0.17.0] — 2026-08-01 — Directorist parity, phase 1: directory types

### Why

Directive from Lucca: "everything framework wise that's live on the site rn"
should get a `lis_listing` counterpart, on a separate draft page tree,
touching nothing live. Full plan and scope reasoning (what's in, what's
deliberately out) lives in `DIRECTORIST_PARITY_PLAN.md` at the project root
— not duplicated here since it'll grow across several versions.

Verified via REST API what's actually live before assuming: Directorist
powers **four** directory types on this site, not just the one "Local
Directory" this plugin had been shadowing — Local Business (108 listings),
Real Estate Sale, Real Estate Rent, and Job Listing, all sharing one 233-term
category taxonomy (`at_biz_dir-category` — confirmed real-estate terms like
"Apartment" and business terms like "Accounting & Tax Services" coexist in
the same flat-ish tree, not separate per-type taxonomies).

### What changed

* **`includes/listings-meta.php`** — new `_lis_listing_type` post meta
  (`local-business` / `real-estate-sale` / `real-estate-rent` / `job-listing`),
  a plain `<select>` in the meta box rather than a taxonomy — Directorist's
  own "Add Listing" screen uses a single dropdown, not checkboxes, and a
  listing only ever has one type. Defaults to `local-business` so the one
  pre-existing listing (Talus Rock Retreat, saved before this field existed)
  resolves sanely with no migration needed.
* New type-specific fields, shown/hidden via a small inline script keyed off
  the type `<select>`: Real Estate gets `_lis_listing_bedrooms` /
  `_lis_listing_bathrooms` / `_lis_listing_sqft`; Job Listing gets
  `_lis_listing_salary` / `_lis_listing_employment_type` (full-time/
  part-time/contract/seasonal). Job application contact deliberately reuses
  the existing generic Email/Website fields instead of adding new ones.
* New "Directory" admin list-table column showing each listing's type at a
  glance.
* `templates/single-listing.php` and `templates/archive-listing.php` — both
  now show the type-specific facts (bed/bath/sqft on Real Estate, salary +
  employment type on Job Listing) in the obvious places (a facts strip on
  the single page, a one-line summary on archive cards).
* `assets/css/listings.css` — matching styles for the new facts strip/line.

### Deliberately unchanged

Categories are still ~1 term deep (`lis_listing_category`) — the full
233-term import is phase 2, tracked separately since it's a data operation,
not a code change, and worth its own commit.

---

## [0.16.4] — 2026-08-01 — Fix: Directorist CSS missing on draft previews

### Found by

Client flagged the "Local Directory" draft's search widget rendering with
its "More Filters" panel fully expanded and unstyled (raw checkboxes/labels
stacked down the page) instead of collapsed behind the usual toggle. Same
draft, same page — client saw it twice across two separate check-ins, so
worth actually fixing instead of re-explaining.

### Root cause

Confirmed the *live*, published version of the same page (`/services/local-directory/`)
renders correctly — checked both as a logged-in admin and as a logged-out
visitor, computed `height: 0px` on `.directorist-search-modal` both times.
The break is real but scoped specifically to *unpublished drafts viewed via
their `?preview=true` link*.

Directorist decides whether to enqueue its own `assets/build/css/public/main.css`
(the file responsible for collapsing that panel) by scanning post content
during `wp_enqueue_scripts`. WordPress's preview mechanism swaps in the
actual post content *later* than that hook fires — via `the_preview` filter
logic inside `get_post()` calls made during template loading — so on a
preview of content that's never been published, Directorist's scan sees
stale/empty content and skips the enqueue entirely. Verified directly:
scanned every same-origin stylesheet loaded on the broken preview for any
rule mentioning `.directorist-search-modal` — zero matches, while the same
scan on the live page returned 111 matching rules, all from that one file.
Manually injecting that exact file into the broken preview fixed it
instantly, confirming both the cause and the fix.

### Fix

`includes/directorist-integration.php` — new
`lis_directory_fix_directorist_preview_css()`, hooked on `wp_enqueue_scripts`
at priority 20, force-enqueues that one Directorist stylesheet whenever
`is_preview()` is true. No-op on every normal page load (`is_preview()` is
false), and harmless even if Directorist's own logic *does* fire on some
future preview path — WordPress dedupes styles by handle, so at worst it's
loaded twice under two different handles, not a conflict.

### Deliberately not done

Did not patch Directorist's own plugin files directly — any changes there
get silently reverted on Directorist's next update. Fixing it from this
plugin's side, even though the root cause lives in someone else's code, is
the only change that survives.

---

## [0.16.3] — 2026-08-01 — Real "Vendor Showcase" lockup + Sponsored badge

### What changed

* `[lis_preferred_vendor_heading]` now renders the client-supplied
  `lis-vendor-showcase-lockup.png` (icon + "Vendor Showcase" wordmark,
  same 811px source height as the old file so the existing
  `height: 28px; width: auto` CSS scales it correctly with no other
  changes needed) instead of the old "LIS Partners" lockup. Alt text
  updated to "LIS Vendor Showcase". Old `assets/img/lis-partners-lockup.png`
  deleted — nothing referenced it after the swap.
* Every vendor card (`lis_directory_render_vendor_card_html()` — used by
  both `[lis_preferred_vendor_card]` and the ticker's `style="cards"` mode)
  now shows a small "Sponsored" badge, top-right corner. Reinforces the
  0.16.2 rename: these are paid placements, and the badge says so plainly
  instead of leaving it implied.
* `assets/css/vendor-card.css` — `.lis-pv-card` gained `position: relative`
  so the new `.lis-pv-card-badge` (`position: absolute`, small uppercase
  label, muted gray pill) can anchor to the card's corner.

### Deliberately unchanged

* The "logos" ticker style (`style="logos"`) — no room for a badge next to
  a bare logo without redesigning that layout; the "Sponsored" framing is
  the primary use case (full cards) for now.

---

## [0.16.2] — 2026-08-01 — Renamed "Preferred Vendor" to "Vendor Showcase"

### Why

Client feedback: "Preferred Vendor" reads as a personal endorsement
("we prefer this business"), when the reality is a business is paying for
placement, not being individually vouched for. "Vendor Showcase" describes
the same paid-slot mechanic without implying endorsement.

### What changed

Copy-only rename across admin and customer-facing text — no data migration,
no breaking change:

* `includes/cpt.php` — CPT labels (`name`, `singular_name`, `add_new_item`,
  `edit_item`, menu label, etc.) now read "Vendor Showcase" / "Vendor
  Showcase Entry" instead of "Preferred Vendor(s)".
* `includes/enforcement.php` — the activation-blocked admin notice ("A
  Preferred Vendor slot requires...") now reads "A Vendor Showcase slot
  requires...".
* `includes/shortcodes.php` — logged-in-editor hint text ("No active
  preferred vendor(s)...") and the ticker's `aria-label` ("Preferred
  vendors" → "Vendor showcase").
* `includes/submission.php` — front-end submission form copy, including the
  login-required notice and the "must already have a Local Directory
  listing" helper text (previously "...to become a Preferred Vendor",
  rewritten to "...before you can join the Vendor Showcase" to drop the
  endorsement framing specifically called out).
* `includes/woocommerce.php` — the WooCommerce thank-you page message
  ("Your Preferred Vendor slot is reserved!" → "Your Vendor Showcase spot
  is reserved!") and the variation-tagging admin UI copy.
* `includes/admin.php`, `includes/listings-cpt.php`,
  `includes/listings-submission.php`, `lis-directory.php` — doc comments
  and the plugin's own `Description:` header updated for consistency.
* `readme.txt` — description, shortcode docs, and WooCommerce setup steps
  updated to match.

### Deliberately unchanged

* Shortcode tags (`[lis_preferred_vendor_card]`, `[lis_preferred_vendor_ticker]`,
  `[lis_preferred_vendor_heading]`, `[lis_preferred_vendor_submit]`) — these
  are already embedded in live page content (including the homepage); renaming
  the tags themselves would silently break every existing placement without a
  backward-compat alias, for zero user-visible benefit (nobody sees the raw
  shortcode tag).
* The `lis_preferred_vendor` CPT slug, `lis_vendor_category` taxonomy slug,
  and `_lis_pv_*` meta key prefix — internal identifiers, invisible to users;
  renaming them is a real migration with real risk (rewrite rules, stored
  meta keys) for no visible payoff.
* The public "LIS Partners" branded heading (`[lis_preferred_vendor_heading]`
  shortcode's rendered output) — that name was never "Preferred Vendor"
  language to begin with, so it didn't need to change.

---

## [0.16.1] — 2026-07-31 — Fix: fatal error crashed the whole site

### Found by

Installed v0.16.0 live, then immediately checked the real listing page —
`WordPress › Error`, whole site down (WP's critical-error screen, "Suspected
plugin: LIS Directory v0.16.0"). Error detail: `Uncaught Error: Call to
undefined function register_comment_meta()` in `includes/listings-reviews.php:71`,
thrown from an `init` hook — meaning **every single page load** hit this
fatal, not just listing pages, since `init` fires universally.

### Root cause

`register_comment_meta()` doesn't exist in WordPress core. Only
`register_post_meta()` and `register_term_meta()` are real convenience
wrappers; comment meta has no equivalent and must go through the generic
`register_meta( 'comment', $meta_key, $args )` instead. Assumed a
consistent post/term/comment API existed without checking — it doesn't.

### Immediate response

Deactivated the plugin directly from WordPress's own critical-error
recovery screen (the "Deactivate" button/form it renders for a logged-in
admin) to restore the site immediately, *before* writing the fix — stopping
the outage took priority over fixing the code.

### Fixed

- **`includes/listings-reviews.php`**: `register_comment_meta( 'rating', ... )`
  → `register_meta( 'comment', 'rating', ... )`.
- Manually audited every other new function call across
  `listings-reviews.php`, `listings-badges.php`, and `listings-actions.php`
  against known WordPress core APIs before shipping this fix — PHP lint
  (`php -l`) only catches syntax errors, not calls to undefined functions,
  so it had already passed clean on the broken 0.16.0 code and would pass
  clean on this fix too; it isn't sufficient alone to catch this class of
  bug.

---

## [0.16.0] — 2026-07-31 — Reviews, badges, bookmark/share/report/claim

### Context

Direct follow-up on v0.15.0's submission form: client said it "isn't as
robust as it should be" and asked to match Directorist's own real field
set — checked live on this site (Add Listing pricing-plan comparison at
`/services/local-directory/add-listing-2/?directory_type=local-business-directory`,
stopped short of the actual paid checkout step) rather than guessed:
Business Name, Address, Phone, Email, Website, Photos, Video, Services,
Social Media, Map, Business Hours, FAQs, Customer Reviews, Claim Badge.
Then, in the same pass: Bookmark/Share/Report (visible in the original
reference screenshot's card actions), and Featured/Popular/Owner Verified
badges.

### Added: submission form now covers Video, Services, Social Media

- **`includes/listings-submission.php`** / **`includes/listings-meta.php`**:
  added Video URL, Services (one per line, stored as a newline-delimited
  string — not a dynamic repeater), and four social links (Facebook,
  Instagram, X/Twitter, LinkedIn) to both the public form and the admin
  meta box, with matching save logic in both.
- Submission form markup restructured into labeled sections
  (`.lis-listing-submit-section`) with real CSS instead of bare `<p>`
  tags — the "needs to look better" half of the request.

### Added: Reviews (`includes/listings-reviews.php`)

Built on WordPress's own comment system rather than a parallel table —
this site already has Akismet active, and wp-admin's Comments screen
already has moderation/reply/notification UI a custom system would have
to rebuild badly. Only additions needed:
- `register_comment_meta( 'rating', ... )` — 1-5 stars.
- `preprocess_comment` rejects a review with no rating (`wp_die()`, same
  mechanism core uses for its own comment validation).
- `pre_comment_approved` forces every `lis_listing` comment to pending,
  regardless of Settings > Discussion's general auto-approve setting — a
  review should always be moderated even if blog comments aren't.
- `comment_form_before_fields` injects a star-rating radio group;
  `comment_text` filter prepends rendered stars (★☆ glyphs, no icon font)
  to each review's text; `comment_form_defaults` relabels the form
  "Leave a Review" / "Submit Review" — all filter-based, so it works with
  the active theme's own `comments.php` without a template override.
- `lis_directory_get_listing_average_rating()` returns `null` (not `0`)
  when a listing has no reviews yet, so templates can show "no reviews"
  instead of a misleading 0.0.

### Added: Featured / Popular / Owner Verified badges (`includes/listings-badges.php`)

- Featured and Verified are editorial — a new "Badges" side meta box,
  gated on `edit_others_posts` (not the listing owner's own call to make).
- Popular is computed, not set: `template_redirect` increments a raw view
  counter on every single-listing pageview (no visitor dedup — enough to
  badge "popular", not analytics-grade), badge shows above a threshold
  constant (`LIS_DIRECTORY_POPULAR_VIEW_THRESHOLD`, currently 20).
- Verified gets set automatically by claim approval, not directly editable
  in the normal case (the checkbox exists for the manual-override case).

### Added: Bookmark / Share / Report / Claim (`includes/listings-actions.php`)

- **Bookmark**: usermeta array (`_lis_listing_bookmarks`) toggled via a
  small `wp_ajax_` handler (`assets/js/listing-actions.js`), nonce-checked,
  logged-in only (redirects to login otherwise).
- **Share**: no server component — Web Share API where available, clipboard
  copy fallback, pure front-end.
- **Report** and **Claim** share one lightweight, non-public
  `lis_listing_flag` post type (own "Claims & Reports" admin screen under
  Listings) instead of two separate systems — both are "something needs a
  human's attention on this listing," differing only in `_flag_type`.
  Reusing WordPress's own post-list UI (Edit/Trash/search) rather than a
  custom admin screen.
- Approving a claim (`lis_directory_handle_claim_approval()`, nonce-gated,
  requires `edit_others_posts`) sets `_lis_listing_verified` and reassigns
  the listing's `post_author` to the claimant in one action.

### Deliberately not built

An embedded interactive map — Directorist's plan comparison lists "Map,"
but that needs a Google Maps JavaScript API key, a credential this project
doesn't have and shouldn't provision without being asked; the address
already links out to Google Maps (built in v0.14.0), which covers the
practical need without the API dependency. FAQs need a dynamic
add/remove-row admin UI, not yet built — noted, not silently dropped.

---

## [0.15.0] — 2026-07-31 — Front-end listing submission form

### Context

Second of the two next-step options offered after the framework/styling
work (migration vs. submission form) — client picked submission form.
Directorist lets business owners submit their own listings; the
self-hosted replacement needs the same to eventually take over that role.

### Added

- **`includes/listings-submission.php`**: new — `[lis_listing_submit]`
  shortcode + `admin-post.php` handler, deliberately mirroring
  `includes/submission.php` (the Preferred Vendor form)'s exact security
  pattern: login-required gate, hidden honeypot field (bot fills it → fake
  success redirect, nothing created), nonce-verified POST, real
  server-side upload validation (`wp_check_filetype_and_ext` +
  `getimagesize()`, not just an `accept` attribute).
  - Required: business name, category (must resolve to a real
    `lis_listing_category` term), contact email, one photo. Optional:
    description, address, phone, website.
  - Photo upload accepts **PNG or JPG** (`lis_directory_handle_listing_photo_upload()`)
    — unlike the vendor logo upload, which is PNG-only because it gets
    CSS-recolored to black/white. A listing photo is never recolored, so
    there's no reason to exclude JPG here; copied the vendor upload
    function's validation logic but with the wider mime whitelist.
  - Submissions land as **native WordPress `pending` post status**, not a
    custom workflow meta. Deliberate difference from the vendor form:
    Preferred Vendor needs `_lis_pv_status` because of the "one active
    vendor per category" rule it enforces (conflict flagging, category
    locking); `lis_listing` has no equivalent rule, so there's nothing a
    custom status would buy over WordPress's own Pending → editor opens it
    → clicks Publish flow, which the existing "Listing Details" meta box
    (built for admin-created listings) already supports with zero changes.
  - Sets the uploaded photo as the post's featured image
    (`set_post_thumbnail()`) rather than populating the gallery meta field
    — the single/archive templates already fall back to the featured
    image when `_lis_listing_gallery_ids` is empty (built in v0.13.0), so
    this needed no template changes to display correctly.

### Deliberately not in this form

Additional photos (beyond the one required), business hours, and features
are not submittable yet — added by an admin after first publish, using
the existing meta boxes. Keeps the public form short; can be widened
later if that turns out to matter.

---

## [0.14.0] — 2026-07-31 — Contact labels+maps, tags, wider layout, no stripes

### Context

A round of direct feedback on the live test listing: contact fields had
no labels, category wasn't obviously visible, features weren't visible
on cards, the layout looked squished on a wide screen, and the theme's
zebra-striped table rows on Business Hours weren't wanted.

### Changed

- **`templates/single-listing.php`**: contact block now has a small caps
  label (Address/Phone/Website/Email) per row via `.lis-listing-meta-row`
  + `.lis-listing-meta-label`. Address now links to Google Maps
  (`google.com/maps/search/?api=1&query=...`) instead of being plain text
  — a universal link that works across devices/map apps, not tied to one
  provider's app.
- **`templates/archive-listing.php`**: cards now show up to 3 feature
  taxonomy terms as small tag pills (`array_slice( $features, 0, 3 )`).
  Category badge was already present here and on the single page's
  header — confirmed, not re-added.
- **`assets/css/listings.css`**: `.lis-listing-single` max-width
  1000px→1300px, `.lis-listing-archive` 1100px→1400px (both were reading
  as squished with too much empty margin on wide screens). Explicit
  `background: transparent` on hours-table rows to override the theme's
  own zebra-striping, which was never something this plugin's CSS added
  in the first place. New `.lis-listing-card-tags` / `.lis-listing-tag`
  styles for the card-level feature pills.

---

## [0.13.3] — 2026-07-31 — Fix: leftover table border on hours box

### Found by

Client screenshot after 0.13.1 — a thin border still visible along the
top and left edge of the Business Hours table, forming a partial frame.
0.13.1 reset `border` on `td`/`tr` but never on the `<table>` element
itself, so the theme's own default table border was still rendering on
the two edges `border-collapse: collapse` didn't otherwise cover.

### Fixed

- **`assets/css/listings.css`**: `.lis-listing-hours-table-display` now
  also sets `border: none` on the table element (and `thead`/`tbody`),
  not just on `td`. Verified live by injecting the fix directly on the
  page and screenshotting before shipping.

---

## [0.13.2] — 2026-07-31 — Price display hidden for now

### Changed

- **`templates/single-listing.php`** / **`templates/archive-listing.php`**:
  removed the price badge from both the single-page header and archive
  cards, per direct request. The `_lis_listing_price` meta field, its
  admin input, and REST registration are untouched — this is a display
  change only, easy to re-enable by adding the badge markup back if price
  comes back into scope later.

---

## [0.13.1] — 2026-07-31 — Fix: theme's default table borders bled into hours table

### Found by

Client screenshot of the live Business Hours box — a full grid of borders
around every cell, not the clean bordered-card-with-row-dividers look the
CSS intended. `assets/css/listings.css` never explicitly reset `border` on
the table/td elements, so the active theme's own default `<table>` styling
(Astra applies borders to content tables site-wide) won out.

### Fixed

- **`assets/css/listings.css`**: `.lis-listing-hours-table-display td`
  now explicitly sets `border: none`, with a single `border-bottom` added
  back only on non-last rows for a subtle divider instead of a full grid.

---

## [0.13.0] — 2026-07-31 — Listings: gallery, price, hours, features, video

### Context

Client shared a reference screenshot (a polished listing page: photo
gallery, rating badge, price, category, open/closed status, description,
features checklist, business hours sidebar, appointment booking, video)
and asked to build toward it. Scoped down deliberately: reviews/ratings
need a real submission+moderation data model, and appointment booking
needs a real slots/reservation system — both are separate features to
design properly, not fields to bolt on here. Everything else in the
reference is now built.

### Added

- **`includes/listings-hours.php`**: new — per-day open/close time meta
  (`_lis_listing_hours_{day}_open/close`), `lis_directory_is_listing_open_now()`
  (uses `current_time()`, which resolves against Settings > General's site
  timezone rather than a hardcoded one — LIS Events hardcoded Pacific for a
  documented reason that doesn't apply here), and
  `lis_directory_get_listing_week_hours()`. A listing with no hours set at
  all returns `null` (unknown) from the open-now check, not `false` — the
  template omits the badge entirely rather than confidently showing
  "Closed" for a listing that just never configured hours.
- **`includes/listings-meta.php`**: added Price (free text — "$150.00" or
  "$$" both work), Video URL (YouTube/Vimeo, converted to an embeddable URL
  via `lis_directory_video_embed_url()`, empty string on no match so
  nothing embeds rather than embedding something wrong), and a multi-image
  Gallery field (`_lis_listing_gallery_ids`, comma-separated attachment
  IDs — chose a single delimited string over `single: false` postmeta
  rows for simplicity, matching the same pattern already used for the
  contact fields).
- **`includes/listings-cpt.php`**: new `lis_listing_feature` taxonomy
  (non-hierarchical/tag-style — "Air Conditioning", "Free WiFi" — reuses
  WordPress's own tag-input admin UI rather than a custom checkbox field).
- **`assets/js/admin.js`**: gallery picker — `wp.media` in multi-select
  mode, same interaction pattern as the existing single-logo picker
  (select → thumbnail preview → individual remove buttons), extended
  rather than duplicated.
- **`templates/single-listing.php`**: rebuilt to match the reference's
  structure — gallery strip, header row (title + price + category badge +
  open/closed badge), two-column body (description/features/video in the
  main column, business hours table in the sidebar).
- **`templates/archive-listing.php`**: cards now show the same
  category/price/open-status badges, and use the first gallery image as
  the thumbnail when one exists (falling back to the featured image).
- **`assets/css/listings.css`**: full rewrite — card hover states, pill
  badges for category/price/open-status, gallery grid, two-column
  responsive layout (stacks under 720px), hours table styling, plus the
  admin-side gallery-thumbnail styles.

### Deliberately not built

Reviews/ratings and appointment booking, both present in the reference
image — flagged explicitly rather than silently omitted. Each needs its
own data model and submission flow (review moderation queue; booking
slots/availability/conflict handling), not a field addition to this
pass.

---

## [0.12.0] — 2026-07-31 — Framework for a self-hosted Directorist replacement

### Context

Direct request: same motivation and approach as LIS Events (built to
eventually replace EventON) — "paying for something that doesn't look
great, wish I had more control." Rather than a new plugin, this is built
into LIS Directory itself, growing its scope from "Preferred Vendor
Program overlay" to also being the general listings base layer it
currently sits on top of Directorist for. Framework only, explicitly:
CPT + taxonomy + minimal fields + minimal templates. No migration of
Directorist's ~230 categories/listings yet, no feature parity attempt
(no hours, gallery, map, reviews, claim-listing, booking) — those are
real design decisions for later passes, not gaps to silently patch.

### Added

- **`includes/listings-cpt.php`**: `lis_listing` CPT (`/listings/` archive)
  and `lis_listing_category` taxonomy, registered the same way as LIS
  Events' `includes/cpt.php` — same structure, same labels pattern, for
  consistency across both plugins.
- **`includes/listings-meta.php`**: "Listing Details" meta box — address,
  phone, website, email. `show_in_rest: true` (unlike this plugin's
  existing `lis_preferred_vendor` meta, which is REST-disabled) since
  there's no XSS-sensitive file upload involved here.
- **`includes/listings-template.php`**: routes `single_template` /
  `archive_template` / `taxonomy_template` to this plugin's own templates —
  same theme-override-first pattern as LIS Events' `includes/template.php`
  (`locate_template()` checked first, so a theme can still win).
- **`templates/single-listing.php`**, **`templates/archive-listing.php`**,
  **`assets/css/listings.css`**: basic but real templates — `get_header()`/
  `get_footer()` (inherits the theme's own site chrome), a card grid for
  archives, contact-info block on single pages.
- **`lis-directory.php`**: added a one-time-per-version rewrite-rule flush
  (`init` hook comparing a stored `lis_directory_flushed_version` option
  against `LIS_DIRECTORY_VERSION`) — the new CPT's rewrite rules
  (`/listings/`, `/listing-category/...`) don't exist until something
  flushes them, and `register_activation_hook` only fires on fresh
  install/reactivate, not on an in-place version update via the
  auto-updater. Plugin header `Description` updated to reflect the
  expanded scope.

---

## [0.11.0] — 2026-07-31 — Auto-place vendor cards on Directorist pages

### Context

Ticker/card placement was flagged open since v0.5.2. Client wanted the
preferred vendor card to actually show up where people are browsing —
Directorist's own category and single-listing pages, not just this
plugin's own shortcode pages. Directorist's category tree (~230
hierarchical terms, e.g. "Travel & Hospitality > Hotels & Lodging") has no
slug overlap with this plugin's flat `lis_vendor_category` terms (e.g.
"Lodging") — confirmed by pulling the real term list from
`edit-tags.php?taxonomy=at_biz_dir-category`, not assumed. That's the
decoupling trade-off already noted in readme.txt, not a bug. So automatic
matching wasn't possible; an explicit mapping was needed.

### Added

- **`includes/directorist-integration.php`**: new file, hooks into
  Directorist's own front-end templates (hook names and exact `do_action()`
  signatures confirmed against the real Directorist 8.9.2 source, not
  guessed from docs — `directorist_before_grid_listings_loop`,
  `directorist_before_list_listings_loop`, `directorist_before_map_listings_loop`
  fire with no arguments; `directorist_single_listing_after_title` fires
  with only the listing ID).
  - New term meta `_lis_pv_directorist_category_id` on `lis_vendor_category`
    terms — a dropdown (via core `wp_dropdown_categories()`, so Directorist's
    hierarchy renders indented) on the category add/edit screens, admin-set
    per vendor category.
  - `lis_directory_get_vendor_category_for_directorist_term()` — reverse
    lookup, Directorist term ID → mapped `lis_vendor_category` term.
  - On a Directorist category archive: resolves the current category the
    same way Directorist's own `category_archive()` does (`is_tax()` +
    `get_queried_object()` on a real taxonomy archive, falling back to
    `$_GET['category']` / `get_query_var('atbdp_category')` for the
    shortcode-rendered case) — matters because `get_queried_object()` alone
    is wrong when the archive is rendered via shortcode on an arbitrary
    page rather than a real `/at_biz_dir-category/{slug}/` URL.
  - On a single listing page: `get_the_terms( $listing_id, 'at_biz_dir-category' )`,
    renders one card for the first mapped category found (a listing with
    multiple mapped categories doesn't get duplicate cards).
  - Either case renders via `do_shortcode( '[lis_preferred_vendor_card
    category="..."]' )` — reuses the existing shortcode's own "no active
    vendor yet" / "bad category" handling rather than duplicating it.

### Known limitation

Directorist's list-view template fires `directorist_after_grid_listings_loop`
instead of a (non-existent) `directorist_after_list_listings_loop` — a
copy-paste bug in Directorist itself. Not routed around here since this
integration only uses the "before" hooks; noted in the file's own docblock
in case a future "after" placement is ever wanted.

---

## [0.10.0] — 2026-07-30 — Single logo upload, CSS-recolored; WooCommerce fix

### Context

Two loose ends flagged after the auto-update work: the "Logo — Black &
White" field was collected and editable but never rendered by any
shortcode, and the LIS Partner product still allowed a one-time purchase
that would bypass the subscription lifecycle the vendor auto-expire logic
depends on. Client confirmed: derive black/white from the one logo via CSS
instead of a second upload, and turn off one-time purchases.

### Changed: one logo, recolored via CSS instead of two uploads

- **`includes/submission.php`**: removed the "Logo — Black & White" field,
  its validation, and its upload handling entirely. The remaining logo
  upload (`lis_pv_logo_color`, meta key `_lis_pv_logo_color_id` — left
  unrenamed to avoid a data migration for the one real vendor already using
  it) is now **PNG-only** (was PNG or JPG), enforced both in the `accept`
  attribute and server-side (`wp_check_filetype_and_ext` whitelist,
  `upload_mimes` filter). PNG-only is deliberate, not incidental: the
  recolor effect only looks right against a transparent background, which
  JPEG can't have.
- **`includes/meta.php`**: removed the `_lis_pv_logo_bw_id` meta
  registration, its admin meta-box row, and its save handling. Existing
  `_lis_pv_logo_bw_id` postmeta (none exists on any real vendor) is simply
  orphaned, not migrated — nothing ever read it.
- **`includes/shortcodes.php`**: `[lis_preferred_vendor_ticker style="logos"]`
  gained a `tone` attribute (`color` default, `black`, `white`).
  `lis_directory_render_vendor_logo_html()` now takes `$tone` and adds a
  `lis-pv-ticker-logo--black`/`--white` modifier class.
- **`assets/css/vendor-ticker-logos.css`**: new `.lis-pv-ticker-logo--black`
  (`filter: brightness(0)`) and `--white`
  (`filter: brightness(0) invert(1)`) rules. `brightness(0)` turns every
  non-transparent pixel solid black regardless of its original color;
  stacking `invert(1)` after it flips that to solid white. Verified in the
  browser against the real "LIS Partners" lockup PNG (which does have real
  alpha transparency, confirmed via a PIL alpha-channel sample) before
  committing — screenshotted all three tones side by side, white checked
  against a dark background specifically since that's the case that would
  otherwise be invisible if the filter didn't work.

### Fixed: WooCommerce one-time purchase bypass

- Disabled "Customers can buy this product without subscribing" on the LIS
  Partner product (WCSATT setting, `data-allow-one-off`). A one-time
  purchase would let someone acquire an Active vendor slot that never
  entered the subscription lifecycle `includes/woocommerce.php` hooks into
  for auto-expiring a vendor on cancellation — the slot would just never
  expire. No plugin code changed for this; it's a WooCommerce product
  setting, not plugin behavior.
- Caught and immediately corrected a mistake while making this change: the
  product's own "Publish"/"Update" submit button briefly published it
  live (it's meant to stay Draft — a $1/mo placeholder, not a real
  purchasable listing yet) as a side effect of saving the WCSATT toggle.
  Reverted the post status back to Draft in the same session before ending
  the turn; confirmed via `post-status-display` text reading "Draft" again
  and `data-allow-one-off` reading "no".

---

## [0.9.0] — 2026-07-29 — GitHub-based auto-update

### Context

Requested directly: wire up one-click updates the same way LIS Events
already works, instead of continuing to hand-deliver zips for every fix.

### Added

- **`lib/plugin-update-checker/`**: the same bundled copy of
  YahnisElsts/plugin-update-checker (MIT) used by LIS Events, copied in
  unmodified.
- **`includes/updater.php`**: new — same structure as LIS Events'
  `includes/updater.php`, adapted to `LIS_DIRECTORY_*` naming. Points at
  `https://github.com/luccagrillo1/lis-directory/`, authenticates via an
  optional `LIS_DIRECTORY_UPDATE_TOKEN` constant (only defined if set — the
  plugin runs identically without it, just with no update banner), and is
  required from `lis-directory.php` at plugin-load time rather than from a
  hook (constructing it later means some of PUC's own hook registrations,
  e.g. the periodic check and the "Check for updates" link, never wire up —
  same lesson already documented in LIS Events' updater.php).

### Requires (one-time, done outside this repo)

A fine-grained GitHub personal access token scoped to just this repo,
**Contents: read-only**, added to `wp-config.php` as
`LIS_DIRECTORY_UPDATE_TOKEN`. LIS Events uses a separately-scoped token for
its own repo — per that plugin's own documented practice this should be a
new token scoped only to `lis-directory`, not a reuse of the LIS Events one.

### Not yet done

No GitHub Actions lint workflow or top-level README.md yet (LIS Events has
both) — out of scope for this change, which was specifically about the
update mechanism.

---

## [0.8.5] — 2026-07-29 — Fix: the 0.8.3 margin fix was silently losing the cascade

### Found by

Client reported the heading-to-card gap looked unchanged despite 0.8.3/0.8.4
being installed. Checked computed styles directly on the live page again
(`getComputedStyle` on `.lis-pv-heading`) instead of assuming the CSS in the
file was taking effect: `margin-bottom` was still `19.6px`, not the `8px`
set in 0.8.3's `vendor-heading.css`. The plugin's own `<style>` tag with the
override was confirmed present and loaded on the page — the rule was there,
it just wasn't winning.

### Root cause

The theme has its own rule for headings inside post content, keyed off a
class + type selector like `.entry-content h2` — specificity (0,1,1). This
plugin's override used a bare class selector, `.lis-pv-heading` —
specificity (0,1,0). Lower specificity loses regardless of source order, so
the theme's ~20px default margin was winning every time, silently, with no
error or warning.

### Fixed

- **`assets/css/vendor-heading.css`**: added `!important` to
  `.lis-pv-heading`'s `margin` declaration. Verified live by patching the
  page's actual `<style id="lis-pv-heading-style">` tag in the browser and
  re-checking `getComputedStyle` before shipping — confirmed `8px` this
  time, then took a screenshot showing the visibly tighter gap.

---

## [0.8.4] — 2026-07-29 — Revert: lockup image back to the exact original file

### Found by

Direct correction from the client: the request was only ever to reduce the
space between the heading and the card/ticker underneath it (0.8.3) — never
to touch the spacing inside the pre-built logo file itself. 0.8.1 and 0.8.3
both edited the image's internal icon/text gap based on a misreading of
"less gap" that never should have touched the asset at all.

### Fixed

- **`assets/img/lis-partners-lockup.png`**: replaced with a direct,
  unmodified copy of the original supplied file
  (`specialty/lis-logomark-black-v1-LISPARTNERS.png`) — verified identical
  via `shasum` (matching SHA-1 on both files) rather than eyeballing it, so
  there's no ambiguity left about whether this copy is untouched.
- No CSS or PHP changed in this version — only the asset file.

---

## [0.8.3] — 2026-07-29 — Fix: gap was between the heading and the card, not inside it

### Found by

Follow-up on the "less gap" feedback that led to 0.8.1 — that fix was for
the wrong gap. The client meant the space between the "LIS Partners"
heading and the card/ticker sitting below it, not the space inside the
lockup image between the icon and the word "Partners". Checked the live
page's computed styles directly (`getComputedStyle` on `.lis-pv-heading`)
rather than guessing again: `margin-bottom: 19.6px`, coming entirely from
the theme's default `<h2>` spacing, since this plugin had never set its own
margin on the heading.

### Fixed

- **`assets/css/vendor-heading.css`**: `.lis-pv-heading` now sets
  `margin: 0 0 8px 0`, overriding the theme's default heading margin
  instead of inheriting it.
- Verified by injecting the same CSS live on the preview page and
  screenshotting before committing the change, same as prior fixes.

### Fixed: icon/text gap overcorrected in 0.8.1

Same message that reported the heading-to-card margin also flagged that the
logomark and "Partners" now read as too crowded — 0.8.1's trim (484px down
to 150px) went further than intended.

- **`assets/img/lis-partners-lockup.png`**: regenerated again from the
  original, untouched source asset (not from the already-trimmed 0.8.1
  file, to avoid compounding rounding/quality loss across re-encodes),
  this time trimming the gap to ~280px instead of 150px.

---

## [0.8.2] — 2026-07-29 — Fix: stale cache kept serving the old lockup image

### Found by

After installing 0.8.1, the live preview page still showed the wide-gap
version of the lockup. Checked wp-admin directly — the plugin's active
version was already 0.8.1, so the PHP/markup was current. Checked for a
page-caching plugin (LiteSpeed Cache is installed on this site but
confirmed inactive), ruling that out — this was a plain browser/host
static-asset cache: the `<img src>` URL is identical across versions (same
filename, `lis-partners-lockup.png`), so nothing signaled that the file
behind that URL had changed, and it kept serving the previously cached
bytes.

### Fixed

- **`includes/shortcodes.php`**: the lockup `<img src>` now appends
  `?ver=<?php echo LIS_DIRECTORY_VERSION; ?>`. Every version bump changes
  the URL, so a stale cached copy of the old image can never be served
  again by mistake — each version gets its own cache entry.

---

## [0.8.1] — 2026-07-29 — Fix: gap between icon and "Partners" too wide

### Found by

Live feedback right after installing 0.8.0 — the whitespace baked into the
supplied lockup PNG between the logomark and "Partners" was wider than it
should read at heading size.

### Fixed

- **`assets/img/lis-partners-lockup.png`**: regenerated from the original
  supplied asset — found the whitespace column run between the icon and
  text (columns 1143–1627 of 5065px wide, ~484px), and cut it down to
  ~150px by trimming equally from both sides of that gap and re-compositing
  the two halves, rather than attempting to fake a tighter gap with CSS
  over a flattened image (not possible — the gap is baked into the pixels).
  No other part of the image (icon shape, letterforms, inter-letter spacing
  within "Partners") was touched.

---

## [0.8.0] — 2026-07-29 — Heading uses the pre-built "LIS Partners" lockup

### Context

Two rounds of alignment fixes (0.7.1, 0.7.2, 0.7.3) tried to compose the
logomark icon and "Partners" text into a matching lockup with CSS, and still
didn't look right — the client pointed out a ready-made asset already
existed in the supplied brand export
(`specialty/lis-logomark-black-v1-LISPARTNERS.png`): the full "LIS Partners"
lockup, already designed, kerned, and aligned as one image. Using it outright
replaces three versions of CSS guesswork with the actual designed asset.

### Changed

- **`assets/img/lis-partners-lockup.png`**: new — copied directly from the
  brand export, unmodified.
- **`includes/shortcodes.php`**: `lis_directory_render_heading_shortcode()`
  now renders a single `<img>` (alt text "LIS Partners") inside the heading
  tag, instead of an icon `<img>` plus a "Partners" text node.
- **`assets/css/vendor-heading.css`**: collapsed to just sizing the one
  image (`height: 28px`) — no more flex layout, gap, or icon-vs-text
  alignment rules, since there's nothing left to align.
- `lis-logomark-green.svg` (the standalone icon asset added in 0.7.0) is no
  longer used by this shortcode but left in place — unused-asset cleanup
  wasn't asked for and the file may still be useful elsewhere.

### Not yet verified

Not yet checked against the live site — next step is installing this build
and confirming the lockup image renders at a reasonable size and legibility
next to the card/ticker.

---

## [0.7.3] — 2026-07-29 — Fix: heading icon still misaligned after 0.7.2

### Found by

0.7.2's center-align + translateY compensation wasn't enough — the icon
still read as sitting low/disconnected from "Partners" once installed.

### Fixed

- **`assets/css/vendor-heading.css`**: dropped the center-align +
  translateY hack. `.lis-pv-heading` now uses `align-items: flex-start`
  (icon top and text top share the same edge, avoiding the need to guess
  where the icon's internal "baseline" is at all) with a tighter
  `height: 0.8em` and `gap: 0.15em` on the icon so the lockup reads as one
  connected mark instead of two floating pieces.
- Chosen by rendering seven side-by-side candidates (varying align, icon
  height, translateY, and gap) directly in the browser against the live
  page's own logomark asset, rather than reasoning about it abstractly.

---

## [0.7.2] — 2026-07-29 — Fix: heading icon misaligned, heading too large next to a card

### Found by

Live feedback after installing v0.7.1: the logomark icon sat visibly lower
than the "Partners" text baseline, and the whole heading (still sized off
the theme's `<h2>`) dwarfed the compact card sitting right underneath it.

### Fixed

- **`assets/css/vendor-heading.css`**: the logomark SVG has more visual
  weight low in its bounding box (the "S" swoop dips below the "L"/"i"
  baseline, with headroom above), so centering its box against the text's
  line box (`align-items: center`) left it reading low. Added
  `transform: translateY(-14%)` on `.lis-pv-heading-icon` and trimmed its
  height to `0.95em` to compensate. Also gave `.lis-pv-heading` a fixed
  `font-size: 1.15rem` instead of inheriting the theme's `<h2>` size, so it
  reads as a small label sitting above the card/ticker rather than a
  full-width section title competing with it for attention.
- Confirmed by cloning the live `.lis-pv-heading` node into an isolated
  full-viewport overlay in the browser to test icon alignment in isolation,
  then testing the final font-size against the real card in place on the
  preview page, before committing the values to the CSS file.

---

## [0.7.1] — 2026-07-28 — Fix: heading text used theme's serif font, clashed with brand

### Found by

Live check of the preview page right after installing v0.7.0: the theme's
`<h2>` uses a light serif face, so "Partners" rendered in that serif style
next to the bold sans-serif LIS logomark icon — it didn't read as one brand
mark, and the actual "Lis" logotype (`lis-alt-green-v1.png` in the supplied
brand export) is a clean geometric sans-serif, not a serif.

### Fixed

- **`assets/css/vendor-heading.css`**: `.lis-pv-heading` now sets its own
  `font-family` (system sans-serif stack) and `font-weight: 700` instead of
  purely inheriting the theme's heading font. The element is still a real
  `<h2>`/`<h3>`/etc. for semantic structure, sizing (`1em`-relative icon),
  and spacing — only the typeface is overridden, not the tag choice from
  v0.7.0's original design.

---

## [0.7.0] — 2026-07-28 — "LIS Partners" branded heading shortcode

### Context

With Talus Rock Retreat live and both a card and a logo-only ticker to place
it in, the remaining gap was a title for those components — the brief asked
for "LIS Partners" as the heading, built from the LIS logomark plus the word
"Partners", using brand assets supplied directly (a logo export folder
containing both a "logomark" icon-only SVG and a separate "wordmark" script
SVG reading "Living in Sandpoint"). The logomark was the correct asset for
this — the wordmark is a full cursive rendering of the site name, not "LIS,"
and would have made the shortcode's own "Partners" text redundant or
mismatched in style.

### Added

`[lis_preferred_vendor_heading]` — renders the LIS logomark icon followed by
the text "Partners," meant to sit above a `[lis_preferred_vendor_card]` or
`[lis_preferred_vendor_ticker]` wherever they're placed on a page.

- **`includes/shortcodes.php`**: new `lis_directory_render_heading_shortcode()`
  and `lis_directory_get_heading_styles_once()` (same "return, don't echo"
  pattern as every other style-loader in this file, per the v0.5.2 lesson).
  Takes a `tag` attribute (`h1`/`h2`/`h3`/`h4`/`div`, default `h2`) via
  `shortcode_atts()`, validated against a whitelist rather than trusted
  directly.
- **`assets/img/lis-logomark-green.svg`**: new — copied from the supplied
  brand export (`svg/lis-logomark-green-v1.svg`), the icon-only mark, not the
  full wordmark.
- **`assets/css/vendor-heading.css`**: new, small — flexbox row for the icon
  + text, `height: 1em` on the icon so it scales with whatever font-size the
  surrounding heading tag ends up at (this plugin doesn't set its own heading
  font-size; it renders a real `<h2>` etc. so the active theme's own heading
  styles apply, and the icon needs to track that, not a hardcoded pixel size).

### Technical decision: real heading tag, not a styled `<div>`

Renders as an actual `<h1>`–`<h4>` (or `div` if explicitly requested) so it
inherits the theme's existing heading typography, color, and spacing instead
of the plugin guessing fonts to match. The icon is nested inside the heading
tag (not a sibling before it) specifically so its `height: 1em` sizing
resolves against the heading's own computed font-size — this makes the icon
automatically scale correctly across whatever breakpoints the theme applies
to its headings, without this plugin needing to know or duplicate those
breakpoints. `alt="LIS"` on the icon combined with the following text node
lets a screen reader announce it as "LIS Partners."

### Not yet verified

Not yet checked against the live site — next step is installing this build
and confirming the icon renders at a reasonable size next to the theme's
actual `<h2>` styling, and that the whole line reads correctly as "LIS
Partners."

---

## [0.6.0] — 2026-07-28 — Directorist-listing requirement, logo-only ticker

### Context

First real vendor (Talus Rock Retreat) went live in the new "Lodging" category
this session, which surfaced three follow-up requests: (1) a vendor should
have to already be listed on the Local Directory before becoming a Preferred
Vendor, (2) a logos-only ticker display as an alternative to the card ticker,
and (3) the WooCommerce setup docs needed correcting (see v0.5.2-era testing
notes — this site uses WCSATT's "Subscriptions" tab on a Variable product,
not the classic "Variable subscription" product type the readme originally
described).

### Added: Directorist-listing requirement

A vendor must have a real, published listing on Directorist (`at_biz_dir`)
before they can be set Active. Reuses the existing `_lis_pv_link_url` field
rather than adding a second URL field — it already meant "their Directorist
listing or external site," and the one real vendor submitted so far (Talus
Rock Retreat) already satisfied this by coincidence, since its Link URL was
already set to its real Directorist listing.

- **`includes/enforcement.php`**: new `lis_directory_is_valid_directorist_url()`
  — `url_to_postid()` to resolve the URL, then confirms the resulting post is
  `at_biz_dir` and `publish`. New `lis_directory_can_activate_vendor()` runs
  both activation requirements (category lock + this one) and flags whichever
  fails first, so the meta box save and the list-table Approve action share
  one source of truth instead of two separate copies of "block + explain why."
  `lis_directory_flag_active_conflict()` was replaced by a more general
  `lis_directory_flag_activation_blocked( $vendor_id, $reason, $data )` (reasons:
  `category_conflict` or `not_on_directory`), and `lis_directory_conflict_notice()`
  now branches its message on `$reason`.
- **`includes/meta.php`** / **`includes/admin.php`**: both the meta box save
  and the Approve row action now call `lis_directory_can_activate_vendor()`
  instead of only checking the category conflict. Field relabeled "Link URL"
  → "Directorist Listing URL" with an updated description.
- **`includes/submission.php`**: new required field on the front-end form,
  "Your Local Directory Listing URL" — validated server-side the same way
  (submission is rejected with a clear error if missing or invalid, not just
  discouraged in copy), then stored into `_lis_pv_link_url` on creation.

### Technical decision: enforced at both submission AND activation

Submission-time validation stops a bad link at the door; activation-time
validation (via the shared `lis_directory_can_activate_vendor()`) re-checks
in case the linked listing was unpublished or deleted after a vendor
submitted but before an admin approved them. Same "solid server-side
enforcement, not just UI prevention" standard the brief originally set for
the category lock — this is the second rule under that standard now, and it
was deliberately built to share the same flag/notice mechanism rather than
becoming a second, parallel pattern.

### Added: logo-only ticker option

`[lis_preferred_vendor_ticker style="logos"]` — alongside the original
(now-default) `style="cards"`. Logos-only mode shows just each vendor's color
logo, larger, no name or tagline; a vendor with no logo uploaded is silently
skipped (not shown as an empty slot) rather than breaking the layout.

- **`includes/shortcodes.php`**: the ticker shortcode now takes a `style` attr
  via `shortcode_atts()`. New `lis_directory_render_vendor_logo_html()`
  (parallel to `lis_directory_render_vendor_card_html()`, returns `''` for a
  vendor with no logo so `array_filter()` can drop it) and
  `lis_directory_get_ticker_logo_styles_once()` (same "return, don't echo"
  pattern as the other style-loader functions, v0.5.2's lesson applied
  directly to the new code rather than repeating the mistake).
- **`assets/css/vendor-ticker-logos.css`**: new, small — only the logo-item
  sizing rules. The base scroll/loop mechanics in `vendor-ticker.css` are
  shared by both styles unchanged.
- Existing `[lis_preferred_vendor_ticker]` calls with no `style` attribute are
  unaffected — `cards` is the default, matching current behavior exactly.

### Fixed: readme.txt's WooCommerce setup section

Rewrote to describe the actual click path discovered while setting up the
real "LIS Partner" product: a Variable product's **Subscriptions** tab
("Create custom subscription plans" → "Add subscription plan"), powered by
WooCommerce Subscribe All The Things (WCSATT) — not a dedicated "Variable
subscription" product type, which this WooCommerce Subscriptions install
doesn't expose. No plugin code changed for this — `includes/woocommerce.php`
already reads the same underlying `_subscription_price` / `_subscription_period`
meta regardless of which admin UI wrote them.

### Not yet verified

Fix/features haven't been re-tested against the live site yet — next step is
reinstalling and confirming: (1) the existing Talus Rock Retreat vendor still
activates cleanly (it already has a valid Directorist URL, so this should be
a no-op), (2) a vendor with an invalid/missing Directorist URL is correctly
blocked from Active with the new notice, and (3) `style="logos"` renders
correctly on the live preview page.

---

## [0.5.2] — 2026-07-27 — Fix: shortcode CSS corrupted non-page render contexts

### Found by

Continued live testing on production, step 7. The block editor's iframed
content canvas wasn't reliably accepting simulated keystrokes for automated
testing, so I created a test page via a direct `fetch()` call to the
WordPress REST API (`POST /wp/v2/pages`) instead, using the page's own
`wpApiSettings.nonce` — a practical workaround for testing, and it happened
to surface a real bug the normal editor UI never would have hit.

### The bug

The REST API response for creating the test page (content: both shortcodes)
came back as `<style id="lis-pv-card-style">...</style>{"id":123,...}` instead
of clean JSON — `response.json()` failed with "Unexpected token '<'". Same
thing on a subsequent GET request for the page list.

### Root cause

`lis_directory_print_card_styles_once()` and `_print_ticker_styles_once()`
(v0.3.0) called `echo` directly, **outside** the `ob_start()` buffer that the
rest of each shortcode's markup is built in. On a normal front-end page
render, `the_content` output streams straight to the browser, so a stray
direct `echo` mid-filter just lands in the page's HTML somewhere near the
shortcode — harmless in practice, which is exactly why this shipped
undetected through v0.3.0–0.5.1. But `apply_filters( 'the_content', ... )` is
also how the REST API builds its `content.rendered` field (and how
admin-ajax previews, feeds, and excerpts work) — anywhere the *return value*
of `the_content` is captured as a string and serialized elsewhere, a direct
echo happening during that filter corrupts the output stream instead of
landing in it. The v0.3.0 changelog entry already reasoned carefully about
*why* the styles couldn't be `wp_enqueue_style()`'d (shortcodes run after
`wp_head()` in most themes) — but missed that "echo instead" has this second,
non-obvious failure mode outside full template rendering.

### Fix (`includes/shortcodes.php`)

Renamed both functions (`lis_directory_get_card_styles_once()` /
`lis_directory_get_ticker_styles_once()`) to **return** the `<style>` string
instead of echoing it, and changed every call site to prepend that returned
string onto the function's own `ob_get_clean()` result — so the styles are
now part of the shortcode's single returned string, never a side-channel
echo. Behavior on a normal page is unchanged (styles still appear once,
inline, ahead of the first card); the fix only matters for non-template
contexts.

### Not yet verified

Fix hasn't been re-tested against the live site yet — next step is
reinstalling and repeating the same REST `fetch()` call to confirm the
response is now valid JSON.

---

## [0.5.1] — 2026-07-27 — Fix: unset status meta on a blocked new-vendor save

### Found by

Live testing on production (livinginsandpoint.com) — build order step 7. First
real exercise of this plugin against actual WordPress, and it caught a real
bug within the first few minutes of testing.

### The bug

Created a brand-new vendor, checked its category, and — to test the v0.2.0
category-lock enforcement — set its Status straight to `Active` on first
Publish, expecting the conflict block to leave it as `Pending` (an existing
active vendor already held that category). The conflict block worked
correctly: it did NOT set status to `active`, and it did show the "Status not
changed to Active" admin notice with a working link to the conflicting
vendor.

But afterward, the vendor showed up in the list table with a blank-looking
row and — critically — **no Approve/Reject row actions**, even though the
Status column displayed "Pending". Digging in: `get_post_meta( $post_id,
'_lis_pv_status', true )` was actually returning `''` (empty string), not
`'pending'`. The Status *column* (`includes/admin.php`) has always defaulted
an empty value to display "Pending" — a display-only fallback — which masked
the fact that the meta key had never actually been written. The Approve/
Reject row actions and the Pending status-filter's `meta_query` both match on
the literal value `'pending'`, and neither matches "meta key doesn't exist,"
so both silently failed to find this vendor.

### Root cause

`lis_directory_save_meta_box()`'s conflict branch (v0.2.0) was written for
the case of *editing an existing vendor*: "block the change, leave the
existing status untouched." That's correct when a status value already
exists. But for a **brand-new post**, there is no existing status to leave
untouched — the meta key was never created — so "untouched" meant "never
set," not "stays at its current value." The gap only shows up on a new
vendor's very first save when that first save happens to request `active`
and gets blocked; every other path (a normal new vendor saved as `Pending`,
or an existing vendor being edited) was unaffected.

### Fix (`includes/meta.php`)

In the conflict branch, if `get_post_meta( $post_id, '_lis_pv_status', true )`
is currently empty, explicitly call `lis_directory_set_vendor_status(
$post_id, 'pending' )` before flagging the conflict notice — so a blocked
first save still leaves the vendor in a real, queryable `pending` state
instead of no state at all. Existing vendors with a real prior status are
unaffected (the empty-check means this only fires for genuinely new posts).

### Verified

Reinstalled v0.5.1 on livinginsandpoint.com and re-saved the same test vendor
that had triggered the bug. Confirmed: Approve/Reject row actions now appear,
Approve correctly re-blocks on the same category conflict (reusing
`lis_directory_get_active_conflict()`, same notice as the meta box path), and
Reject correctly sets status to Rejected and reopens the category — checked
via `lis_directory_get_active_vendor_for_category()` no longer returning the
rejected vendor.

---

## [0.5.0] — 2026-07-27 — WooCommerce Subscriptions integration

### What this version adds

Build order step 6 — the last item in v1 scope. Open Decision #1 is now
resolved: **recurring subscription**, via WooCommerce Subscriptions. Verified
directly in wp-admin > Plugins (not just told): WooCommerce 11.0.0-rc.1 and
WooCommerce Subscriptions 9.0.1 are both installed and Active on
livinginsandpoint.com as of 2026-07-27.

### Added (`includes/woocommerce.php`)

- **Variation category tagging.** A new "LIS Vendor Category" dropdown on
  each WooCommerce product variation's admin screen
  (`woocommerce_variation_options_pricing` / `woocommerce_save_product_variation`),
  storing `_lis_pv_category_term_id` on the variation. This plugin does **not**
  create the WooCommerce product itself — per the brief's recommendation, the
  admin builds one variable Subscription product ("Preferred Vendor") by hand
  with one variation per category, then tags each variation here. Tagging is
  how the rest of this file finds "the variation for category X" without a
  settings field naming the product.
- **Automatic stock sync**
  (`lis_directory_sync_stock_for_category()` / `_on_status_change()`): any
  variation tagged for a category has its stock quantity/status set to 0/
  out-of-stock when that category has an active vendor, and back to 1/
  in-stock when it doesn't — "0 in stock" doubles as the availability check
  per the brief, so WooCommerce's own "sold out" UI does this for free.
  Fires off a new centralized `lis_directory_vendor_status_changed` action
  (see Technical decisions below) rather than being hooked into every place
  status can change individually.
- **Thank-you page submission link**
  (`lis_directory_maybe_show_submission_link()`, on `woocommerce_thankyou`):
  if the order contains a tagged variation, shows a link straight to the
  submission form (`includes/submission.php`, extended this version to accept
  `?lis_pv_category=` + `?lis_pv_order=`), which locks the category field
  (no picking a different one than what was paid for) and carries the
  subscription ID through as a hidden `lis_pv_wc_order_id` field, so the
  resulting vendor post is tied back to what was actually purchased.
- **New "LIS Directory > Settings" admin page** — one field, which page has
  the `[lis_preferred_vendor_submit]` shortcode, needed to build the
  thank-you-page link above (`get_permalink()` needs a page ID; there's no
  other way to know where that shortcode lives on this specific site).
- **Auto-expire on cancellation**
  (`lis_directory_handle_subscription_ended()`, on
  `woocommerce_subscription_status_cancelled` / `_expired`): looks up the
  vendor post whose `_lis_pv_wc_order_id` matches the ended subscription's ID
  and calls `lis_directory_set_vendor_status( $id, 'expired' )` — which, via
  the stock-sync hook above, also reopens the category's variation
  automatically. Both `cancelled` and `expired` are handled the same way,
  since either means the paid term ended and the category-lock enforcement
  (v0.2.0) only cares about `active`.

### Technical decisions

- **New `lis_directory_set_vendor_status()`** in `includes/enforcement.php`
  replaces direct `update_post_meta( ..., '_lis_pv_status', ... )` calls at
  every existing call site (meta box save, Approve/Reject row actions,
  submission-form initial `pending`, and now the subscription-ended handler).
  It sets the meta and fires `lis_directory_vendor_status_changed`. This
  version is the reason it exists: stock sync needed to react to a status
  change from four different call sites, and wiring the sync call into each
  one individually would've meant remembering to do it again at the next call
  site too. One choke point, one place that reacts.
- **`_lis_pv_wc_order_id` stores the subscription ID, not the one-time order
  ID**, for subscription-based vendors — matches the field's original name
  ("Linked WooCommerce order **or subscription** ID", v0.1.0) and is what the
  cancellation hook actually has available to match against
  (`WC_Subscription::get_id()`), not the original order.
- **Only the thank-you page carries the submission link** — not a duplicate
  in the order confirmation email or My Account. The brief says "e.g.
  confirmation email/account page," not "both," and the thank-you page is
  simplest and shown reliably right after purchase. Flag if vendors turn out
  to miss it and need a second surface (e.g. if they close the tab before
  clicking through).
- **All WooCommerce/Subscriptions hooks are gated behind
  `class_exists( 'WooCommerce' )` / `class_exists( 'WC_Subscriptions' )`**
  inside a `plugins_loaded` callback — this plugin still works standalone
  without WooCommerce (v0.1.0–0.4.0 already do), so nothing in this file may
  assume either is present.
- No admin UI validates that a variation's category isn't tagged on *two*
  different variations, or that the site even has a "Preferred Vendor"
  product yet — both are wp-admin setup mistakes to catch by hand for now
  (documented in readme.txt's new Setup section) rather than defensive code
  for a one-person admin team setting this up once.

### Known limitations (carried over, unchanged)

Not yet tested on staging or deployed — this is the first version where that
matters most, since it touches WooCommerce/Subscriptions APIs that have never
run against this codebase before. Build order step 7 (staging test + confirm
deployment) is what's left.

---

## [0.4.0] — 2026-07-27 — Front-end submission + approval workflow

### What this version adds

Build order step 5: vendors can now submit themselves instead of being entered
by hand, and admins have a proper approve/reject workflow instead of only the
Status dropdown buried in the edit screen.

### Added

- `[lis_preferred_vendor_submit]` (`includes/submission.php`). Logged-in only —
  **requires a WordPress account** (resolved Open Decision #2); logged-out
  visitors see a log in/register prompt instead of the form. Fields: business
  name, category (select), tagline, color logo (required), B&W logo
  (optional), contact email (prefilled from the logged-in user's account).
  Posts to `admin-post.php` (`action=lis_directory_submit_vendor`).
- Category dropdown shows **every** category, including ones with a current
  active vendor — labeled "currently taken - apply to be waitlisted" rather
  than hidden. Chosen over hiding taken categories entirely: the brief allows
  either approach, and hiding them would mean a vendor literally cannot apply
  to a taken category at all (no queue to join), whereas allowing the
  submission lets an admin see and manage waitlist interest by hand. Matches
  the existing rule that **pending submissions never block a category** — only
  an `active` vendor does (v0.2.0).
- Submission → always lands as `_lis_pv_status = pending`, `post_author` set
  to the submitting user (ties it to their account for a future
  account-page/WooCommerce link in step 6), never auto-published.
- **File upload safety** (`lis_directory_handle_logo_upload()`): 2MB cap,
  `wp_check_filetype_and_ext()` + `getimagesize()` to confirm the file is a
  real PNG/JPEG (not a renamed file — extension alone is never trusted), and a
  request-scoped `upload_mimes` filter restricting the underlying
  `media_handle_upload()` call to PNG/JPEG only. **SVG is never accepted**, per
  the build brief's explicit XSS warning about SVG uploads.
- **Honeypot** (`lis_pv_hp`, positioned off-screen, `tabindex="-1"`,
  `autocomplete="off"`) + nonce (`lis_pv_submit_vendor`) on the form. A bot
  that fills the honeypot gets redirected to the same "success" page as a real
  submission, with nothing actually created — it never learns the submission
  was silently dropped.
- **wp-admin approval workflow**, built into the existing Preferred Vendors
  list table rather than a separate admin page: a Status filter dropdown
  (`restrict_manage_posts` / `parse_query`) to jump straight to Pending, and
  one-click **Approve**/**Reject** row actions (shown only when status is
  `pending`) that post to `admin-post.php` with a per-post nonce. Approve
  re-runs the exact same `lis_directory_get_active_conflict()` check the meta
  box save already used (v0.2.0) — if the vendor's category is already taken,
  the approve is blocked and flagged via the same
  `lis_directory_flag_active_conflict()` transient/notice, now generalized
  into `includes/enforcement.php` so both the meta box and the row actions
  share one implementation instead of two copies of the same check.
- New `_lis_pv_contact_email` meta field, registered alongside the others
  (v0.1.0) and added to the "Vendor Details" admin meta box so admins can see/
  edit what the vendor submitted.

### Technical decisions

- Refactored `lis_directory_conflict_notice()` (previously private to
  `includes/meta.php`) into `includes/enforcement.php` as
  `lis_directory_flag_active_conflict()` + `lis_directory_conflict_notice()`,
  since v0.4.0 needed the same "block + notify" behavior from a second call
  site (the Approve row action) that isn't a meta-box save.
- Post-insert uses WordPress's native `publish` status, not `pending` —
  deliberately, to avoid two overlapping meanings of "pending." This CPT
  already has its own single source of truth for workflow state
  (`_lis_pv_status`, v0.1.0: pending/active/expired/rejected); reusing WP's
  native post status for the same concept would create two systems that could
  silently disagree.
- Error handling redirects back to the referring page with error keys in a
  query arg (`?lis_pv_error=business_name,category`) rather than preserving
  submitted field values across the redirect. Simpler for v1; a rejected
  submission currently means re-entering the whole form. Worth revisiting if
  submission volume makes that friction actually matter.
- No email notifications (to the vendor on submit, or to admins on a new
  pending item) — the brief's approval-workflow description doesn't call for
  them, unlike LIS Events' submitter/approval emails. Flagging in case that
  turns out to be expected once this is live and admins are checking a list
  manually instead of getting pinged.

### Known limitations (carried over, unchanged)

No WooCommerce integration yet (step 6, blocked on the still-open billing
model decision). Not yet tested on staging or deployed.

---

## [0.3.0] — 2026-07-27 — Front-end display: card + ticker shortcodes

### What this version adds

Build order steps 3 and 4: the two front-end display shortcodes. Still no
submission form — vendors are still entered by hand in wp-admin.

### Added

- `[lis_preferred_vendor_card category="slug"]` (`includes/shortcodes.php`):
  looks up the `lis_vendor_category` term by slug, finds its active vendor via
  `lis_directory_get_active_vendor_for_category()` (reused from the
  enforcement module — same lookup the category-lock check uses), and renders
  a card (logo, business name, tagline, wrapped in a link if one is set).
- `[lis_preferred_vendor_ticker]`: renders every currently active vendor
  (`lis_directory_get_all_active_vendors()`, new in `includes/enforcement.php`)
  as the same card markup, in a horizontally auto-scrolling infinite strip.
  Pure CSS (`assets/css/vendor-ticker.css`) — no JS. Card-only, per the brief
  (no logo-only variant in v1).
- Both shortcodes fail closed for the public: a bad slug or a category with no
  active vendor yet renders nothing to anonymous visitors, but shows a small
  inline red hint to anyone who `can edit_posts` — so a shortcode left on a
  page mid-build doesn't look broken to visitors but also doesn't silently
  look "done" to whoever placed it.

### Technical decisions

- **CSS is inlined via `<style>` on first shortcode use per request, not
  `wp_enqueue_style()`.** Shortcodes execute inside `the_content` — by the time
  they run, most themes have already output `wp_head()`, so a style enqueued
  from inside the shortcode callback would silently never reach `<head>`. Both
  shortcodes read their `.css` file from disk once per request and print it
  inline instead, which sidesteps the timing problem entirely. The `.css`
  files still live under `assets/css/` as the source of truth — they're just
  delivered inline rather than as a linked stylesheet.
- **Ticker loop is pure CSS**, not JS: the track renders the vendor list
  twice (`.lis-pv-ticker-group` + an `aria-hidden` `.lis-pv-ticker-copy`
  duplicate) and animates `translateX` from `0` to `-50%` — since both groups
  are equal width, that's a seamless loop with no JS scroll math. `@media
  (prefers-reduced-motion: reduce)` drops the animation *and* the duplicate
  group (showing the same vendors twice in a static list would just be
  confusing without motion to explain why).
- The single-vendor card lookup (`lis_directory_get_active_vendor_for_category()`)
  was already built in v0.2.0 for enforcement — reused as-is here rather than
  writing a second, parallel "find the active vendor" query.
- Card logo uses the **color** logo (`_lis_pv_logo_color_id`); the B&W upload
  has no consumer yet in either shortcode. Brief doesn't specify where B&W is
  used — flagging in case a print/single-color placement is intended later.

### Known limitations (carried over, unchanged)

Still no shortcode auto-injection into Directorist pages (out of scope for
v1), no front-end submission form, no WooCommerce integration. Ticker
placement (Open Decision #4) is still unresolved — the shortcode exists but
where it actually goes on the live site hasn't been decided.

---

## [0.2.0] — 2026-07-27 — Category-lock enforcement

### What this version adds

Build order step 2: the rule the whole feature depends on — only one `active`
vendor per category at a time — now enforced server-side, not just left to
admin discipline in the UI.

### Added

- `includes/enforcement.php`: `lis_directory_get_active_vendor_for_category()`
  and `lis_directory_get_active_conflict()`. Kept as standalone helpers rather
  than inlined in the meta box save, since the front-end submission form (step
  5) will reuse `lis_directory_get_active_vendor_for_category()` to hide/
  waitlist categories that are already taken.
- The "Vendor Details" save handler (`includes/meta.php`) now checks for a
  conflict whenever the submitted status is `active`. If another vendor in any
  of this vendor's assigned categories is already `active`, the status change
  is **rejected** — the existing status is left untouched — and an admin
  notice on the next page load names the conflicting vendor with a link to
  edit it.

### Technical decisions

- Conflict state is passed across the redirect via a short-lived (45s)
  per-user transient (`lis_pv_conflict_{user_id}`), read once by
  `lis_directory_conflict_notice()` on `admin_notices` and immediately deleted.
  Simpler than hooking `redirect_post_location` to carry a query arg, and works
  the same whether the save came from Publish, Update, or Quick Edit.
- Conflict check runs against **all of a vendor's assigned categories**, since
  the taxonomy UI is the default hierarchical checkbox picker (a vendor isn't
  restricted to exactly one category at the data-model level, even though the
  Preferred Vendor Program's real-world use is one category per vendor).
- Enforcement only fires when the *incoming* status is `active`. Per the
  brief: pending submissions never block a category — only an actual `active`
  vendor does. Setting a vendor to `pending`/`expired`/`rejected` is never
  blocked, including moving an existing active vendor out of `active`, which is
  the intended way to free up a category for someone else.
- Known race condition, accepted for this version: two simultaneous
  wp-admin saves attempting to activate different vendors in the same category
  could both pass the conflict check before either write lands, since there's
  no DB-level lock. Not worth the complexity for an admin-only, low-concurrency
  editing surface; revisit only if the front-end submission form (step 5) ever
  lets an approval action trigger this path at meaningful concurrency.

### Known limitations (carried over, unchanged)

Same as v0.1.0 — no shortcodes, no front-end submission form, no WooCommerce
integration. See the v0.1.0 entry below for full details and open-decision
status.

---

## [0.1.0] — 2026-07-27 — Scaffold: CPT + admin fields

### What this version is

Step 1 of the Preferred Vendor Program build order: the data model and an admin
editing screen only. No enforcement logic, no shortcodes, no front-end submission
form yet — those are v0.2.0+.

### Added

- Custom post type `lis_preferred_vendor` (`includes/cpt.php`). Not public — no
  single/archive templates, admin-managed only. Deliberately its own CPT, not a
  hook into Directorist's `at_biz_dir`, to stay decoupled from Directorist's
  internal slugs/hooks.
- Taxonomy `lis_vendor_category`, hierarchical, mirrored/independent (does not
  read Directorist's `at_biz_dir-category` terms directly). Chosen over reading
  Directorist's taxonomy because it stays resilient if Directorist is ever
  removed or its taxonomy slug changes; trade-off is manual upkeep to keep the
  two lists in sync — revisit if that becomes painful in practice.
- "Vendor Details" meta box (`includes/meta.php`) with all fields from the build
  brief: tagline, link URL, logo (color) upload, logo (B&W) upload, status
  (pending/active/expired/rejected), term start/end dates, WooCommerce
  order/subscription ID. Logo uploads use the WP media library picker
  (`assets/js/admin.js`), restricted to PNG/JPEG in the media frame query (not yet
  server-side validated — see Known limitations).
- Admin list-table columns for category, status, and term end
  (`includes/admin.php`).

### Technical decisions

- All new post meta is registered with `show_in_rest => false`. Nothing here
  needs REST access yet (no front-end submission, no shortcodes); revisit once
  the front-end submission form (build order step 5) needs to read/write meta
  from outside wp-admin.
- Business name uses the CPT's native `post_title` rather than a separate meta
  field.

### Known limitations (by design, deferred to later versions)

- **No category-lock enforcement yet** (build order step 2) — nothing currently
  stops two `active` entries in the same category.
- **No shortcodes yet** (`[lis_preferred_vendor_card]`, `[lis_preferred_vendor_ticker]`
  — steps 3–4).
- **No front-end submission form** (step 5) — vendors are entered by hand in
  wp-admin for now.
- **No WooCommerce integration** (step 6) — blocked on Open Decision #1 (confirm
  WooCommerce Subscriptions is actually installed/licensed) plus Open Decision #2
  (vendor account requirement — **resolved: requires a WordPress account**).
- Logo upload only restricts file type via the media library query argument;
  real server-side mime-type/size validation (called out in the brief as
  important because of SVG XSS risk) isn't built yet since there's no public
  upload surface in this version — needs to land before the front-end
  submission form ships in v_next, since anonymous/logged-in vendor uploads
  will be the actual attack surface.
- Not yet tested on staging or deployed.

### Open decisions status

1. WooCommerce one-time vs. subscription — **still open**, blocks step 6.
2. Vendor WordPress account requirement — **resolved**: requires an account.
3. Category taxonomy source — **resolved**: mirrored/independent taxonomy.
4. Ticker placement — **still open**, needed before step 4 ships to production.
