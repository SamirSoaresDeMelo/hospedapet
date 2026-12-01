<?php

namespace App\Enums;

enum PetSpecies: string
{
    case Dog = 'dog';
    case Cat = 'cat';
    case Bird = 'bird';
    case Rabbit = 'rabbit';
    case GuineaPig = 'guinea_pig';
    case Hamster = 'hamster';
    case Turtle = 'turtle';

    public function label(): string
    {
        return __("listings.species.{$this->value}");
    }
}
