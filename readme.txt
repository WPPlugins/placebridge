=== PlaceBridge – Business Listings Sync for Google Places ===
Contributors: weetech, divyaweetech
Tags: business directory, listings, google places, local business, directory
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build a business directory from Google Places data. Link listings to a Place ID, pick the fields you pay for, and keep your own edits safe.

== Description ==

PlaceBridge turns Google Places data into a WordPress business directory: venues, clinics, restaurants, shops, offices, or anything else with a Google listing.

**How it works**

1. Add your Google Places API key.
2. Search Google from the Import screen and import businesses as draft listings, or paste a Place ID into any listing.
3. Publish. Address, phone, website, hours, rating, photos and (optionally) reviews appear on the listing and in the directory grid.

**Built to keep your edits and your bill under control**

* **Per-field overrides**: set each field to Auto (from Google), Custom (your text, never overwritten) or Hidden.
* **You choose what to fetch**: tick only the fields you show. The settings screen shows which Google billing tier your requests fall into.
* **Minimal storage**: only the Place ID is stored permanently. Other Google data stays in a cache you control; coordinates are kept for 30 days at most. Photos are shown from Google with author credits and are never copied into your Media Library.
* **Your content stays yours**: title, description, excerpt, featured image and categories are normal WordPress content.

**Directory features**

* "Listings" post type with your own labels and URL slug (e.g. Venues at /venues/).
* Hierarchical locations (Country › State › City) built automatically from the address.
* Categories.
* "Listings Directory" block and `[placebridge_directory]` shortcode with search, location and category filters.
* "Listing Details" block and `[placebridge_listing]` shortcode.
* Theme-overridable templates: copy any file from `templates/` into `yourtheme/placebridge/`.
* Lightweight: no jQuery on the front end, no external scripts, and CSS only on pages that use it.

**PlaceBridge Pro (coming soon)**

The free plugin is complete and has no time limits, listing limits or locked features. PlaceBridge Pro will be a separate add-on for agencies and larger directories, with:

* Scheduled automatic refresh, with a change log and error alerts
* AI-written descriptions and SEO text for listings, locations and categories
* Ready-made presets with extra fields (Wedding venues, Restaurants, Clinics, Real estate)
* LocalBusiness schema markup and map embeds
* Your own curated reviews alongside Google reviews
* CSV import/export of Place IDs, and WPML/Polylang support
* Priority email support

**Need help setting up?**

[WeeTech Solution](https://www.weetechsolution.com/) can set up your Google Cloud project, API key, budget alerts and directory design for you as a paid service.

== External services ==

This plugin connects to the **Google Places API (New)** (`places.googleapis.com`), operated by Google LLC, to look up business information.

* **When:** when an editor searches or imports places, clicks "Refresh", or saves a listing with a new Place ID. Also when a listing is shown and its cached data has expired (or caching is off).
* **What is sent:** your API key, the Place ID or search text, the list of fields requested, and the optional language and region codes. No visitor data is sent.
* **Images:** photos, and reviewer avatars if you show reviews, load directly from Google servers in the visitor's browser.

Google Maps Platform Terms of Service: https://cloud.google.com/maps-platform/terms
Google Privacy Policy: https://policies.google.com/privacy

Using the Places API requires a Google Cloud project with billing enabled. You are responsible for your API usage, costs, and compliance with Google's terms.

== Installation ==

1. Install and activate the plugin from Plugins › Add New, or upload the zip.
2. Get a Google Places API key (steps below).
3. Go to **Listings › Settings**, paste the key and click **Test connection**. You should see "Connected".
4. Go to **Listings › Import** to search Google and import businesses as drafts, or add a listing and paste a Place ID.
5. Publish the listings, then add the **Listings Directory** block (or `[placebridge_directory]`) to any page.

= Getting a Google Places API key =

1. Sign in to the Google Cloud Console (https://console.cloud.google.com/) and create a project, or pick an existing one.
2. Open **Billing** and link a billing account. Google requires one even when your usage stays within the free monthly allowance.
3. Open **APIs & Services › Library**, search for **Places API (New)** and click **Enable**. The older "Places API" is a different service and will not work.
4. Open **APIs & Services › Credentials**, click **Create credentials › API key** and copy the key.
5. Edit the key and restrict it:
   * **API restrictions:** choose "Restrict key" and tick **Places API (New)** only.
   * **Application restrictions:** choose **IP addresses** and add your web server's IP address. Do not choose "Websites (HTTP referrers)": PlaceBridge calls Google from your server, so referrer-restricted keys are refused.
6. Optional but recommended: in **Billing › Budgets & alerts**, set a monthly budget so you are emailed before costs grow.
7. Paste the key into **Listings › Settings** and click **Test connection**.

To keep the key out of the database, add it to wp-config.php instead: `define( 'PLACEBRIDGE_API_KEY', 'your-key' );`

If Test connection says "Permission denied", check that **Places API (New)** is enabled in the same project as the key, that the key's API restrictions include it, and that billing is active. Changes can take a few minutes to apply.

== Frequently Asked Questions ==

= How much will Google charge me? =

That depends on the fields you enable, how long you cache data, and your traffic. Each listing refresh is one Place Details request, billed at the highest tier among your enabled fields, plus one photo request for each photo shown. Google gives a monthly free allowance per SKU. Check Google's current pricing page and set budget alerts in Google Cloud.

= Will a refresh overwrite my changes? =

No. Fields set to Custom or Hidden are never touched. Your title, content, excerpt and featured image are your own WordPress content.

= Where do I find a Place ID? =

Use the Find button in the listing's Google Place box, the Import screen, or Google's Place ID Finder.

= Can I change the URL from /listings/ to something else? =

Yes, under Settings › Directory › URL slug. Rewrite rules are flushed for you.

= Where can I get support? =

Free support is provided in the [plugin support forum](https://wordpress.org/support/plugin/placebridge/) on WordPress.org. Please include your WordPress version and any error from Listings › Settings › Recent activity. Never post your API key.

Priority support and done-for-you setup will come with PlaceBridge Pro, and are already available directly from [WeeTech Solution](https://www.weetechsolution.com/).

= Is the free version limited? =

No. There are no limits on listings, imports or fields, and no features locked behind a license. PlaceBridge Pro adds extra features on top; it does not unlock anything in this plugin.

= Will my data stay if I upgrade to Pro later? =

Yes. Pro is an add-on that runs alongside this plugin, so your listings, settings and overrides stay as they are.

== Developer notes ==

Filters: `placebridge_fields`, `placebridge_place_data`, `placebridge_listing_view`, `placebridge_directory_query_args`, `placebridge_template_path`, `placebridge_location_parts`, `placebridge_settings_defaults`, `placebridge_sanitize_settings`, `placebridge_post_type_args`, `placebridge_location_taxonomy_args`, `placebridge_category_taxonomy_args`, `placebridge_http_args`.

Actions: `placebridge_loaded`, `placebridge_after_refresh`, `placebridge_listing_details_after`, `placebridge_settings_after`.

== Screenshots ==

1. Settings: choose which Google fields to fetch and see which billing tier your requests fall into.
2. Import: search Google and import businesses as draft listings.
3. All listings, with Google link status, last fetch time and locations.
4. Google Place box: link a Place ID, refresh, and set each field to Auto, Custom or Hidden.
5. A single listing with photos, rating, contact details, opening hours and reviews.
6. The Listings Directory block with search, location and category filters.

== Changelog ==

= 0.1.0 =
* First release.

== Upgrade Notice ==

= 0.1.0 =
First release.
