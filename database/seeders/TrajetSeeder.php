<?php

namespace Database\Seeders;

use App\Models\Compagnie;
use App\Models\Agent;
use App\Models\Bus;
use App\Models\User;
use App\Models\Trajet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TrajetSeeder extends Seeder
{
    /**
     * Seed des trajets avec des places disponibles
     */
    public function run(): void
    {
        // Créer des compagnies de transport
        $compagnies = [
            [
                'nom' => 'Express Voyages',
                'description' => 'Compagnie de transport express reliant les principales villes du Cameroun',
                'email' => 'contact@express-voyages.cm',
                'telephone' => '+237 6XX XXX XXX',
                'adresse' => 'Gare routière principale, Yaoundé',
                'ville' => 'Yaoundé',
                'pays' => 'Cameroun',
                'site_web' => 'https://express-voyages.cm',
            ],
            [
                'nom' => 'Cameroon Express',
                'description' => 'Transport confortable et sécurisé',
                'email' => 'info@cameroon-express.cm',
                'telephone' => '+237 6XX XXX XXX',
                'adresse' => 'Avenue de la République, Douala',
                'ville' => 'Douala',
                'pays' => 'Cameroun',
                'site_web' => 'https://cameroon-express.cm',
            ],
            [
                'nom' => 'Star Transport',
                'description' => 'Votre partenaire de voyage fiable',
                'email' => 'service@star-transport.cm',
                'telephone' => '+237 6XX XXX XXX',
                'adresse' => 'Boulevard de l\'Indépendance, Bafoussam',
                'ville' => 'Bafoussam',
                'pays' => 'Cameroun',
            ],
        ];

        $compagniesCreated = [];
        foreach ($compagnies as $compagnieData) {
            $compagnie = Compagnie::firstOrCreate(
                ['nom' => $compagnieData['nom']],
                $compagnieData
            );
            $compagniesCreated[] = $compagnie;
        }

        // Créer des agents pour chaque compagnie
        $agents = [];
        foreach ($compagniesCreated as $index => $compagnie) {
            $emailAgent = 'agent' . ($index + 1) . '@' . strtolower(str_replace(' ', '-', $compagnie->nom)) . '.cm';
            $agent = Agent::firstOrCreate(
                ['email' => $emailAgent],
                [
                    'nom' => 'Agent',
                    'prenom' => $compagnie->nom,
                    'email' => $emailAgent,
                    'motDePasse' => Hash::make('password'),
                ]
            );
            $agents[$compagnie->idCompagnie] = $agent;
        }

        // Créer des chauffeurs
        $chauffeurs = [];
        $chauffeursData = [
            ['nom' => 'Kouam', 'prenom' => 'Jean', 'email' => 'jean.kouam@chauffeur.cm'],
            ['nom' => 'Mvondo', 'prenom' => 'Pierre', 'email' => 'pierre.mvondo@chauffeur.cm'],
            ['nom' => 'Tchougang', 'prenom' => 'André', 'email' => 'andre.tchougang@chauffeur.cm'],
            ['nom' => 'Fotso', 'prenom' => 'Marc', 'email' => 'marc.fotso@chauffeur.cm'],
            ['nom' => 'Ngassa', 'prenom' => 'Luc', 'email' => 'luc.ngassa@chauffeur.cm'],
        ];

        foreach ($chauffeursData as $chauffeurData) {
            $chauffeur = User::firstOrCreate(
                ['email' => $chauffeurData['email']],
                [
                    'nom' => $chauffeurData['nom'],
                    'prenom' => $chauffeurData['prenom'],
                    'email' => $chauffeurData['email'],
                    'role' => 'chauffeur',
                    'password' => Hash::make('password'),
                    'telephone' => '+237 6' . rand(10000000, 99999999),
                ]
            );
            $chauffeurs[] = $chauffeur;
        }

        // Créer des bus avec des capacités
        $bus = [];
        $capacites = [30, 40, 50, 60];
        $marques = ['Mercedes', 'Scania', 'Volvo', 'MAN', 'Iveco'];
        $modeles = ['Sprinter', 'Tourismo', 'Setra', 'Travego', 'Luxury'];

        foreach ($compagniesCreated as $index => $compagnie) {
            for ($i = 0; $i < 3; $i++) {
                $busCreated = Bus::firstOrCreate(
                    [
                        'immatriculation' => 'CM-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(chr(65 + rand(0, 25)) . chr(65 + rand(0, 25)))
                    ],
                    [
                        'immatriculation' => 'CM-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(chr(65 + rand(0, 25)) . chr(65 + rand(0, 25))),
                        'capacite' => $capacites[array_rand($capacites)],
                        'idCompagnie' => $compagnie->idCompagnie,
                        'idChauffeur' => $chauffeurs[($index * 3 + $i) % count($chauffeurs)]->id,
                        'statut' => 'disponible',
                        'type_bus' => rand(0, 1) ? 'urbain' : 'interurbain',
                        'marque' => $marques[array_rand($marques)],
                        'modele' => $modeles[array_rand($modeles)],
                        'annee_fabrication' => rand(2018, 2024),
                        'couleur' => ['Blanc', 'Bleu', 'Rouge', 'Vert', 'Jaune'][rand(0, 4)],
                    ]
                );
                $bus[] = $busCreated;
            }
        }

        // Villes du Cameroun
        $villes = [
            'Yaoundé', 'Douala', 'Bafoussam', 'Bamenda', 'Garoua',
            'Maroua', 'Nkongsamba', 'Buea', 'Kribi', 'Limbé',
            'Ebolowa', 'Mbalmayo', 'Sangmélima', 'Bertoua', 'Edea'
        ];

        // Créer des trajets actifs avec dates futures
        $trajets = [];
        $now = now();

        // Générer des trajets pour les 30 prochains jours
        for ($day = 1; $day <= 30; $day++) {
            $dateDepart = $now->copy()->addDays($day);
            
            // 2-3 trajets par jour
            $trajetsParJour = rand(2, 3);
            
            for ($t = 0; $t < $trajetsParJour; $t++) {
                $villeDepart = $villes[array_rand($villes)];
                $villeArrivee = $villes[array_rand($villes)];
                
                // S'assurer que la ville d'arrivée est différente
                while ($villeArrivee === $villeDepart) {
                    $villeArrivee = $villes[array_rand($villes)];
                }

                $busSelectionne = $bus[array_rand($bus)];
                // Charger la relation compagnie si elle n'est pas déjà chargée
                if (!$busSelectionne->relationLoaded('compagnie')) {
                    $busSelectionne->load('compagnie');
                }
                $compagnieBus = $busSelectionne->compagnie;
                $agent = $agents[$compagnieBus->idCompagnie] ?? $agents[array_key_first($agents)];
                
                // Calculer la distance et la durée estimée
                $distance = rand(50, 800);
                $typeTrajet = $distance <= 150 ? 'urbain' : 'interurbain';
                $duree = $typeTrajet === 'urbain' ? rand(60, 180) : rand(180, 480);
                
                // Prix selon la distance
                $prixBase = $typeTrajet === 'urbain' ? 2000 : 5000;
                $prix = $prixBase + ($distance * 10);

                // Heures de départ (6h à 20h)
                $heureDepart = sprintf('%02d:00:00', rand(6, 20));

                $trajet = Trajet::create([
                    'villeDepart' => $villeDepart,
                    'villeArrivee' => $villeArrivee,
                    'dateDepart' => $dateDepart->format('Y-m-d'),
                    'heureDepart' => $heureDepart,
                    'idAgent' => $agent->idAgent,
                    'idCompagnie' => $compagnieBus->idCompagnie,
                    'idBus' => $busSelectionne->idBus,
                    'prix' => $prix,
                    'statut' => 'actif',
                    'type_trajet' => $typeTrajet,
                    'duree_estimee' => $duree,
                    'distance_km' => $distance,
                ]);

                $trajets[] = $trajet;
            }
        }

        $this->command->info('✅ ' . count($compagniesCreated) . ' compagnies créées');
        $this->command->info('✅ ' . count($agents) . ' agents créés');
        $this->command->info('✅ ' . count($chauffeurs) . ' chauffeurs créés');
        $this->command->info('✅ ' . count($bus) . ' bus créés');
        $this->command->info('✅ ' . count($trajets) . ' trajets créés avec places disponibles');
        $this->command->info('');
        $this->command->info('📌 Vous pouvez maintenant réserver des trajets via l\'API :');
        $this->command->info('   GET /api/trajets/disponibles');
    }
}

