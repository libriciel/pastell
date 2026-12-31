<?php

declare(strict_types=1);

namespace Pastell\Utilities;

final class FileName
{
    // The client may send a path, including a Windows one
    public static function getBaseName(string $path): string
    {
        $path_parts = \explode('/', \str_replace('\\', '/', $path));
        return \end($path_parts);
    }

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
