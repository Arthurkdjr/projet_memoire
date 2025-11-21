<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tarif;
use App\Models\Zone;

class TarifSeeder extends Seeder
{
    /**
     * Exécuter le seeder.
     */
    public function run(): void
    {
        $zones = Zone::all();
        
        // Tarifs urbains (dans N'Djamena)
        $tarifsUrbains = [
            ['centre_ville', 'quartier', 150, 200, 250, 180],
            ['quartier', 'centre_ville', 150, 200, 250, 180],
            ['quartier', 'quartier', 200, 250, 300, 220],
            ['centre_ville', 'peripherie', 300, 350, 400, 350],
            ['peripherie', 'centre_ville', 300, 350, 400, 350]
        ];

        foreach ($tarifsUrbains as $tarif) {
            $zoneDepart = $zones->where('type_zone', $tarif[0])->first();
            $zoneArrivee = $zones->where('type_zone', $tarif[1])->first();
            
            if ($zoneDepart && $zoneArrivee) {
                Tarif::create([
                    'idZoneDepart' => $zoneDepart->idZone,
                    'idZoneArrivee' => $zoneArrivee->idZone,
                    'prix_base' => $tarif[2],
                    'prix_heure_pointe' => $tarif[3],
                    'prix_nuit' => $tarif[4],
                    'prix_weekend' => $tarif[5],
                    'devise' => 'XAF',
                    'actif' => true
                ]);
            }
        }

        // Tarifs interurbains (vers les villes voisines)
        // On met idZoneArrivee à null car la zone d'arrivée n'existe pas dans la table zones
        $tarifsInterurbains = [
            // [nom_ville, prix_base, prix_heure_pointe, prix_nuit, prix_weekend]
            ['Kousséri (Cameroun)', 2500, 3000, 3500, 2800],
            ['Bongor', 3000, 3500, 4000, 3300],
            ['Moundou', 4000, 4500, 5000, 4300],
            ['Sarh', 5000, 5500, 6000, 5300]
        ];

        foreach ($tarifsInterurbains as $tarif) {
            $zoneDepart = $zones->where('nom', 'Centre-ville')->first();
            if ($zoneDepart) {
                Tarif::create([
                    'idZoneDepart' => $zoneDepart->idZone,
                    'idZoneArrivee' => null, // Zone externe non référencée
                    'prix_base' => $tarif[1],
                    'prix_heure_pointe' => $tarif[2],
                    'prix_nuit' => $tarif[3],
                    'prix_weekend' => $tarif[4],
                    'devise' => 'XAF',
                    'actif' => true
                ]);
            }
        }
    }
}
