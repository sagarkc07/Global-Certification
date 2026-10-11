<?php

namespace Tests\Unit;

use App\Support\SafeUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SafeUrlTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function urls(): array
    {
        return [
            'relative path' => ['/contact', '/contact'],
            'relative with query' => ['/products?category=smart-tvs', '/products?category=smart-tvs'],
            'https' => ['https://example.com', 'https://example.com'],
            'http upper case' => ['HTTP://example.com', 'HTTP://example.com'],
            'trimmed' => ['  /contact  ', '/contact'],
            'javascript' => ['javascript:alert(1)', null],
            'javascript mixed case' => ['JavaScript:alert(1)', null],
            'data uri' => ['data:text/html,hi', null],
            'protocol relative' => ['//evil.example.com', null],
            'backslash' => ['/\\evil.example.com', null],
            'bare domain' => ['example.com', null],
            'empty' => ['', null],
            'null' => [null, null],
        ];
    }

    #[DataProvider('urls')]
    public function test_sanitize(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, SafeUrl::sanitize($input));
    }
}
