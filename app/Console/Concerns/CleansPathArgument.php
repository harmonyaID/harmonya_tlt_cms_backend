<?php

namespace App\Console\Concerns;

trait CleansPathArgument
{
    /**
     * Strips quotes and spaces around a path, e.g. the curly quotes “...” a chat
     * app puts in a pasted command. Multibyte safe. Null when nothing is left.
     */
    protected function cleanPath(?string $path): ?string
    {
        $path = preg_replace('/^[\s"\'“”‘’]+|[\s"\'“”‘’]+$/u', '', (string) $path);

        return $path === '' ? null : $path;
    }
}
