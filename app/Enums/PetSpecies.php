<?php

namespace App\Enums;

enum PetSpecies: string
{
    case Dog = 'dog';
    case Cat = 'cat';

    public function label(): string
    {
        return __("listings.species.{$this->value}");
    }
}
