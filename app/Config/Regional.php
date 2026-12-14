<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Languages and currencies offered by the application, in one place.
 *
 * A language needs app/Language/{code}/DFMS.php; strings it does not
 * translate fall back to English. Currencies are limited to ones with two
 * minor-unit decimals, because amounts are stored to two decimals (paise).
 */
class Regional extends BaseConfig
{
    /**
     * code => [native name, English name, text direction]
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const LANGUAGES = [
        'en' => ['English', 'English', 'ltr'],
        'hi' => ['हिन्दी', 'Hindi', 'ltr'],
        'bn' => ['বাংলা', 'Bengali', 'ltr'],
        'mr' => ['मराठी', 'Marathi', 'ltr'],
        'gu' => ['ગુજરાતી', 'Gujarati', 'ltr'],
        'pa' => ['ਪੰਜਾਬੀ', 'Punjabi', 'ltr'],
        'ta' => ['தமிழ்', 'Tamil', 'ltr'],
        'te' => ['తెలుగు', 'Telugu', 'ltr'],
        'kn' => ['ಕನ್ನಡ', 'Kannada', 'ltr'],
        'ml' => ['മലയാളം', 'Malayalam', 'ltr'],
        'ne' => ['नेपाली', 'Nepali', 'ltr'],
        'si' => ['සිංහල', 'Sinhala', 'ltr'],
        'ur' => ['اردو', 'Urdu', 'rtl'],
        'ar' => ['العربية', 'Arabic', 'rtl'],
    ];

    /**
     * code => [symbol (UTF-8, as printed before the amount), name]
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const CURRENCIES = [
        'INR' => ['₹', 'Indian Rupee'],
        'BDT' => ['৳', 'Bangladeshi Taka'],
        'NPR' => ['रू ', 'Nepalese Rupee'],
        'LKR' => ['Rs ', 'Sri Lankan Rupee'],
        'PKR' => ['Rs ', 'Pakistani Rupee'],
        'BTN' => ['Nu. ', 'Bhutanese Ngultrum'],
        'MVR' => ['Rf ', 'Maldivian Rufiyaa'],
        'AFN' => ['؋', 'Afghan Afghani'],
        'USD' => ['$', 'US Dollar'],
        'EUR' => ['€', 'Euro'],
        'GBP' => ['£', 'British Pound'],
        'CHF' => ['CHF ', 'Swiss Franc'],
        'CAD' => ['CA$', 'Canadian Dollar'],
        'AUD' => ['A$', 'Australian Dollar'],
        'NZD' => ['NZ$', 'New Zealand Dollar'],
        'SGD' => ['S$', 'Singapore Dollar'],
        'MYR' => ['RM ', 'Malaysian Ringgit'],
        'THB' => ['฿', 'Thai Baht'],
        'PHP' => ['₱', 'Philippine Peso'],
        'CNY' => ['¥', 'Chinese Yuan'],
        'AED' => ['AED ', 'UAE Dirham'],
        'SAR' => ['SAR ', 'Saudi Riyal'],
        'QAR' => ['QAR ', 'Qatari Riyal'],
        'TRY' => ['₺', 'Turkish Lira'],
        'EGP' => ['E£', 'Egyptian Pound'],
        'ZAR' => ['R ', 'South African Rand'],
        'KES' => ['KSh ', 'Kenyan Shilling'],
        'TZS' => ['TSh ', 'Tanzanian Shilling'],
        'NGN' => ['₦', 'Nigerian Naira'],
        'GHS' => ['GH₵', 'Ghanaian Cedi'],
        'ETB' => ['Br ', 'Ethiopian Birr'],
        'BRL' => ['R$', 'Brazilian Real'],
        'MXN' => ['MX$', 'Mexican Peso'],
    ];

    /**
     * @return list<string>
     */
    public static function languageCodes(): array
    {
        return array_keys(self::LANGUAGES);
    }

    public static function isLanguage(?string $code): bool
    {
        return is_string($code) && isset(self::LANGUAGES[$code]);
    }

    public static function direction(?string $code): string
    {
        return self::LANGUAGES[$code ?? 'en'][2] ?? 'ltr';
    }

    /**
     * @return list<string>
     */
    public static function currencyCodes(): array
    {
        return array_keys(self::CURRENCIES);
    }

    public static function isCurrency(?string $code): bool
    {
        return is_string($code) && isset(self::CURRENCIES[strtoupper($code)]);
    }

    public static function symbol(string $code): string
    {
        $code = strtoupper($code);

        return self::CURRENCIES[$code][0] ?? ($code . ' ');
    }
}
