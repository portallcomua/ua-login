=== UA Login ===
Contributors: portallcomua
Tags: login, registration, google login, oauth, woocommerce
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.3.12
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modern WordPress login, registration, password recovery and native Google OAuth without third-party login plugins.

== Description ==

UA Login provides a responsive login interface for WordPress websites.

* Standard WordPress login
* User registration
* Password recovery
* Native Google OAuth 2.0
* Popup and inline form
* Shortcode and classic widget
* Automatic menu integration
* Ukrainian interface for Ukrainian sites, English for all other languages
* WooCommerce, HivePress, Elementor, Bricks and Gutenberg compatibility
* HivePress authentication pages, forms and modals routed to UA Login

== Installation ==

1. Upload the `ua-login` folder to `/wp-content/plugins/` or install the ZIP from WordPress.
2. Activate UA Login.
3. Open UAServer Plugins -> UA Login.
4. Configure Google OAuth when needed.
5. Add `[ua_login]` or enable automatic menu integration.

== Frequently Asked Questions ==

= What is the Google redirect URI? =

Copy the exact URI shown on the UA Login settings page into the Authorized redirect URIs field of your Google OAuth web application.

= Does the plugin require Nextend Social Login? =

No. Google OAuth is implemented directly through the official Google OAuth endpoints.

== Changelog ==

= 1.3.12 =
* Replace HivePress authentication and account menu entries with the UA Login menu.
* Add automatic login items only to explicitly selected menu locations.
* List HivePress in the plugin compatibility information.

= 1.3.5 =
* Hide HivePress login and registration forms/modals across the frontend.
* Redirect HivePress login and registration routes to UA Login, opening the requested tab.
* Route HivePress authentication links to UA Login while preserving return URLs.

= 1.3.4 =
* Added HivePress login and registration replacement using the UA Login page.
* Connected UA Login and Google registrations to HivePress user lifecycle and verification.
* Preserved return URLs for HivePress-protected pages and modal links.

= 1.3.3 =
* Fixed PRO updater package selection when Free and PRO ZIPs share a release.
* Completed Google OAuth transient cleanup during uninstall.

= 1.3.2 =
* Added UA Project Manager Pay Box integration and PRO license checks.
* Added centralized footer advertising for Free installations.
* Added automatic versioned PRO and WordPress.org Free ZIP release builds.
* Added nonce refresh for cached pages, touch-friendly account menu and safer registration responses.
* Gated custom redirects, floating login button and advanced form styling behind PRO activation.

= 1.3.1 =
* Fixed tab-specific settings saves and preserved values across settings tabs.
* Improved redirect handling for password and Google sign-in.
* Added Google OAuth browser binding and Google subject account matching.
* Added AJAX rate limiting, authenticated AJAX handlers and safer registration responses.
* Improved password validation, registration notifications and accessible modal controls.
* Fixed inline design variables and account menu submenu visibility.

= 1.3.0 =
* Automatic Ukrainian/English interface based on site language.
* Shared UAServer Plugins admin menu.
* Improved frontend and admin design.
* Improved account menu with profile/logout dropdown.
* Added Google OAuth test button.
* Added GitHub Releases automatic updater.
* Added WordPress.org-ready metadata and readme.
