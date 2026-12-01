=== Searchsmith ===
Contributors: blazeengineering
Tags: seo, search console, google search, content
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connects your site to Blaze.ai, which improves your content based on how it performs in Google Search.

== Description ==

Searchsmith connects your WordPress site to Blaze.ai. Blaze uses your Google Search Console data to find pages that could perform better in search, and improves them for you. This plugin gives Blaze the access it needs on your site:

* **Search titles and descriptions.** Blaze can read and update the title and description Google shows for each post and page. If you use Yoast SEO or Rank Math, Blaze updates their fields. If you use neither, this plugin stores the title and description itself and adds them to your pages.
* **Safe edits.** Blaze never overwrites your work. If a post changed since Blaze read it, or someone has it open in the editor, Blaze's change is refused and retried later. Every change Blaze makes is labelled in the post's revision history so it can be found and undone.
* **Finding the right post.** Blaze can turn a URL from Search Console into the post or page it belongs to, whatever permalink structure your site uses.
* **Fresh caches.** After Blaze changes a post, the plugin asks common cache plugins and hosts (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround and WP Engine) to clear that post's cache.

The plugin has no settings screen and stores no passwords. Blaze connects through WordPress's built-in Application Passwords, which you approve from your own site and can revoke at any time from your user profile.

= What this plugin adds to your pages =

When no SEO plugin is printing your search titles and descriptions, and only on posts and pages that have a value set, this plugin:

* replaces the page title with the search title;
* adds a `<meta name="description">` tag;
* replaces the canonical link when one is set;
* adds `noindex` to the robots meta tag when it is set.

That happens when no SEO plugin is active, and while Rank Math is active but its setup is not finished (Rank Math adds nothing to your pages until then). In the Rank Math case, the values live in Rank Math's own fields, so Rank Math shows the same titles and descriptions as soon as you finish its setup.

Whenever Yoast SEO, or Rank Math after setup, is adding these tags itself, this plugin adds nothing, so a page never has two titles or descriptions.

= External services =

This plugin works with Blaze (https://blaze.ai), a service that manages your website content using your Google Search Console data. The plugin itself never contacts Blaze or any other service. Instead, Blaze's servers call the routes this plugin adds to your site's REST API, using an Application Password you approved. Through those routes Blaze reads your site's WordPress and plugin versions, your posts and pages and their SEO fields, and the capabilities of the WordPress user you connected; and it updates posts, pages and SEO fields.

Blaze's terms of service: https://www.blaze.ai/terms
Blaze's privacy policy: https://www.blaze.ai/privacy-policy

= Support =

For help with this plugin or with connecting your site to Blaze, visit the Blaze Help Center at https://help.blaze.ai, or post in this plugin's support forum on WordPress.org.

== Frequently Asked Questions ==

= Do I need an SEO plugin? =

No. Without one, this plugin stores and prints your search titles and descriptions itself.

= Does it work with All in One SEO? =

Not yet. The plugin detects All in One SEO and tells Blaze that it cannot change your search titles and descriptions there, so Blaze leaves them alone.

= Does it work with page builders? =

Blaze can change the search title and description of any page. It does not change the content of pages built with Elementor, Divi, WPBakery, Beaver Builder or Bricks, because those builders keep the page layout outside the regular post content.

= How do I disconnect Blaze? =

Disconnect your site in Blaze, which deletes Blaze's Application Password from your site. You can also revoke it yourself under Users → Profile → Application Passwords, and deactivate this plugin.

== Changelog ==

= 0.1.0 =
* First release.
