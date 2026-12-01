=== Searchsmith ===
Contributors: blazeengineering
Tags: seo, search console, google search, content
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connects your site to Blaze.ai, which improves your content based on how it performs in Google Search.

== Description ==

Searchsmith connects your WordPress site to Blaze.ai. Blaze uses your Google Search Console data to find pages that could perform better in search, and improves them for you. This plugin gives Blaze the access it needs on your site:

* **Search titles and descriptions.** Blaze can read and update the title and description Google shows for each post and page. If you use Yoast SEO or Rank Math, Blaze updates their fields. If you use neither, this plugin stores the title and description itself and adds them to your pages.
* **Content edits.** Blaze can make small, exact changes to a post's content: replace a phrase, replace the text of a paragraph, heading or list item, or add new paragraphs, headings and lists after a block. It edits paragraphs, headings and lists, including those inside groups, columns and covers, and leaves everything else exactly as it was: images, embeds, shortcodes, synced patterns, blocks from other plugins, locked templates and posts written in the classic editor. A post whose blocks would not be saved back exactly as they are is never changed.
* **New pages and merges.** Blaze can create a new page as a draft, publish it once it passes Blaze's checks, copy blocks from one post into another, and move a post back to draft. Blaze never deletes a post or moves one to the trash.
* **Redirects.** When Blaze merges two posts, it moves one back to draft and redirects its address to the post that stays. The plugin keeps these redirects itself and applies them only to addresses where WordPress finds nothing, so they never hide a published post and add no work to normal page loads. If Redirection, Yoast SEO Premium or Rank Math already redirects the address, Blaze leaves it alone. These redirects stop working if you deactivate this plugin.
* **Safe edits.** Blaze never overwrites your work. If a post changed since Blaze read it, or someone has it open in the editor, Blaze's change is refused and retried later. Every change Blaze makes is labelled in the post's revision history so it can be found and undone, and Blaze can undo a content change by restoring the revision from before it, one change at a time. A change Blaze sends twice is applied only once.
* **Finding the right post.** Blaze can turn a URL from Search Console into the post or page it belongs to, whatever permalink structure your site uses.
* **Fresh caches.** After Blaze changes a post, the plugin asks common cache plugins and hosts (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround and WP Engine) to clear that post's cache.

The plugin has no settings screen and stores no passwords. Blaze connects through WordPress's built-in Application Passwords, which you approve from your own site and can revoke at any time from your user profile.

= What this plugin adds to your pages =

When no SEO plugin is printing your search titles and descriptions, and only on posts and pages that have a value set, this plugin:

* replaces the page title with the search title;
* adds a `<meta name="description">` tag;
* replaces the canonical link when one is set;
* adds `noindex` to the robots meta tag when it is set.

When a visitor asks for an address where WordPress finds nothing, and Blaze added a redirect for that address when it merged two posts, this plugin sends the visitor to the post that replaced it with a permanent (301) redirect. It does nothing on any other page.

That happens when no SEO plugin is active, and while Rank Math is active but its setup is not finished (Rank Math adds nothing to your pages until then). In the Rank Math case, the values live in Rank Math's own fields, so Rank Math shows the same titles and descriptions as soon as you finish its setup.

Whenever Yoast SEO, or Rank Math after setup, is adding these tags itself, this plugin adds nothing, so a page never has two titles or descriptions.

= External services =

This plugin works with Blaze (https://blaze.ai), a service that manages your website content using your Google Search Console data. The plugin itself never contacts Blaze or any other service. Instead, Blaze's servers call the routes this plugin adds to your site's REST API, using an Application Password you approved. Through those routes Blaze reads your site's WordPress and plugin versions, your posts and pages (including the blocks they are made of) and their SEO fields, and the capabilities of the WordPress user you connected; and it creates draft posts and pages, publishes them or moves them back to draft, updates the titles, content and SEO fields of posts and pages, restores earlier revisions of them, and adds and removes the redirects this plugin keeps.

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

= Does Blaze change posts written in the classic editor? =

Only their title and their search title and description. Blaze edits content only in posts made of blocks, because classic content can't be split into parts that are guaranteed to be saved back exactly as they were.

= How do I disconnect Blaze? =

Disconnect your site in Blaze, which deletes Blaze's Application Password from your site. You can also revoke it yourself under Users → Profile → Application Passwords, and deactivate this plugin. Redirects Blaze added when it merged posts stop working when the plugin is deactivated; if you want to keep them, add them to your redirect plugin first.

== Changelog ==

= 0.3.0 =
* Blaze can create new pages as drafts, publish them, and move a post back to draft. It never deletes a post or moves one to the trash.
* Blaze can copy blocks from one post into another when it merges two posts.
* The plugin keeps its own redirects for merged posts, applied only where WordPress finds nothing at an address. Addresses that Redirection, Yoast SEO Premium or Rank Math already redirect are left alone. These redirects stop working if the plugin is deactivated.

= 0.2.0 =
* Blaze can read a post's blocks and make exact changes to its paragraphs, headings and lists: replace a phrase, replace a block's text, or insert new blocks after a block. Every other block stays exactly as it was.
* Blaze can undo a content change by restoring the revision from before it.
* Every change Blaze sends carries its own key, so a change sent twice is applied only once, and Blaze can ask whether a change was applied.

= 0.1.0 =
* First release.
