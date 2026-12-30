=== EngageMuse Insights ===
Contributors: wpbww
Tags: marketing, ai, audience-analytics, demographics, psychographics
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.12.0
License: GPL-3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

EngageMuse Insights uses AI to analyze each post and builds a profile of its ideal reader, based on dimensions you choose.

== Description ==

**EngageMuse Insights** is a simple way to see who your post will truly speak to. Click **Analyze** and get an **Audience Profile** with up to eight **Audience Dimensions** (e.g., Domain Familiarity, Motivation Orientation, Decision-Making Style). Each dimension yields plain-language **Descriptors**—with confidence rankings—or **indeterminate** when there isn’t a clear signal.

## What you can do
- Analyze a single post while editing, even while unsaved
- Analyze a small batch of posts, with any status, from a clean table view
- Use smart defaults or type your own Audience Dimensions  
- Optionally Add **schema.org** and **JSON** to the page head  
- Run on the **Free plan**, or connect your own model: **OpenAI**, **Google Gemini** or **Anthropic Claude**

## How it works
1. Choose your Audience Dimensions (up to 8).  
2. Click **Analyze**.  
3. Review the Audience Profile and adjust headlines, tone, or CTAs.

## Why it matters
- Aim content at the right readers—before you publish  
- Replace hunches with quick, shareable evidence  
- Reduce wasted impressions by avoiding tone-deaf placements—e.g., exuberant CTAs on somber stories  

Ship smarter posts with a light touch. **Measure resonance, not just reach.**

