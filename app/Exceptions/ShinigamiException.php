<?php

namespace App\Exceptions;

use RuntimeException;

class ShinigamiException extends RuntimeException
{
    public static function unreachable(string $message, ?\Throwable $previous = null): self
    {
        return new self('Sumber komik tidak dapat dihubungi: '.$message, 0, $previous);
    }

    public static function badResponse(string $message): self
    {
        return new self('Sumber komik mengembalikan respons yang tidak valid: '.$message);
    }
}
