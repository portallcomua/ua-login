# UA Login

UA Login is a lightweight WordPress authentication plugin with standard login, registration, password recovery and native Google OAuth 2.0 support.

## Features
- Login, registration and password reset
- Google OAuth without third-party plugins
- Responsive popup and inline form
- Shortcodes: `[ua_login]`, `[ua_login display="form"]`
- Classic WordPress widget
- Automatic menu integration
- Ukrainian for Ukrainian sites; English for all other site languages
- Shared **UAServer Plugins** admin menu
- GitHub Releases automatic updates
- WooCommerce, HivePress, Elementor, Bricks and Gutenberg compatibility

## Google setup
1. Open Google Cloud Console.
2. Create/select a project.
3. Configure the OAuth consent screen.
4. Create an OAuth Client ID of type **Web application**.
5. Copy the Authorized redirect URI from **UAServer Plugins → UA Login**.
6. Paste Client ID and Client Secret into UA Login settings.
7. Save and click **Test Google OAuth**.

## Release package
Attach a ZIP named `ua-login-<version>.zip` to every GitHub Release. The ZIP must contain the top-level `ua-login` directory.
