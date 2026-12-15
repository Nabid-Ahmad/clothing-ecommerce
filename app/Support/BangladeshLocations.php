<?php

namespace App\Support;

class BangladeshLocations
{
    /**
     * @return array<string, list<string>>
     */
    public static function divisionsWithDistricts(): array
    {
        return [
            'Dhaka' => ['Dhaka', 'Gazipur', 'Narayanganj', 'Tangail', 'Narsingdi', 'Manikganj', 'Munshiganj', 'Faridpur', 'Kishoreganj'],
            'Chattogram' => ['Chattogram', 'Cox\'s Bazar', 'Cumilla', 'Noakhali', 'Feni', 'Brahmanbaria', 'Chandpur', 'Rangamati'],
            'Rajshahi' => ['Rajshahi', 'Bogura', 'Pabna', 'Sirajganj', 'Natore', 'Naogaon', 'Chapainawabganj'],
            'Khulna' => ['Khulna', 'Jashore', 'Satkhira', 'Kushtia', 'Bagerhat', 'Jhenaidah'],
            'Sylhet' => ['Sylhet', 'Moulvibazar', 'Habiganj', 'Sunamganj'],
            'Barishal' => ['Barishal', 'Patuakhali', 'Bhola', 'Pirojpur', 'Jhalokati'],
            'Rangpur' => ['Rangpur', 'Dinajpur', 'Kurigram', 'Gaibandha', 'Nilphamari', 'Thakurgaon'],
            'Mymensingh' => ['Mymensingh', 'Jamalpur', 'Netrokona', 'Sherpur'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function divisions(): array
    {
        return array_keys(self::divisionsWithDistricts());
    }
}
