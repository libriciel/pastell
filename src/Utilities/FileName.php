<?php

declare(strict_types=1);

namespace Pastell\Utilities;

final class FileName
{
    public static function isPlainName(string $name): bool
    {
        return $name !== ''
            && $name !== '.'
            && $name !== '..'
            && !\str_contains($name, '/')
            && !\str_contains($name, '\\')
            && !\str_contains($name, "\0");
    }

    public static function isRelativePathInside(string $path): bool
    {
        return $path !== ''
            && !\str_starts_with($path, '/')
            && !\str_contains($path, "\0")
            && !\in_array('..', \explode('/', $path), true);
    }
}
