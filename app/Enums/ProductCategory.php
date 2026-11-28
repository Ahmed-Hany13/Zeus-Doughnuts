<?php

namespace App\Enums;

enum ProductCategory: string
{
    case Classic = 'classic';
    case Filled = 'filled';
    case Cookies = 'cookies';

    case Boxes = 'boxes';

    public const classic = self::Classic;
    public const filled = self::Filled;
    public const cookies = self::Cookies;

    public const boxes = self::Boxes;

    public const CLASSIC = self::Classic;
    public const FILLED = self::Filled;
    public const COOKIES = self::Cookies;
    public const BOXES = self::Boxes;

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
