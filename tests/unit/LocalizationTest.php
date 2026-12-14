<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Guards the shipped Bengali and Hindi catalogues against encoding damage and
 * confirms that untranslated keys fall back to English.
 *
 * @internal
 */
final class LocalizationTest extends CIUnitTestCase
{
    /** @var list<string> */
    private array $corePrefixes = ['nav.', 'action.', 'common.', 'auth.', 'dashboard.'];

    public function testCataloguesAreValidUtf8WithoutReplacementCharacters(): void
    {
        foreach (['bn', 'hi'] as $locale) {
            $path = APPPATH . 'Language/' . $locale . '/DFMS.php';
            $raw  = file_get_contents($path);

            $this->assertIsString($raw, $locale . ' catalogue should be readable.');
            $this->assertTrue(mb_check_encoding($raw, 'UTF-8'), $locale . ' catalogue must be valid UTF-8.');
            $this->assertStringNotContainsString("\u{FFFD}", $raw, $locale . ' catalogue contains replacement characters.');
        }
    }

    public function testCoreKeysAreTranslatedInBothLocales(): void
    {
        $english = $this->catalogue('en');

        foreach (['bn', 'hi'] as $locale) {
            $translated = $this->catalogue($locale);

            foreach ($english as $key => $value) {
                if (! $this->isCoreKey($key)) {
                    continue;
                }

                $this->assertArrayHasKey($key, $translated, "{$locale} is missing {$key}.");
                $this->assertNotSame(
                    $value,
                    $translated[$key],
                    "{$locale} has not translated {$key} (still English).",
                );
                $this->assertNotSame('', trim((string) $translated[$key]), "{$locale} has an empty {$key}.");
            }
        }
    }

    public function testUntranslatedKeysStillFallBackToEnglish(): void
    {
        $english = $this->catalogue('en');

        foreach (['bn', 'hi'] as $locale) {
            $translated = $this->catalogue($locale);

            $this->assertSame($english['sales.invoice_subtitle'], $translated['sales.invoice_subtitle']);
        }
    }

    public function testLanguageServiceSwitchesLocale(): void
    {
        $language = service('language');

        try {
            $language->setLocale('bn');
            $this->assertSame('ড্যাশবোর্ড', lang('DFMS.nav.dashboard'));

            $language->setLocale('hi');
            $this->assertSame('डैशबोर्ड', lang('DFMS.nav.dashboard'));

            $language->setLocale('en');
            $this->assertSame('Dashboard', lang('DFMS.nav.dashboard'));
        } finally {
            $language->setLocale('en');
        }
    }

    /**
     * @return array<string, string>
     */
    private function catalogue(string $locale): array
    {
        /** @var array<string, string> $catalogue */
        $catalogue = require APPPATH . 'Language/' . $locale . '/DFMS.php';

        return $catalogue;
    }

    private function isCoreKey(string $key): bool
    {
        // Currency symbols are intentionally identical across languages.
        if ($key === 'common.currency_symbol') {
            return false;
        }

        foreach ($this->corePrefixes as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return $key === 'app.name';
    }
}
