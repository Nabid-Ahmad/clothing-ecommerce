<?php

namespace App\Enums;

enum AttributeDisplayType: string
{
    case Select = 'select';
    case ColorSwatch = 'color_swatch';
    case TextButton = 'text_button';

    public function label(): string
    {
        return match ($this) {
            self::Select => 'Dropdown Select',
            self::ColorSwatch => 'Color Swatch',
            self::TextButton => 'Text Button',
        };
    }
}
