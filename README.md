English | [日本語](README.ja.md)

# Takumi Advisor

**A WordPress plugin that looks at your site and tells you, in plain words, what would make it better and what you gain. Every suggestion can be done for free.**

[Report a problem](https://github.com/moriyama-dev/takumi-advisor/issues/new?labels=bug) · [Send a request](https://github.com/moriyama-dev/takumi-advisor/issues/new?labels=enhancement) · [Issues](https://github.com/moriyama-dev/takumi-advisor/issues)

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)
![WordPress](https://img.shields.io/badge/WordPress-6.7%2B-21759B?style=flat&logo=wordpress&logoColor=white)
![License](https://img.shields.io/badge/License-GPLv2-blue?style=flat)
![Version](https://img.shields.io/badge/version-0.1.0-green?style=flat)

![The three things most worth doing next](docs/screen.png)

---

## Why this exists

WordPress has a Site Health screen, and there are many audit plugins. They are written for people who already know what "autoloaded options" are, and a good part of their advice ends in a price list.

Takumi Advisor is for the person who owns the site and does something else for a living. It names three things worth doing next, and says for each:

- **On your site** — what it found, in numbers where there are any
- **What you gain** — the reason to bother
- **How** — a few steps, or one button

## Rules it follows

| Rule | What it means |
|---|---|
| Free | Everything suggested can be done without paying. If an account is needed, the label says so. |
| No selling | No paid version, no banners, nothing on other dashboard screens. Suggested plugins come with a choice; the one by the same author is marked. |
| Only what it saw | Each suggestion comes from something found on the site. What cannot be judged is left out or worded as a question. |
| Undo | A button exists only where the change can be taken back completely. If somebody changed the setting again since, undo leaves their choice alone. |
| Nothing leaves the site | The plugin contacts no other server. To measure the response time, the site opens its own home page. |

## What it looks at

| Area | Checks |
|---|---|
| Keep your site safe | Backups · waiting updates · automatic updates ⚡ · login protection · unused plugins and themes · number of administrators · rights of new accounts ⚡ · public error messages |
| Get found | Visibility to search engines ⚡ · readable addresses ⚡ · description and picture for sharing · Google Search Console · tagline |
| Be faster | Response time and caching · heavy pictures · PHP version |
| Make a good impression | https · contact details · picture descriptions · sample pages ⚡ · privacy policy · site icon · last change |
| Save yourself work | Spam comments ⚡ · time zone |

⚡ can be done with one click, and undone.

Readable addresses depend on the web server, so the button tries them out: it switches them on, opens a page at its new address, and puts the old ones back if that fails.

## See what changed

"Check again" compares the site with the last look. Things you did, by button or by hand, appear under "What you have achieved" with the numbers before and after, and a small table sets the first look against the last.

## Install

Requires WordPress 6.7 and PHP 7.4 or newer. Multisite networks are not supported yet.

The steps are the same on macOS, Windows and Ubuntu, because everything happens in the browser:

1. [Download the source as a zip](https://github.com/moriyama-dev/takumi-advisor/archive/refs/heads/main.zip).
2. In the WordPress dashboard, open **Plugins → Add Plugin → Upload Plugin**, choose the zip and activate the plugin.
3. Open **Takumi Advisor** in the menu and press **Look at my site**.

To update, do the same with a newer zip and choose "Replace current with uploaded". With shell access to the server, a clone is easier to keep up to date:

```bash
cd wp-content/plugins
git clone https://github.com/moriyama-dev/takumi-advisor.git
# later
git -C takumi-advisor pull
```

## How it is built

| File | Purpose |
|---|---|
| `includes/class-tkadvisor-checks.php` | Collects facts. Reads only, stores no sentences. |
| `includes/class-tkadvisor-page.php` | Reads the public home page the way a visitor gets it, three times, and keeps the middle time. |
| `includes/class-tkadvisor-advice.php` | Turns facts into advice: importance, effort, texts. |
| `includes/class-tkadvisor-options.php` | The free plugins that can be suggested, and the rules for that list. |
| `includes/class-tkadvisor-fixes.php` | The one-click changes and how each is undone. |
| `includes/class-tkadvisor-report.php` | The last look, what was done, what was set aside. |
| `includes/class-tkadvisor-admin.php` | The screen. |

## Development

Everything runs in Docker; nothing is installed on the machine.

```bash
bin/dev-site.sh up      # http://127.0.0.1:18090
bin/dev-site.sh test    # end-to-end tests, each group on a WordPress site of its own
bin/dev-site.sh check   # Plugin Check
bin/dev-site.sh clean   # remove everything again
bin/build.sh            # zip for distribution
```

The tests press the real buttons over HTTP, including a web server without URL rewriting, a site closed to visitors, and settings changed between "do" and "undo". They also check that every suggested plugin is still available on WordPress.org.

## License

[GPL v2 or later](LICENSE)
