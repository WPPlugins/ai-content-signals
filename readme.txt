=== AI Content Signals ===
Contributors: fernandot, ayudawp
Tags: robots.txt, ai, cloudflare, seo, crawlers
Requires at least: 5.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Control how AI uses your content — search, AI answers or training — via robots.txt Content Signals, HTTP headers, meta tags and TDMRep.

== Description ==

AI Content Signals lets you declare, in a machine-readable way, how AI systems may use your content: for search indexing, real-time AI answers (RAG), or model training. It started with Cloudflare's Content Signals in robots.txt and now expresses the same preferences across several surfaces, so more crawlers and tools can read them:

* **robots.txt** — Cloudflare Content Signals (search / ai-input / ai-train)
* **HTTP header** — `X-Robots-Tag: noai, noimageai`
* **HTML meta** — robots `noai, noimageai`
* **/.well-known/tdmrep.json** — W3C Text and Data Mining Reservation Protocol
* **EU Directive 2019/790** rights reservation

Everything is opt-in and does not change your robots.txt output unless you enable it.

**The signals you control**

You set three preferences, and AI Content Signals expresses each one in the right format on every surface you enable:

* **search** — allow or deny search indexing and traditional search results (links and short snippets)
* **ai-input** — allow or deny using your content for real-time AI answers (RAG, grounding, AI Overviews)
* **ai-train** — allow or deny using your content to train or fine-tune AI models

These three come from Cloudflare's Content Signals vocabulary, written to your robots.txt. When you deny AI training, the same opt-out is also emitted on any other surface you enable: `noai, noimageai` in an HTML meta tag and an `X-Robots-Tag` header, plus a `tdm-reservation` in your TDMRep manifest. Declaring the same preference in several places means a crawler that ignores one signal may still honor another.

**Key Features**

* Easy-to-use settings page in WordPress admin
* Set global defaults for all crawlers
* Configure specific settings for individual AI bots (GPTBot, ClaudeBot, PerplexityBot, etc.)
* Add custom bot User-Agents
* Supports both physical and virtual robots.txt files
* Option to create physical robots.txt with basic WordPress rules
* Preview generated Content Signals before applying
* Export and import settings as JSON for easy migration between sites
* Optional legal text with EU Directive reference
* Developer-friendly: filter hook to extend the predefined bots list
* Works with existing robots.txt from SEO plugins
* Automatic sitemap detection and inclusion
* Optional extra output surfaces: HTML robots meta tag (noai, noimageai), X-Robots-Tag header, and a W3C TDMRep file at /.well-known/tdmrep.json

**Supported Bots**

The plugin includes predefined settings for 28 major AI crawlers:

* OpenAI GPTBot, OAI-SearchBot, and ChatGPT-User
* Anthropic ClaudeBot, Claude-Web, and anthropic-ai
* Perplexity Bot and Perplexity-User
* Google Extended (Gemini) and GoogleOther
* Amazon Bot
* Apple Extended
* Meta/Facebook Bot and meta-externalagent
* DuckDuckGo DuckAssistBot
* Allen Institute AI2Bot
* Mistral AI
* ByteDance Bytespider
* DeepSeek AI
* xAI Grok
* Huawei Pangu
* Common Crawl, Cohere AI, Diffbot, You.com Bot, and more

**Important Notice**

Content Signals is a declarative standard - it expresses your preferences but does not technically enforce them. AI companies are not legally required to respect these signals, though the plugin includes legal text referencing EU copyright directives.

The IETF AI Preferences (AIPREF) Working Group is currently developing a formal standard based on similar concepts. This plugin implements the current Cloudflare Content Signals specification and will be updated as standards evolve.