This plugin is currently in a "public beta" phase. Please report feedback or bugs to [our development team](mailto:dev@engagemuse.com). [Development source](https://gitlab.com/bushnellwebworks/wp-projects/-/tree/main/plugins/engagemuse/engagemuse-insights)

== Frequently Asked Questions ==

= What does "Analyze" do? =

It generates an **Audience Profile** for each post: up to eight **Audience Dimensions** (e.g., Domain Familiarity, Motivation Orientation, Decision-Making Style), each yielding plain-language **Descriptors.** If there isn’t a clear signal, the dimension is marked **indeterminate.**

= What’s the point of “indeterminate”? =

It’s a signal of absence, not a failure. **Indeterminate** means the reader dimension isn’t clearly expressed in the post. Use it as a prompt to revise—add details, cues, or examples—so that dimension becomes legible and can surface as a clear Descriptor next time.

= Do I need an account to use EngageMuse Insights? =

No. You can use the **free, anonymous version** with limited usage. For higher volume and model choice, connect your own OpenAI, Google Gemini or Anthropic Claude API key and analyze content using your provider account.

= What data is sent to third-party models? =

The **title and body text** of the post you choose to analyze, and the names of your selected **Audience Dimensions** and their **preferred descriptors**. As with any request WordPress makes, your site’s address is included in the request’s headers. We don’t send user data, comments, or analytics. Optional exports (schema.org/JSON) are generated locally and aren’t shared with model providers.

= What happens to my data if I deactivate or delete the plugin? =

**Deactivating** keeps everything: your settings, your saved API key and your posts’ profiles are there when you activate it again.

**Deleting** the plugin removes its data: the settings, the saved API key, the analysis log, your Audience Dimensions and Descriptors, and every post’s profile. Your posts aren’t changed. On a multisite network, this applies to every site.

To keep the profiles when you delete the plugin, first add this line to `wp-config.php`:

`define( 'ENGAGEMUSE_KEEP_PROFILES_ON_UNINSTALL', true );`

Your Audience Dimensions, Descriptors, and each post’s profile, explanation and confidence scores then stay in the database, and are used again if you reinstall. The settings, API key and analysis log are still removed.

= Are hooks available? =

Yes. EngageMuse Insights includes developer actions and filters for customizing analysis, configs, exports, and CSV outputs. See the developer docs at [engagemuse.com](https://www.engagemuse.com) for the full reference.

== Screenshots ==

1. Choose or create **Dimensions** to capture segment information inferred from the text.
2. Analyze your post while editing, even if it's unsaved.
3. View and analyze batches of posts. AI also provides meaningful explanations for why Descriptors were chosen.

== External services ==

This plugin connects to an API to communicate with a Large Language Model. It sends the title and content of the posts you analyze, with the names of your selected Audience Dimensions and their preferred descriptors. Depending on configuration, these are the services used:
1. Open AI: [Terms & policies](https://openai.com/policies/)
2. Google Gemini: [Terms](https://ai.google.dev/gemini-api/terms) [Policies](https://ai.google.dev/gemini-api/docs/usage-policies)
3. Anthropic Claude: [Commercial Terms](https://www.anthropic.com/legal/commercial-terms) [Usage Policy](https://www.anthropic.com/legal/aup) [Privacy Policy](https://www.anthropic.com/legal/privacy)
4. If using the Free Tier, requests are sent to a private endpoint at api.busww.com, where they are proxied to an Open AI endpoint. [Terms](https://api.busww.com/terms.html) [Privacy Policy](https://api.busww.com/privacy.html)

== Changelog ==

= 0.12.0 =
* **After updating, check your setup.** Settings from earlier versions aren't carried over: choose your AI provider and enter your API key again on the LLM Config page, and check your Audience Dimensions on the Settings page.
* Suggested descriptors: one click in Settings fills in a starter list of preferred descriptors for most of the suggested dimensions.
* Settings page: each dimension is shown as its own card, with a link to edit it. Text you type is kept when you leave the field, and renaming a dimension no longer creates a duplicate.
* New default dimensions: Domain Familiarity, Motivation Orientation and Decision-Making Style. Product Awareness Level is a new suggestion.
* Free plan: analyzes the first 300 words of a post (was 500), and uses up to 5 preferred descriptors for each dimension.
* Updated model lists for Google Gemini and Anthropic Claude.
* Remove API Key button on the LLM Config page.
* Deactivating the plugin now keeps your settings and API key. Deleting it removes all of its data, unless you choose to keep the profiles (see the FAQ).
* Multisite: each site has its own settings and API key.
* Security: queries from other plugins or themes on this plugin's settings table are blocked.
* Fixed: the Posts page always showed the first page of results.
* Tested with WordPress 7.2.

= 0.11.0 =
* Anthropic Claude: connect your own Anthropic API key and analyze with Claude.
* Updated model lists for OpenAI and Google Gemini, with a recommended model for each provider. Developers can add or remove models with the new `engagemuse_ui_model_dropdown` filter.
* Security: your saved API key is now encrypted with a key unique to your site. **Re-enter your API key after updating.** If it can't be read later (for example, after your site's security keys change), you're asked to enter it again.
* Analysis log: each request to the AI service is recorded (model, tokens, time taken and result) and kept for 14 months. The Dashboard's token totals now count every analysis, including re-analyses.
* Privacy: visitors can no longer read a post's explanation and confidence scores through the REST API. On the Free plan, your own API key is never sent.
* Clear Profile Data also removes the explanation and confidence scores.
* Posts page: the Explanation link is an info button in the profile column, and it appears as soon as a post is first analyzed.
* Dashboard: recent profiles are listed by when each was last analyzed.
* Clearer message when the AI declines to analyze a post.
* Post titles with characters such as "&" show correctly while a post is being analyzed.
* Less work on every database query.

= 0.10.1 =
* Posts page: after a post is analyzed again, its explanation shows the new analysis without reloading the page.
* Explanations saved from now on show characters such as "&" as written. Analysis logs keep their exact values.

= 0.10.0 =
* Preferred descriptors: mark the descriptors you want for each dimension. New ones the AI suggests show in italics as proposed.
* Per-dimension options: analyze with preferred descriptors only, publish preferred descriptors only, and a confidence threshold for publishing.
* The structured data (JSON-LD) and JSON output include only descriptors that pass these rules, and nothing is printed on posts without any.
* CSV export: new Preferred column.
* Audience Dimensions screen: a dimension can't be placed under another one. Moving a descriptor to a dimension that already has the same descriptor merges the two.
* Clearer messages when the AI service is busy or stops its response early.
* Compatibility: dimensions are now stored only in the Audience Dimensions taxonomy, not in the plugin's settings. The taxonomy no longer has public archive pages.

= 0.9.5 =
* Public beta

