<?php

namespace Tests\Unit;

use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TranslationParityTest extends TestCase
{
    public static function localeFiles(): array
    {
        $cases = [];
        foreach (['fr', 'de', 'kr'] as $locale) {
            foreach (['app', 'approval', 'invitation', 'sharing', 'sso', 'help', 'validation'] as $file) {
                $cases["$locale/$file"] = [$locale, $file];
            }
        }

        return $cases;
    }

    #[DataProvider('localeFiles')]
    public function test_translation_file_has_exactly_the_english_keys(string $locale, string $file): void
    {
        $en = $this->keys('en', $file);
        $tr = $this->keys($locale, $file);

        $this->assertSame([], array_values(array_diff($en, $tr)), "lang/{$locale}/{$file}.php is missing keys");
        $this->assertSame([], array_values(array_diff($tr, $en)), "lang/{$locale}/{$file}.php has keys English lacks");
    }

    /** @return list<string> */
    private function keys(string $locale, string $file): array
    {
        $keys = array_keys(Arr::dot(require base_path("lang/{$locale}/{$file}.php")));

        // Laravel's stock validation file ships a placeholder "custom" example; it isn't a real string.
        return array_values(array_filter($keys, fn ($key) => $key !== 'custom' && ! str_starts_with($key, 'custom.')));
    }

    #[DataProvider('localeFiles')]
    public function test_translations_keep_the_same_placeholders_as_english(string $locale, string $file): void
    {
        $en = Arr::dot(require base_path("lang/en/{$file}.php"));
        $tr = Arr::dot(require base_path("lang/{$locale}/{$file}.php"));

        foreach ($en as $key => $english) {
            if (! array_key_exists($key, $tr) || ! is_string($english)) {
                continue;
            }

            preg_match_all('/:[a-z_]+/i', $english, $expected);
            preg_match_all('/:[a-z_]+/i', $tr[$key], $actual);
            sort($expected[0]);
            sort($actual[0]);

            $this->assertSame($expected[0], $actual[0], "{$locale}/{$file}: placeholders differ for '{$key}'");
        }
    }
}
