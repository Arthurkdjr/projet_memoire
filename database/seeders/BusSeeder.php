<?php

namespace Database\Seeders;

use App\Models\Bus;
use App\Models\Compagnie;
use Illuminate\Database\Seeder;

class BusSeeder extends Seeder
{
    /**
     * Créer des bus pour une compagnie spécifique
     */
    public function run(): void
    {
        // Récupérer la compagnie ID 5
        $compagnie = Compagnie::find(5);
        
        if (!$compagnie) {
            $this->command->error('❌ Compagnie ID 5 non trouvée');
            return;
        }
        
        $this->command->info('✅ Compagnie trouvée: ' . $compagnie->nom . ' (ID: ' . $compagnie->idCompagnie . ')');
        
        // Données des bus à créer
        $bus = [
            [
                'immatriculation' => 'CM-' . rand(1000, 9999) . '-' . strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 2)),
                'capacite' => 50,
                'type_bus' => 'interurbain',
                'statut' => 'disponible',
                'marque' => 'Mercedes',
                'modele' => 'Tourismo',
                'annee_fabrication' => 2020,
                'couleur' => 'Blanc',
            ],
            [
                'immatriculation' => 'CM-' . rand(1000, 9999) . '-' . strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 2)),
                'capacite' => 45,
                'type_bus' => 'interurbain',
                'statut' => 'disponible',
                'marque' => 'Scania',
                'modele' => 'Setra',
                'annee_fabrication' => 2021,
                'couleur' => 'Bleu',
            ],
            [
                'immatriculation' => 'CM-' . rand(1000, 9999) . '-' . strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 2)),
                'capacite' => 40,
                'type_bus' => 'interurbain',
                'statut' => 'disponible',
                'marque' => 'Volvo',
                'modele' => 'Luxury',
                'annee_fabrication' => 2019,
                'couleur' => 'Rouge',
            ],
            [
                'immatriculation' => 'CM-' . rand(1000, 9999) . '-' . strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 2)),
                'capacite' => 55,
                'type_bus' => 'interurbain',
                'statut' => 'disponible',
                'marque' => 'MAN',
                'modele' => 'Travego',
                'annee_fabrication' => 2022,
                'couleur' => 'Vert',
            ],
            [
                'immatriculation' => 'CM-' . rand(1000, 9999) . '-' . strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 2)),
                'capacite' => 30,
                'type_bus' => 'urbain',
                'statut' => 'disponible',
                'marque' => 'Iveco',
                'modele' => 'Sprinter',
                'annee_fabrication' => 2021,
                'couleur' => 'Jaune',
            ],
        ];
        
        $busCrees = 0;
        foreach ($bus as $donneesBus) {
            // Vérifier que l'immatriculation n'existe pas déjà
            $existe = Bus::where('immatriculation', $donneesBus['immatriculation'])->exists();
            
            if (!$existe) {
                $donneesBus['idCompagnie'] = $compagnie->idCompagnie;
                $nouveauBus = Bus::create($donneesBus);
                $busCrees++;
                $this->command->info('✅ Bus créé: ' . $nouveauBus->immatriculation . ' - Capacité: ' . $nouveauBus->capacite);
            } else {
                $this->command->warn('⚠️  Bus avec immatriculation ' . $donneesBus['immatriculation'] . ' existe déjà');
            }
        }
        
        $this->command->info('');
        $this->command->info('✅ ' . $busCrees . ' bus créé(s) pour la compagnie ' . $compagnie->nom);
        $this->command->info('📌 Total bus pour cette compagnie: ' . Bus::where('idCompagnie', $compagnie->idCompagnie)->count());
    }
}

