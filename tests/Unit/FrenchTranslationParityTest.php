<?php

namespace Tests\Unit;

use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FrenchTranslationParityTest extends TestCase
{
    public static function files(): array
    {
        return [['app'], ['approval'], ['invitation']];
    }

    #[DataProvider('files')]
    public function test_french_file_has_exactly_the_english_keys(string $file): void
    {
        $en = array_keys(Arr::dot(require base_path("lang/en/{$file}.php")));
        $fr = array_keys(Arr::dot(require base_path("lang/fr/{$file}.php")));

        $this->assertSame([], array_values(array_diff($en, $fr)), "lang/fr/{$file}.php is missing keys");
        $this->assertSame([], array_values(array_diff($fr, $en)), "lang/fr/{$file}.php has keys English lacks");
    }

    public function test_french_invitation_mail_strings_are_translated(): void
    {
        app()->setLocale('fr');

        $this->assertNotSame(
            trans('invitation.mail.otp-subject', [], 'en'),
            trans('invitation.mail.otp-subject', [], 'fr'),
        );
    }
}
