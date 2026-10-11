<?php

namespace Tests\Unit;

use App\Models\Client;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClientDisplayTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'two words' => ['Pokhara Dairy Udhyog', 'PD'],
            'legal suffix skipped' => ['Himalayan Pvt. Ltd.', 'H'],
            'leading article skipped' => ['The Everest Steel Co.', 'ES'],
            'lower case' => ['nepal tech', 'NT'],
            'only suffixes' => ['Ltd.', 'L'],
            'unicode' => ['ईशान ट्रेडर्स', 'ईट'],
        ];
    }

    #[DataProvider('names')]
    public function test_initials(string $name, string $expected): void
    {
        $this->assertSame($expected, (new Client(['name' => $name]))->initials());
    }

    public function test_name_is_shown_unless_the_logo_already_contains_it(): void
    {
        $this->assertTrue((new Client(['name' => 'A', 'logo_path' => null]))->showsName());
        $this->assertTrue((new Client(['name' => 'A', 'logo_path' => 'clients/a.png', 'logo_has_name' => false]))->showsName());
        $this->assertFalse((new Client(['name' => 'A', 'logo_path' => 'clients/a.png', 'logo_has_name' => true]))->showsName());
    }
}
