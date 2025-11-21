<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Zone;

class ZoneSeeder extends Seeder
{
    /**
     * Exécuter le seeder.
     */
    public function run(): void
    {
        $zones = [
            [
                'nom' => 'Centre-ville',
                'description' => 'Centre administratif et commercial de N\'Djamena',
                'type_zone' => 'centre_ville',
                'latitude' => 12.1348,
                'longitude' => 15.0557,
                'actif' => true
            ],
            [
                'nom' => 'Quartier Farcha',
                'description' => 'Quartier résidentiel populaire',
                'type_zone' => 'quartier',
                'latitude' => 12.1450,
                'longitude' => 15.0650,
                'actif' => true
            ],
            [
                'nom' => 'Quartier Moursal',
                'description' => 'Quartier commercial et résidentiel',
                'type_zone' => 'quartier',
                'latitude' => 12.1250,
                'longitude' => 15.0450,
                'actif' => true
            ],
            [
                'nom' => 'Quartier Chagoua',
                'description' => 'Quartier résidentiel avec marché',
                'type_zone' => 'quartier',
                'latitude' => 12.1550,
                'longitude' => 15.0750,
                'actif' => true
            ],
            [
                'nom' => 'Quartier Walia',
                'description' => 'Quartier résidentiel moderne',
                'type_zone' => 'quartier',
                'latitude' => 12.1650,
                'longitude' => 15.0850,
                'actif' => true
            ],
            [
                'nom' => 'Aéroport Hassan Djamous',
                'description' => 'Aéroport international de N\'Djamena',
                'type_zone' => 'peripherie',
                'latitude' => 12.1333,
                'longitude' => 15.0333,
                'actif' => true
            ],
            [
                'nom' => 'Gare routière',
                'description' => 'Terminal principal des bus interurbains',
                'type_zone' => 'centre_ville',
                'latitude' => 12.1348,
                'longitude' => 15.0557,
                'actif' => true
            ],
            [
                'nom' => 'Marché central',
                'description' => 'Grand marché de N\'Djamena',
                'type_zone' => 'centre_ville',
                'latitude' => 12.1348,
                'longitude' => 15.0557,
                'actif' => true
            ]
        ];

        foreach ($zones as $zone) {
            Zone::create($zone);
        }
    }
}
