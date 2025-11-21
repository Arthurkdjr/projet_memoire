<?php

namespace Database\Seeders;

use App\Models\Compagnie;
use App\Models\Agent;
use App\Models\Bus;
use App\Models\User;
use App\Models\Trajet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SeederTchadComplet extends Seeder
{
    /**
     * Créer un circuit complet pour le Tchad :
     * - Nouvelle compagnie
     * - Nouvel agent assigné à cette compagnie
     * - Nouveau chauffeur
     * - Nouveaux bus
     * - Nouveaux trajets
     */
    public function run(): void
    {
        $this->command->info('🚀 Création du circuit complet pour le Tchad...');
        $this->command->info('');

        // 1. Créer une nouvelle compagnie au Tchad
        $compagnie = Compagnie::firstOrCreate(
            ['nom' => 'TransTchad Express'],
            [
                'nom' => 'TransTchad Express',
                'description' => 'Compagnie de transport interurbain reliant les principales villes du Tchad',
                'email' => 'contact@transtchad-express.td',
                'telephone' => '+235 22 XX XX XX',
                'adresse' => 'Gare routière centrale, Avenue Charles de Gaulle',
                'ville' => 'N\'Djamena',
                'pays' => 'Tchad',
                'site_web' => 'https://transtchad-express.td',
            ]
        );

        $this->command->info('✅ Compagnie créée: ' . $compagnie->nom . ' (ID: ' . $compagnie->idCompagnie . ')');

        // 2. Créer un nouvel agent assigné à cette compagnie
        $agent = Agent::firstOrCreate(
            ['email' => 'agent.tchad@transtchad-express.td'],
            [
                'nom' => 'Mahamat',
                'prenom' => 'Oumar',
                'email' => 'agent.tchad@transtchad-express.td',
                'motDePasse' => Hash::make('password123'),
                'idCompagnie' => $compagnie->idCompagnie,
            ]
        );

        // Si l'agent existe déjà mais n'a pas de compagnie, lui assigner
        if (!$agent->idCompagnie || $agent->idCompagnie !== $compagnie->idCompagnie) {
            $agent->idCompagnie = $compagnie->idCompagnie;
            $agent->save();
        }

        $this->command->info('✅ Agent créé: ' . $agent->prenom . ' ' . $agent->nom . ' (ID: ' . $agent->idAgent . ')');
        $this->command->info('   Email: ' . $agent->email);
        $this->command->info('   Mot de passe: password123');

        // 2b. Créer un utilisateur User avec le rôle "agent" pour l'authentification API
        $userAgent = User::firstOrCreate(
            ['email' => $agent->email],
            [
                'nom' => $agent->nom,
                'prenom' => $agent->prenom,
                'email' => $agent->email,
                'password' => Hash::make('password123'),
                'role' => 'agent',
                'telephone' => '+235 22 ' . rand(100000, 999999),
                'adresse' => 'Gare routière centrale, N\'Djamena',
                'genre' => 'M',
            ]
        );

        // S'assurer que l'utilisateur a les mêmes nom/prénom que l'agent
        if ($userAgent->nom !== $agent->nom || $userAgent->prenom !== $agent->prenom) {
            $userAgent->nom = $agent->nom;
            $userAgent->prenom = $agent->prenom;
            $userAgent->save();
        }

        $this->command->info('✅ Utilisateur Agent créé pour authentification (ID User: ' . $userAgent->id . ')');

        // 3. Créer un nouveau chauffeur
        $chauffeur = User::firstOrCreate(
            ['email' => 'chauffeur.tchad@transtchad-express.td'],
            [
                'nom' => 'Abakar',
                'prenom' => 'Ibrahim',
                'email' => 'chauffeur.tchad@transtchad-express.td',
                'role' => 'chauffeur',
                'password' => Hash::make('password123'),
                'telephone' => '+235 66 ' . rand(100000, 999999),
                'adresse' => 'Quartier Moursal, N\'Djamena',
                'genre' => 'M',
            ]
        );

        $this->command->info('✅ Chauffeur créé: ' . $chauffeur->prenom . ' ' . $chauffeur->nom . ' (ID: ' . $chauffeur->id . ')');
        $this->command->info('   Email: ' . $chauffeur->email);
        $this->command->info('   Mot de passe: password123');
        $this->command->info('   Téléphone: ' . $chauffeur->telephone);

        // 4. Créer de nouveaux bus pour cette compagnie
        $busData = [
            [
                'immatriculation' => 'TD-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(chr(65 + rand(0, 25)) . chr(65 + rand(0, 25))),
                'capacite' => 50,
                'type_bus' => 'interurbain',
                'statut' => 'disponible',
                'marque' => 'Mercedes',
                'modele' => 'Tourismo',
                'annee_fabrication' => 2022,
                'couleur' => 'Blanc',
            ],
            [
                'immatriculation' => 'TD-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(chr(65 + rand(0, 25)) . chr(65 + rand(0, 25))),
                'capacite' => 45,
                'type_bus' => 'interurbain',
                'statut' => 'disponible',
                'marque' => 'Scania',
                'modele' => 'Setra',
                'annee_fabrication' => 2021,
                'couleur' => 'Bleu',
            ],
            [
                'immatriculation' => 'TD-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(chr(65 + rand(0, 25)) . chr(65 + rand(0, 25))),
                'capacite' => 40,
                'type_bus' => 'interurbain',
                'statut' => 'disponible',
                'marque' => 'Volvo',
                'modele' => 'Luxury',
                'annee_fabrication' => 2023,
                'couleur' => 'Rouge',
            ],
            [
                'immatriculation' => 'TD-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(chr(65 + rand(0, 25)) . chr(65 + rand(0, 25))),
                'capacite' => 35,
                'type_bus' => 'urbain',
                'statut' => 'disponible',
                'marque' => 'Iveco',
                'modele' => 'Sprinter',
                'annee_fabrication' => 2021,
                'couleur' => 'Jaune',
            ],
        ];

        $busCrees = [];
        foreach ($busData as $donneesBus) {
            // Vérifier que l'immatriculation n'existe pas déjà
            $existe = Bus::where('immatriculation', $donneesBus['immatriculation'])->exists();
            
            if (!$existe) {
                $donneesBus['idCompagnie'] = $compagnie->idCompagnie;
                $donneesBus['idChauffeur'] = $chauffeur->id;
                $nouveauBus = Bus::create($donneesBus);
                $busCrees[] = $nouveauBus;
                $this->command->info('✅ Bus créé: ' . $nouveauBus->immatriculation . ' - Capacité: ' . $nouveauBus->capacite . ' - Type: ' . $nouveauBus->type_bus);
            } else {
                // Si le bus existe déjà, le récupérer
                $busExistant = Bus::where('immatriculation', $donneesBus['immatriculation'])->first();
                if ($busExistant) {
                    $busExistant->idCompagnie = $compagnie->idCompagnie;
                    $busExistant->idChauffeur = $chauffeur->id;
                    $busExistant->save();
                    $busCrees[] = $busExistant;
                    $this->command->warn('⚠️  Bus existant mis à jour: ' . $busExistant->immatriculation);
                }
            }
        }

        if (empty($busCrees)) {
            $this->command->error('❌ Aucun bus créé. Vérifiez les immatriculations.');
            return;
        }

        // 5. Créer de nouveaux trajets dans le contexte du Tchad
        $villesTchad = [
            'N\'Djamena', 'Moundou', 'Sarh', 'Abéché', 'Kelo',
            'Koumra', 'Pala', 'Am Timan', 'Bongor', 'Mongo',
            'Doba', 'Ati', 'Lai', 'Oum Hadjer', 'Bitkine'
        ];

        $trajetsCrees = [];
        $now = now();

        // Générer des trajets pour les 30 prochains jours
        for ($day = 1; $day <= 30; $day++) {
            $dateDepart = $now->copy()->addDays($day);
            
            // 2-4 trajets par jour
            $trajetsParJour = rand(2, 4);
            
            for ($t = 0; $t < $trajetsParJour; $t++) {
                $villeDepart = $villesTchad[array_rand($villesTchad)];
                $villeArrivee = $villesTchad[array_rand($villesTchad)];
                
                // S'assurer que la ville d'arrivée est différente
                while ($villeArrivee === $villeDepart) {
                    $villeArrivee = $villesTchad[array_rand($villesTchad)];
                }

                $busSelectionne = $busCrees[array_rand($busCrees)];
                
                // Calculer la distance et la durée estimée
                $distance = rand(100, 1200); // km
                $typeTrajet = $distance <= 200 ? 'urbain' : 'interurbain';
                $duree = $typeTrajet === 'urbain' ? rand(90, 210) : rand(240, 600);
                
                // Prix selon la distance (en XAF)
                $prixBase = $typeTrajet === 'urbain' ? 3000 : 8000;
                $prix = $prixBase + ($distance * 15);

                // Heures de départ (5h à 21h)
                $heureDepart = sprintf('%02d:00:00', rand(5, 21));

                $trajet = Trajet::create([
                    'villeDepart' => $villeDepart,
                    'villeArrivee' => $villeArrivee,
                    'dateDepart' => $dateDepart->format('Y-m-d'),
                    'heureDepart' => $heureDepart,
                    'idAgent' => $agent->idAgent,
                    'idCompagnie' => $compagnie->idCompagnie,
                    'idBus' => $busSelectionne->idBus,
                    'prix' => $prix,
                    'statut' => 'actif',
                    'type_trajet' => $typeTrajet,
                    'duree_estimee' => $duree,
                    'distance_km' => $distance,
                ]);

                $trajetsCrees[] = $trajet;
            }
        }

        // Résumé
        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════════════');
        $this->command->info('✅ CIRCUIT COMPLET CRÉÉ AVEC SUCCÈS');
        $this->command->info('═══════════════════════════════════════════════════════');
        $this->command->info('');
        $this->command->info('📊 RÉSUMÉ:');
        $this->command->info('   • Compagnie: ' . $compagnie->nom . ' (ID: ' . $compagnie->idCompagnie . ')');
        $this->command->info('   • Agent: ' . $agent->prenom . ' ' . $agent->nom . ' (ID: ' . $agent->idAgent . ')');
        $this->command->info('   • Chauffeur: ' . $chauffeur->prenom . ' ' . $chauffeur->nom . ' (ID: ' . $chauffeur->id . ')');
        $this->command->info('   • Bus créés: ' . count($busCrees));
        $this->command->info('   • Trajets créés: ' . count($trajetsCrees));
        $this->command->info('');
        $this->command->info('🔐 IDENTIFIANTS (pour connexion API /api/login):');
        $this->command->info('   Agent: ' . $agent->email . ' / password123');
        $this->command->info('   Chauffeur: ' . $chauffeur->email . ' / password123');
        $this->command->info('');
        $this->command->info('📝 Note: L\'agent peut se connecter avec son email pour l\'authentification API');
        $this->command->info('');
        $this->command->info('📌 Vous pouvez maintenant tester le circuit complet via l\'API');
        $this->command->info('   GET /api/trajets/disponibles');
        $this->command->info('   GET /api/trajets?compagnie=' . $compagnie->idCompagnie);
    }
}

