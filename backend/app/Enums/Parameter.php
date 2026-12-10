<?php

namespace App\Enums;

enum Parameter: string
{
    case TEMPERATURE = 'temperature';
    case HUMIDITY = 'humidity';
    case LUMINOSITY = 'luminosity';
}
