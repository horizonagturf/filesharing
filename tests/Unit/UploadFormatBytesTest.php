<?php

namespace Tests\Unit;

use App\Helpers\Upload;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UploadFormatBytesTest extends TestCase
{
    #[DataProvider('englishCases')]
    public function test_formats_decimal_units_in_english(int $bytes, string $expected): void
    {
        $this->assertSame($expected, Upload::formatBytes($bytes, 'en'));
    }

    public static function englishCases(): array
    {
        return [
            'zero' => [0, '0 B'],
            'bytes' => [512, '512 B'],
            'kilobytes' => [1500, '1.5 KB'],
            'small file stays small' => [12_345, '12.3 KB'],
            'megabytes' => [150_000_000, '150.0 MB'],
            'gigabytes' => [2_500_000_000, '2.5 GB'],
            'rounding carries to next unit' => [999_960, '1.0 MB'],
        ];
    }

    public function test_french_uses_octet_units_and_decimal_comma(): void
    {
        $this->assertSame('1,5 Mo', Upload::formatBytes(1_500_000, 'fr'));
        $this->assertSame('512 o', Upload::formatBytes(512, 'fr'));
    }

    public function test_german_uses_decimal_comma_with_byte_units(): void
    {
        $this->assertSame('1,5 MB', Upload::formatBytes(1_500_000, 'de'));
    }

    public function test_defaults_to_the_application_locale(): void
    {
        app()->setLocale('fr');

        $this->assertSame('2,0 Ko', Upload::formatBytes(2000));
    }
}
