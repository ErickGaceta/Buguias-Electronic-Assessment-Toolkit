<?php

namespace App\Enums;

enum ObstructionType: string
{
    case ParkedVehicle = 'parked_vehicle';
    case SidewalkVendor = 'sidewalk_vendor';
    case ProtrudingStructure = 'protruding_structure';
    case Signage = 'signage';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ParkedVehicle => 'Illegally parked vehicles',
            self::SidewalkVendor => 'Sidewalk vendors',
            self::ProtrudingStructure => 'Protruding gates/houses',
            self::Signage => 'Indiscriminate signage',
            self::Other => 'Others',
        };
    }
}