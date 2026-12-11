<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Language {
    private static $uk = array(
        'UA Login Settings' => 'Налаштування UA Login',
        'UAServer Plugins' => 'UAServer Plugins',
        'UAServer Plugins Dashboard' => 'Плагіни UAServer',
        'Installed UAServer plugins will appear in this section.' => 'У цьому розділі відображатимуться всі встановлені плагіни UAServer.',
        'Open plugin settings from the submenu.' => 'Відкрийте налаштування потрібного плагіна у підменю.',
        'Registration' => 'Реєстрація',
        'Allow new user registration' => 'Дозволити реєстрацію нових користувачів',
        'Google login' => 'Вхід через Google',
        'Enable Google OAuth' => 'Увімкнути Google OAuth',
        'Authorized redirect URI' => 'Дозволена URI переадресації',
        'Copy' => 'Копіювати',
        'Copied' => 'Скопійовано',
        'Add this exact URL to your Google OAuth web application.' => 'Додайте саме цю адресу до вебзастосунку Google OAuth.',
        'The address must match exactly, including HTTPS, www and the absence of a trailing slash.' => 'Адреса має збігатися символ у символ, включно з HTTPS, www і завершальним слешем.',
        'Test Google OAuth' => 'Перевірити Google OAuth',
        'Save the settings before running the test.' => 'Перед перевіркою збережіть налаштування.',
        'Google OAuth test completed successfully.' => 'Google OAuth працює правильно.',
        'Google OAuth test failed.' => 'Перевірка Google OAuth завершилася помилкою.',
        'Google login is not configured.' => 'Вхід через Google не налаштований.',
        'Invalid or expired Google authorization request.' => 'Недійсний або прострочений запит авторизації Google.',
        'Google did not return an access token.' => 'Google не повернув токен доступу.',
        'Google account email could not be verified.' => 'Не вдалося підтвердити електронну адресу облікового запису Google.',
        'Registration is disabled.' => 'Реєстрацію вимкнено.',
        'This email is already linked to another Google account.' => 'Ця електронна адреса вже пов’язана з іншим обліковим записом Google.',
        'After login' => 'Після входу',
        'After logout' => 'Після виходу',
        'Button text' => 'Текст кнопки',
        'Login' => 'Вхід',
        'Log in' => 'Увійти',
        'Logout' => 'Вийти',
        'Profile' => 'Профіль',
        'Account' => 'Обліковий запис',
        'Menu integration' => 'Інтеграція з меню',
        'Automatically add login/account links to selected menu locations' => 'Автоматично додавати вхід або обліковий запис до вибраних областей меню',
        'Menu appearance' => 'У меню відображається один пункт входу. Після входу — підменю з кабінетом, оголошеннями та виходом.',
        'My listings' => 'Мої оголошення',
        'Shortcodes' => 'Шорткоди',
        'button' => 'кнопка',
        'inline form' => 'вбудована форма',
        'UA Login: Google login is enabled, but Client ID or Client Secret is missing.' => 'UA Login: вхід через Google увімкнено, але Client ID або Client Secret не заповнено.',
        'Please wait…' => 'Зачекайте…',
        'Something went wrong. Please try again.' => 'Сталася помилка. Спробуйте ще раз.',
        'Settings' => 'Налаштування',
        'Save changes' => 'Зберегти зміни',
        'General' => 'Основні налаштування',
        'Google OAuth' => 'Google OAuth',
        'Display' => 'Виведення',
        'Compatibility' => 'Сумісність',
        'The interface language is selected automatically: Ukrainian for a Ukrainian site, English for all other site languages.' => 'Мова визначається автоматично: українська для українського сайту, англійська для всіх інших мов.',
        'Login button or user profile block.' => 'Кнопка входу або блок профілю користувача.',
        'Title:' => 'Заголовок:',
        'Register' => 'Реєстрація',
        'Reset password' => 'Відновлення пароля',
        'Continue with Google' => 'Продовжити з Google',
        'or' => 'або',
        'Email or username' => 'Email або ім’я користувача',
        'Password' => 'Пароль',
        'Show password' => 'Показати пароль',
        'Hide password' => 'Приховати пароль',
        'Remember me' => 'Запам’ятати мене',
        'Name' => 'Ім’я',
        'Email' => 'Email',
        'Create account' => 'Створити обліковий запис',
        'Send reset link' => 'Надіслати посилання',
        'Close' => 'Закрити',
        'Security check failed. Refresh the page and try again.' => 'Помилка перевірки безпеки. Оновіть сторінку та повторіть спробу.',
        'Enter your email/username and password.' => 'Введіть email або ім’я користувача та пароль.',
        'Login successful.' => 'Вхід виконано.',
        'Enter a valid email address.' => 'Введіть правильну електронну адресу.',
        'Password must contain at least 8 characters.' => 'Пароль має містити щонайменше 8 символів.',
        'An account with this email already exists.' => 'Обліковий запис із цією електронною адресою вже існує.',
        'Registration completed.' => 'Реєстрацію завершено.',
        'Enter your email or username.' => 'Введіть email або ім’я користувача.',
        'Password reset instructions have been sent to your email.' => 'Інструкції для відновлення пароля надіслано на вашу електронну адресу.',
        'GitHub updates' => 'Оновлення з GitHub',
        'Automatic updates are checked from GitHub Releases.' => 'Автоматичні оновлення перевіряються через GitHub Releases.',
        'Design' => 'Дизайн',
        'Output and help' => 'Виведення та допомога',
        'Output methods' => 'Способи виведення',
        'Site menu' => 'Меню сайта',
        'Add login/account item to selected menus' => 'Додавати пункт входу або профілю до вибраних меню',
        'Floating popup button' => 'Плаваюча кнопка з попапом',
        'Show floating login button' => 'Показувати плаваючу кнопку входу',
        'Bottom right' => 'Внизу праворуч',
        'Bottom left' => 'Внизу ліворуч',
        'Widget' => 'Віджет',
        'Add the UA Login widget in Appearance → Widgets or in the site editor.' => 'Додайте віджет UA Login у Вигляд → Віджети або в редакторі сайта.',
        'Shortcode' => 'Шорткод',
        'Appearance' => 'Оформлення',
        'Primary color' => 'Основний колір',
        'Text color' => 'Колір тексту',
        'Form background' => 'Фон форми',
        'Corner radius' => 'Заокруглення кутів',
        'Form width' => 'Ширина форми',
        'The widget is available in WordPress widgets and compatible page builders.' => 'Віджет доступний у WordPress та сумісних конструкторах сторінок.',
        'Version' => 'Версія',
    );

    public function __construct() {
        add_filter( 'gettext', array( $this, 'translate' ), 20, 3 );
    }

    public static function is_ukrainian() {
        $locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
        return 0 === strpos( strtolower( (string) $locale ), 'uk' );
    }

    public function translate( $translated, $text, $domain ) {
        if ( 'ua-login' !== $domain || ! self::is_ukrainian() ) {
            return $translated;
        }
        if ( $translated !== $text ) { return $translated; }
        return isset( self::$uk[ $text ] ) ? self::$uk[ $text ] : $translated;
    }
}
