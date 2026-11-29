<?php

namespace App\Enums;

enum PetSize: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';

    public function label(): string
    {
        return __("listings.sizes.{$this->value}");
    }
}
