<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Bus;
use App\Models\Trajet;
use App\Models\Compagnie;
use App\Models\Agent;

class AssignTrajetsToChauffeur extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chauffeur:assign-trajets {email} {--count=10 : Nombre de trajets à créer}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assigner des trajets à un chauffeur spécifique';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        $count = (int) $this->option('count');

        // Trouver le chauffeur
        $chauffeur = User::where('email', $email)->where('role', 'chauffeur')->first();

        if (!$chauffeur) {
            $this->error("❌ Chauffeur avec l'email '{$email}' non trouvé.");
            return 1;
        }

        $this->info("✅ Chauffeur trouvé: {$chauffeur->prenom} {$chauffeur->nom} (ID: {$chauffeur->id})");

        // Vérifier ou créer un bus pour le chauffeur
        $bus = Bus::where('idChauffeur', $chauffeur->id)->first();

        if (!$bus) {
            $this->warn("⚠️  Aucun bus assigné au chauffeur. Création d'un bus...");
            
            // Récupérer ou créer une compagnie
            $compagnie = Compagnie::first();
            if (!$compagnie) {
                $compagnie = Compagnie::create([
                    'nom' => 'Sahel Transport',
                    'adresse' => 'N\'Djamena',
                ]);
                $this->info("✅ Compagnie créée: {$compagnie->nom}");
            }

            // Créer un bus
            $bus = Bus::create([
                'immatriculation' => 'TD-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(chr(65 + rand(0, 25)) . chr(65 + rand(0, 25))),
                'capacite' => 50,
                'idChauffeur' => $chauffeur->id,
                'idCompagnie' => $compagnie->idCompagnie,
                'statut' => 'disponible',
                'type_bus' => 'interurbain',
            ]);
            $this->info("✅ Bus créé: {$bus->immatriculation}");
        } else {
            $this->info("✅ Bus existant trouvé: {$bus->immatriculation}");
        }

        // Récupérer la compagnie du bus
        $compagnie = $bus->compagnie;
        if (!$compagnie) {
            $this->error("❌ Aucune compagnie assignée au bus.");
            return 1;
        }

        // Récupérer ou créer un agent pour la compagnie
        $agent = Agent::where('idCompagnie', $compagnie->idCompagnie)->first();
        if (!$agent) {
            $agent = Agent::create([
                'nom' => 'Agent',
                'prenom' => 'Test',
                'email' => 'agent@' . strtolower(str_replace(' ', '', $compagnie->nom)) . '.td',
                'motDePasse' => bcrypt('password'),
                'idCompagnie' => $compagnie->idCompagnie,
            ]);
            $this->info("✅ Agent créé: {$agent->prenom} {$agent->nom}");
        }

        // Villes du Tchad
        $villes = [
            'N\'Djamena', 'Moundou', 'Sarh', 'Abéché', 'Kelo',
            'Koumra', 'Pala', 'Am Timan', 'Bongor', 'Mongo',
            'Doba', 'Ati', 'Lai', 'Oum Hadjer', 'Bitkine'
        ];

        // Créer des trajets
        $trajetsCrees = [];
        $now = now();

        $this->info("\n📅 Création de {$count} trajets...");

        for ($i = 0; $i < $count; $i++) {
            $villeDepart = $villes[array_rand($villes)];
            $villeArrivee = $villes[array_rand($villes)];
            
            // S'assurer que la ville d'arrivée est différente
            while ($villeArrivee === $villeDepart) {
                $villeArrivee = $villes[array_rand($villes)];
            }

            // Date de départ (entre aujourd'hui et 30 jours)
            $dateDepart = $now->copy()->addDays(rand(1, 30));
            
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
                'idCompagnie' => $compagnie->idCompagnie,
                'idBus' => $bus->idBus,
                'prix' => $prix,
                'statut' => 'actif',
                'type_trajet' => $typeTrajet,
                'duree_estimee' => $duree,
                'distance_km' => $distance,
            ]);

            $trajetsCrees[] = $trajet;
            $this->line("  ✓ Trajet #{$trajet->idTrajet}: {$villeDepart} → {$villeArrivee} ({$dateDepart->format('d/m/Y')} à {$heureDepart})");
        }

        $this->info("\n✅ {$count} trajets créés avec succès pour {$chauffeur->prenom} {$chauffeur->nom}!");
        $this->info("📊 Bus: {$bus->immatriculation} | Compagnie: {$compagnie->nom}");
        
        return 0;
    }
}
