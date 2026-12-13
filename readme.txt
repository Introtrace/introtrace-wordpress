=== Introtrace ===
Contributors: introtrace
Tags: analytics, ad blocker, google analytics, google tag manager, tracking
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Recover analytics data that ad blockers block. Adds the Introtrace script to the top of your site's head.

== Description ==

Ad blockers and browser privacy tools can stop analytics scripts from loading and stop their measurement requests. Your reports then miss those visitors.

Introtrace serves supported blocked scripts through its proxy and relays supported blocked events to the provider they were meant for. This plugin adds the Introtrace script to your site for you, so you don't have to edit theme files.

Supported tools include Google Analytics 4, Google Tag Manager, Meta Pixel, TikTok Pixel, LinkedIn Insight Tag, Mixpanel, Amplitude, and Segment.

You need an Introtrace account. The free plan has no card requirement.

**What the script does and doesn't do**

* Loads one small script, asynchronously.
* Acts only on analytics and marketing providers it recognizes.
* Keeps one random session ID in the browser's session storage. It does not set cookies.
* Does not read form inputs or page text.
* Does not collect or change consent. Your consent plugin still decides what your tags send.
* Does not change your Google Analytics or Tag Manager setup.

Recovery isn't guaranteed. It depends on the visitor's browser, their filter lists, and the tool involved.

Full details: https://introtrace.net/what-the-script-does

== External services ==

This plugin connects to the Introtrace service. It needs an Introtrace account and your organization ID.

**What it is and when it connects**

On every public page view, the visitor's browser loads the Introtrace script from cdn.introtrace.com, or from your own subdomain if you set one up on a paid plan. When a new visit starts, the script sends Introtrace the random session ID and your organization ID. When a request to a supported analytics provider is blocked in the visitor's browser, the script retries it through Introtrace's proxy, which forwards it to that provider.

**What data is sent**

The session ID and your organization ID, and for retried requests, the same data the original analytics request carried. Each request also shows your site's origin, as browsers send with cross-origin requests. Introtrace processes the visitor's IP address to forward the request. Introtrace does not store raw request payloads or IP addresses in its recovery reporting records.

**Terms and privacy**

* Terms of service: https://introtrace.net/terms-of-service
* Privacy policy: https://introtrace.net/privacy-policy
* Data processing agreement: https://introtrace.net/dpa

You are responsible for having consent where the law requires it, and for describing this in your own privacy policy. The plugin suggests wording under Settings > Privacy.

== Installation ==

1. Upload the plugin and activate it, or install it from the Plugins screen.
2. Go to Settings > Introtrace.
3. Paste your organization ID, or the whole script, from the Introtrace dashboard and save. The ID is read from the script.
4. Visit your site and check the page source. The script appears near the top of the head.

== Frequently Asked Questions ==

= Does the plugin set cookies? =

No. The script stores one random session ID in the browser's session storage, which the browser clears when the tab closes.

= Where do I find my organization ID? =

Open the WordPress tab where your Introtrace dashboard shows the install script, and copy your organization ID from there. It is also inside the script on the HTML snippet tab, so you can paste the whole script into the plugin and it reads the ID for you. You can create a free account at https://introtrace.net/signup.

= Does it work with my cookie banner? =

Your consent plugin and tag setup still decide what your analytics tags send. Introtrace can serve a consent plugin's script if it is blocked, but it does not record or override a visitor's choice.

= Can I use my own domain for the script? =

On a paid plan you can set up a custom subdomain. Create a CNAME record for it and add the domain in your Introtrace dashboard first, then enter its hostname under Recovery domain once it shows as active. This gives requests a first-party hostname. It doesn't guarantee that every blocker will allow them.

= How do I remove it? =

Deactivate and delete the plugin. Your analytics setup is unchanged. Deleting the plugin also removes its saved settings.

== Changelog ==

= 0.1.2 =
* You can paste the whole script from the Introtrace dashboard into the Organization ID field. The ID and any custom domain are read from it.
* The settings text now points to the WordPress tab in the dashboard, where the organization ID has a copy button.
* The Recovery domain field is marked optional and starts empty. Leaving it empty uses the shared domain.

= 0.1.1 =
* The script now opts out of caching and optimization plugins that delay or defer scripts, so it runs at the start of the page.

= 0.1.0 =
* Initial release.

== Upgrade Notice ==

= 0.1.2 =
Makes setup easier: paste the script from your dashboard and the plugin reads your organization ID.

= 0.1.1 =
Stops caching and optimization plugins from delaying the Introtrace script until the visitor interacts with the page.
