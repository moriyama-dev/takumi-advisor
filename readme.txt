=== Takumi Advisor ===
Contributors: yoshiromoriyama
Tags: site audit, checklist, recommendations, security, performance
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Looks at your site and tells you, in plain words, what would make it better and what you gain. Every suggestion can be done for free.

== Description ==

You have a website, and you suspect it could do better. But the reports you find are written for technicians, and half of the advice ends in a price list.

Takumi Advisor looks at your site and names the three things most worth doing next. For each one it says:

* **what it found on your site**, in numbers where there are any: "14 of your 40 pictures have no description";
* **what you gain** by doing it;
* **how to do it**, step by step, or with one click.

[Report a problem or send a request on GitHub](https://github.com/moriyama-dev/takumi-advisor/issues)

= Free means free =

* Everything it suggests can be done without paying.
* When a suggestion needs an account somewhere, it says so.
* This plugin has no paid version and shows nothing on other dashboard screens.
* Where a plugin helps, you get a choice of free ones from WordPress.org. One of them, Takumi Vault, is made by the same author; the screen says so.

= One click, and back =

Six suggestions have a button: letting search engines in, readable page addresses, removing the sample pages, automatic plugin updates, safer rights for new accounts, and closing comments on old posts. Every one of them can be undone. Readable addresses are tested first, and put back at once if your server does not support them.

= See what changed =

Press "Check again" after you have done something. The plugin shows what you have achieved, with the numbers before and after - also for the things you did by hand.

= What it looks at =

* **Keep your site safe:** backups, waiting updates, automatic updates, login protection, unused plugins and themes, number of administrators, rights of new accounts, public error messages
* **Get found:** visibility to search engines, readable addresses, description and picture for sharing, Google Search Console, tagline
* **Be faster:** response time and caching, heavy pictures, PHP version
* **Make a good impression:** https, contact details, picture descriptions, sample pages, privacy policy, site icon, last change
* **Save yourself work:** spam comments, time zone

If a suggestion does not suit you, set it aside and it stays away.

= Not in this version =

* Multisite networks. The plugin refuses to activate on one.
* Checks that run by themselves. It looks when you press the button.

= Privacy =

Nothing about your site is sent to anyone. To measure the response time, your site opens its own home page; no other server is involved. When you click the name of a suggested plugin, WordPress shows its details from WordPress.org, as it does on the "Add Plugins" screen.

== Installation ==

1. In your dashboard, open Plugins > Add Plugin > Upload Plugin and choose the zip file.
2. Activate it.
3. Open "Takumi Advisor" in the menu and press "Look at my site".

== Frequently Asked Questions ==

= Does looking at my site change anything? =

No. Something changes only when you press the button of a suggestion.

= It says I have no backup, but my host makes them. =

A plugin cannot see what your host does. Choose "Set aside".

= It could not open my home page. =

Either your site is closed to visitors, or your server is not able to reach itself. Advice about speed, search results and contact details is left out then; everything else works.

= Is this a security scanner? =

No. It looks for well-known things that make a site safer. It does not search for malware.

= What happens when I delete the plugin? =

Its own data is removed. What you changed with its buttons stays, because those are ordinary WordPress settings.

== Changelog ==

= 0.1.0 =
* First version.