This plugin works best when combined with other protection measures like traditional robots.txt rules and server-level bot management.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/ai-content-signals/`, or install through the WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to Settings > AI Content Signals to configure your preferences
4. Save settings to apply Content Signals to your robots.txt

== Frequently Asked Questions ==

= What happens if I have a physical robots.txt file? =

The plugin will detect your physical robots.txt file and append Content Signals to the end of it. Make sure the file is writable (permissions 644 recommended).

= Can the plugin create a robots.txt file if I don't have one? =

Yes! You can enable the option "Create physical robots.txt file if it doesn't exist" in the settings. This will create a basic robots.txt with standard WordPress rules plus your Content Signals.

= What rules are included in the automatically created robots.txt? =

The plugin creates a basic robots.txt with these rules:
* Disallow /wp-admin/ (except admin-ajax.php)
* Disallow /wp-includes/
* Disallow /wp-content/plugins/
* Disallow /wp-content/themes/
* Disallow /wp-content/cache/
* Disallow readme.html and license.txt
* Automatically includes your WordPress sitemap if available

= What if I use an SEO plugin that manages robots.txt? =

No problem! The plugin uses WordPress's robots_txt filter, so it will add Content Signals to the virtual robots.txt generated by your SEO plugin without conflicts.

= Will AI crawlers actually respect these signals? =

Content Signals is a proposed standard and not all AI companies have committed to respecting it. It's a way to express your preferences, but not a guarantee of enforcement. However, major AI companies like OpenAI, Anthropic, and Google have shown interest in respecting such signals.

= Can I use this with Cloudflare? =

Yes! If you use Cloudflare's managed robots.txt, you can still use this plugin. The settings will apply to your WordPress-generated robots.txt.

= What are the default settings? =

By default, all signals are set to "yes" (allowed) for all user-agents. The option to create a physical robots.txt is disabled by default. You can change any of these settings in the settings page.

= How do I remove Content Signals completely? =

Simply uninstall the plugin. The uninstall process will remove all settings and clean up your physical robots.txt if applicable.

= Can I transfer settings between sites? =

Yes! Use the Export button on the settings page to download a JSON file with your full configuration, then use Import on another site to restore it. This includes global settings, individual bot overrides, and custom bots.

= Is Content Signals an official web standard? =

Not yet. Cloudflare published the Content Signals Policy in September 2025 and released it under CC0. The IETF has since created the AI Preferences (AIPREF) Working Group to develop a formal standard based on similar concepts. The plugin implements the current Cloudflare specification and will be updated as standards evolve.

= Can developers extend the bot list programmatically? =

Yes. Use the `ayudawp_acs_predefined_bots` filter to add or remove bots without modifying the plugin. Add this to your theme's `functions.php` or a custom plugin:

    add_filter( 'ayudawp_acs_predefined_bots', function( $bots ) {
        // Add a new bot.
        $bots['MyCustomBot'] = 'My Custom AI Bot';

        // Remove an existing bot.
        unset( $bots['Omgilibot'] );

        return $bots;
    } );

The array key is the User-Agent string used in robots.txt and the value is the label displayed in the settings page.

= Do I need to manually edit my robots.txt file? =

No! The plugin handles everything automatically. Just configure your preferences in the settings page and save.

== Screenshots ==

1. Main settings page with global Content Signals configuration
2. Bot-specific settings for granular control
3. Custom bots section for adding new AI crawlers
4. Live preview of generated robots.txt content
5. Export, import, and restore default settings

== Changelog ==

= 1.3.4 =
Fixes robots.txt groups that could undo a block written by VigIA, Visibility or another plugin for the same crawler, and blocks training for Google-Extended and Applebot-Extended when set to No. Crawlers blocked by Visibility are now left to it.

* Improved: When Visibility is active and blocks AI crawlers in robots.txt, it now takes over those crawlers: AI Content Signals writes no group of its own for any crawler Visibility blocks or names in its own robots.txt lines, and shows them dimmed on the settings page with a notice. Your global signals and every other crawler are still written from here. When Visibility is active with that block turned off, or is not installed, the page recommends it. The ayudawp_acs_defer_to_visibility filter keeps the old behaviour.
* Improved: When the physical robots.txt mode of Visibility is on, Visibility decides whether the file exists: AI Content Signals no longer creates it, dims that option, and keeps its own block inside the file up to date.
* Fix: Every group the plugin writes to robots.txt now ends with an empty Disallow line instead of Allow: /. robots.txt parsers merge the groups written for the same crawler and let Allow win a tie, so that Allow: / undid the Disallow: / that VigIA, Visibility or any other rule wrote to block a crawler, and a Disallow: / written for all crawlers. The plugin declares how your content may be used and no longer opens access to anything.
* Fix: Google-Extended and Applebot-Extended only control whether your content may be used for AI training. When you give them settings of their own and AI training ends up as No for them, their own setting or the global one, their group now gets Disallow: /. Until now it got Allow: /, which those crawlers read as permission to train.
* Fix: The Content Signals block inside a physical robots.txt is now brought up to date when it no longer matches what the plugin generates, for instance after an update like this one, when Visibility starts or stops handling a crawler, or when the block was copied into a file created by another plugin. Until now it only changed when the plugin settings were saved. Only an existing block is refreshed, with the same permissions as saving. On a network the shared file is still only rewritten when a network administrator saves the settings, and the settings page now says when its block is out of date.
* Fix: Removed a check on the search engine visibility setting that never worked with the value WordPress passes, so the Content Signals block was always in the virtual robots.txt anyway. It is now also included when another plugin builds robots.txt passing the raw setting, as Visibility does when it creates a physical file.

= 1.3.3 =
* Improved: The admin JavaScript that builds a custom bot row now escapes every value it writes into the markup, with a dedicated helper for each context: escAttr() for attributes, which encodes quotes, and escHtml() for text. The values come from the plugin own translatable strings, so nothing was exploitable, but a translation containing a double quote would have broken out of the placeholder attribute.
* Fix: On a multisite network, the administrator of any subsite could create or rewrite the physical robots.txt at the root of the install, the single file every site on the network is served from, just by saving the plugin settings. The plugin settings are stored per site, but the file is shared, so a subsite could set the AI policy and the Sitemap line for the whole network, including sites where the plugin was not even active. Writing that file now requires network administrator rights, and the settings page says so instead of failing silently. Each subsite keeps full control of its own virtual robots.txt, and single sites behave exactly as before.
* Fix: Notices raised on the settings page are now displayed. Import and restore errors were registered but never printed, so an invalid import file failed with nothing on screen.

= 1.3.2 =
* Improved: Compatible with WordPress 7.1.
* Improved: Signal values are now validated against the Content Signals vocabulary (yes, no, or not specified) both when settings are saved and when they are written out, so only valid values can reach robots.txt, the HTTP header, the meta tag or the TDMRep manifest.

= 1.3.1 =
* Fix: Removing or regenerating the Content Signals block no longer joins the line before the block with the line after it. When the block sat between blocks written by other plugins, that join could turn a neighbouring comment into part of a directive, so a stray "Disallow: /" ended up applying to the whole site.
* Fix: robots.txt is now always left with a single newline at the end, so the next plugin that appends to it starts on its own line.
* Fix: Uninstalling the plugin no longer leaves an empty robots.txt behind when the file held nothing but the Content Signals block. A web server serves a physical robots.txt even when it is empty, which shadowed the virtual one WordPress generates, so the site quietly lost its core directives and its Sitemap line. The file is now deleted instead.

= 1.3.0 =
* New: Output surfaces beyond robots.txt. Optionally emit a robots meta tag with noai, noimageai in the page head when AI training is blocked.
* New: Optionally send an X-Robots-Tag: noai, noimageai HTTP response header on the front-end.
* New: Optionally serve a W3C TDMRep manifest at /.well-known/tdmrep.json to reserve text and data mining rights.
* Improved: Added a settings-page notice explaining how AI Content Signals and VigIA complement each other.
* Improved: Refreshed the recommended plugins shown in the promotional banner.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/ai-content-signals/trunk/changelog.txt) file

== Upgrade Notice ==

= 1.3.4 =
Fixes robots.txt groups that could undo a block written by VigIA, Visibility or another plugin for the same crawler, and blocks training for Google-Extended and Applebot-Extended when set to No. Crawlers blocked by Visibility are now left to it.

== Support ==

Need private support or custom development?

Do you need one-on-one help, priority troubleshooting, or a custom feature, integration, or tweak built specifically for your site? I offer private support and custom development. Just [contact me](mailto:ai-content-signals@ayudawp.com) and tell me what you need.

Need help or have suggestions?

* [Official website](https://servicios.ayudawp.com)
* [WordPress support forum](https://wordpress.org/support/plugin/ai-content-signals/)
* [YouTube channel](https://www.youtube.com/AyudaWordPressES)
* [Documentation and tutorials](https://ayudawp.com)

Love the plugin? Please leave us a [5-star review](https://wordpress.org/support/plugin/ai-content-signals/reviews/#new-post) and help spread the word!

== About AyudaWP.com ==

We are specialists in WordPress security, SEO, and performance optimization plugins. We create tools that solve real problems for WordPress site owners while maintaining the highest coding standards and accessibility requirements.