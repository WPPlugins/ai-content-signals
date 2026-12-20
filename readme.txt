=== AI Content Signals ===
Contributors: fernandot, ayudawp
Tags: robots.txt, ai, cloudflare, seo, crawlers
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Control how AI uses your content — search, AI answers or training — via robots.txt Content Signals, HTTP headers, meta tags and TDMRep.

== Description ==

AI Content Signals lets you declare, in a machine-readable way, how AI systems may use your content: for search indexing, real-time AI answers (RAG), or model training. It started with Cloudflare's Content Signals in robots.txt and now expresses the same preferences across several surfaces, so more crawlers and tools can read them:

* **robots.txt** — Cloudflare Content Signals (search / ai-input / ai-train)
* **robots.txt** — the shared AI training group (`User-Agent: __usage_ai-training`) that Google and Microsoft have announced they will honor
* **Bing page-level preferences** — `ai-training` and `ai-grounding` in a Bingbot meta tag and `X-Robots-Tag` header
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

Two more surfaces are aimed at specific readers. The shared AI training group in robots.txt turns ai-train=no into the preference Google and Microsoft will read. Bing's page-level preferences carry ai-train=no and ai-input=no, and are how your AI input preference reaches Bing, which does not accept grounding in robots.txt.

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
* Optional extra output surfaces: HTML robots meta tag (noai, noimageai), X-Robots-Tag header, a W3C TDMRep file at /.well-known/tdmrep.json, and an ai.txt file at /ai.txt
* Optional shared AI training group in robots.txt and Bing page-level AI preferences

**Supported Bots**

The plugin includes predefined settings for 31 major AI crawlers:

* OpenAI GPTBot, OAI-SearchBot, and ChatGPT-User
* Anthropic ClaudeBot, Claude-SearchBot, Claude-User, Claude-Web, and anthropic-ai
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
* Cloudflare AI Search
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

= Can I use it together with Visibility? =

Yes. From Visibility 3.5.0 on, each AI usage signal Visibility declares is left to it, so your site states each one once:

* The Content-Signal line and rights text for all crawlers
* The shared AI training group
* noai, noimageai in the robots meta tag and the X-Robots-Tag header
* The Bing AI preferences
* The TDMRep file
* The ai.txt file, once your Visibility version serves it

A value Visibility leaves unset keeps yours, and so do the pieces that depend on it. Groups for single crawlers are still written here. The settings page marks what Visibility takes care of. Turn a signal off in Visibility, or deactivate it, and this plugin writes it again.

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

= What is the shared AI training group? =

A robots.txt group with the user agent `__usage_ai-training`. A Disallow there says you do not want your content used to train AI models.

* Google and Microsoft have announced they will honor it. It comes from an IETF draft.
* Turn it on under "Shared AI training preference". It is only written while AI Train is No.
* Google treats it as a block on Google-Extended, which also covers grounding in Gemini Apps and Vertex AI. The settings page explains how to keep that use.

= What are the Bing AI preferences? =

Two page-level preferences Microsoft reads from a Bingbot meta tag or an `X-Robots-Tag` header:

* `ai-training:disallow`, sent when AI Train is No.
* `ai-grounding:disallow`, sent when AI Input is No. Grounding means using a page to inform AI answers, such as Copilot.

Bing does not accept grounding in robots.txt, so this is how your AI Input preference reaches it. Turn it on under "Bing AI preferences". Bing honors these preferences from 1 February 2027, as it recrawls each page.

= What is the ai.txt file? =

A plain text file at `/ai.txt` that says whether your content may be used to train AI models.

* It follows Spawning's format: `Disallow: /` for all agents when AI Train is No, `Allow: /` when it is Yes.
* An IETF draft uses the same name at `/.well-known/ai.txt`, with another format. This plugin does not serve that one.
* No major AI provider is publicly known to read ai.txt today. It is one more place where your choice is written.
* Turn it on under "ai.txt file". A physical ai.txt file on your server takes precedence.

= I turned on Search for Agents in Cloudflare and nothing gets indexed =

Cloudflare documents that its crawler, Cloudflare-AI-Search, respects Content Signals and does not crawl when search or ai-input is No.

If your global AI Input is No and you want your site in that index, set Search and AI Input to Yes for Cloudflare AI Search in the individual bot settings, and save.

= Do I need to manually edit my robots.txt file? =

No! The plugin handles everything automatically. Just configure your preferences in the settings page and save.

== Screenshots ==

1. Main settings page with global Content Signals configuration
2. Bot-specific settings for granular control
3. Custom bots section for adding new AI crawlers
4. Live preview of generated robots.txt content
5. Export, import, and restore default settings

== Changelog ==

= 1.6.0 =
New optional ai.txt file that follows your AI training choice. For stores, the settings explain that WooCommerce may count noai as noindex, and what AI Input set to No asks of Bing, which honors it from 1 February 2027.

* New: Optional ai.txt file at /ai.txt, off by default, in Spawning's format: Disallow: / for all agents when AI Train is No, Allow: / when it is Yes, and no file while it is unspecified. No major AI provider is publicly known to read it today. While Visibility serves its own ai.txt, this plugin leaves it to Visibility.
* Improved: With WooCommerce active, the noai settings explain that the WooCommerce agent check may count noai and noimageai as noindex, but they only refuse AI training: search engines and shopping agents still get in.
* Improved: With WooCommerce active and the Bing AI preferences on, AI Input explains what No asks of Bing: not to use your pages, product pages included, in AI answers such as Copilot. Pages stay in Bing search results, and Bing honors it from 1 February 2027.
* Improved: The Bing AI preferences setting and its FAQ say that Bing honors them from 1 February 2027, as it recrawls each page.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/ai-content-signals/trunk/changelog.txt) file

== Upgrade Notice ==

= 1.6.0 =
New optional ai.txt file that follows your AI training choice. For stores, the settings explain that WooCommerce may count noai as noindex, and what AI Input set to No asks of Bing, which honors it from 1 February 2027.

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