<?php

declare(strict_types=1);

namespace Pastell\Tests\Utilities;

use Pastell\Utilities\FileName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FileNameTest extends TestCase
{
    public static function plainNameProvider(): iterable
    {
        yield 'file name' => ['document.pdf', true];
        yield 'dots inside' => ['a..b.pdf', true];
        yield 'empty' => ['', false];
        yield 'current directory' => ['.', false];
        yield 'parent directory' => ['..', false];
        yield 'slash' => ['sub/document.pdf', false];
        yield 'backslash' => ['sub\\document.pdf', false];
        yield 'null byte' => ["document.php\0.pdf", false];
    }

    #[DataProvider('plainNameProvider')]
    public function testIsPlainName(string $name, bool $expected): void
    {
        self::assertSame($expected, FileName::isPlainName($name));
    }

    public static function relativePathInsideProvider(): iterable
    {
        yield 'file name' => ['document.pdf', true];
        yield 'subdirectory' => ['sub/document.pdf', true];
        yield 'dots inside' => ['sub/a..b.pdf', true];
        yield 'empty' => ['', false];
        yield 'absolute' => ['/tmp/document.pdf', false];
        yield 'parent directory' => ['../document.pdf', false];
        yield 'parent directory in the middle' => ['sub/../../document.pdf', false];
        yield 'null byte' => ["document.php\0.pdf", false];
    }

    #[DataProvider('relativePathInsideProvider')]
    public function testIsRelativePathInside(string $path, bool $expected): void
    {
        self::assertSame($expected, FileName::isRelativePathInside($path));
    }
}
