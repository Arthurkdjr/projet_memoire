<?php

namespace App\Services;

use App\Models\Tarif;
use App\Models\Zone;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TarifService
{
    /**
     * Calculer le prix optimal pour un trajet
     */
    public function calculerPrixOptimal(int $zoneDepart, int $zoneArrivee, ?Carbon $date = null, ?Carbon $heure = null): array
    {
        $tarif = Tarif::actifs()
            ->parZones($zoneDepart, $zoneArrivee)
            ->first();

        if (!$tarif) {
            return [
                'success' => false,
                'message' => 'Aucun tarif trouvé pour cette route'
            ];
        }

        $prix = $this->appliquerFacteurs($tarif, $date, $heure);
        
        return [
            'success' => true,
            'prix' => $prix,
            'tarif_base' => $tarif->prix_base,
            'facteurs_appliques' => $this->getFacteursAppliques($tarif, $date, $heure),
            'devise' => $tarif->devise
        ];
    }

    /**
     * Appliquer les facteurs de prix (heure de pointe, nuit, weekend)
     */
    private function appliquerFacteurs(Tarif $tarif, ?Carbon $date, ?Carbon $heure): float
    {
        $prix = $tarif->prix_base;

        // Heure de pointe
        if ($heure && $tarif->prix_heure_pointe) {
            $heureInt = (int) $heure->format('H');
            if (($heureInt >= 7 && $heureInt <= 9) || ($heureInt >= 17 && $heureInt <= 19)) {
                $prix = $tarif->prix_heure_pointe;
            }
        }

        // Prix de nuit
        if ($heure && $tarif->prix_nuit) {
            $heureInt = (int) $heure->format('H');
            if ($heureInt >= 22 || $heureInt <= 6) {
                $prix = $tarif->prix_nuit;
            }
        }

        // Prix weekend
        if ($date && $tarif->prix_weekend) {
            if ($date->isWeekend()) {
                $prix = $tarif->prix_weekend;
            }
        }

        return $prix;
    }

    /**
     * Obtenir les facteurs appliqués
     */
    private function getFacteursAppliques(Tarif $tarif, ?Carbon $date, ?Carbon $heure): array
    {
        $facteurs = [];

        if ($heure && $tarif->prix_heure_pointe) {
            $heureInt = (int) $heure->format('H');
            $facteurs['heure_pointe'] = ($heureInt >= 7 && $heureInt <= 9) || ($heureInt >= 17 && $heureInt <= 19);
        }

        if ($heure && $tarif->prix_nuit) {
            $heureInt = (int) $heure->format('H');
            $facteurs['nuit'] = ($heureInt >= 22 || $heureInt <= 6);
        }

        if ($date && $tarif->prix_weekend) {
            $facteurs['weekend'] = $date->isWeekend();
        }

        return $facteurs;
    }

    /**
     * Obtenir tous les tarifs disponibles pour une zone
     */
    public function getTarifsZone(int $zoneId): Collection
    {
        return Tarif::actifs()
            ->where(function($query) use ($zoneId) {
                $query->where('idZoneDepart', $zoneId)
                      ->orWhere('idZoneArrivee', $zoneId);
            })
            ->with(['zoneDepart', 'zoneArrivee'])
            ->get();
    }

    /**
     * Comparer les tarifs entre différentes routes
     */
    public function comparerTarifs(array $routes, ?Carbon $date = null, ?Carbon $heure = null): array
    {
        $comparaison = [];

        foreach ($routes as $route) {
            $resultat = $this->calculerPrixOptimal(
                $route['zone_depart'],
                $route['zone_arrivee'],
                $date,
                $heure
            );

            if ($resultat['success']) {
                $comparaison[] = [
                    'route' => $route,
                    'prix' => $resultat['prix'],
                    'devise' => $resultat['devise'],
                    'facteurs' => $resultat['facteurs_appliques']
                ];
            }
        }

        // Trier par prix croissant
        usort($comparaison, function($a, $b) {
            return $a['prix'] <=> $b['prix'];
        });

        return $comparaison;
    }

    /**
     * Obtenir les tarifs les plus populaires
     */
    public function getTarifsPopulaires(int $limit = 10): Collection
    {
        // Cette méthode pourrait être étendue pour analyser l'historique des réservations
        return Tarif::actifs()
            ->with(['zoneDepart', 'zoneArrivee'])
            ->limit($limit)
            ->get();
    }

    /**
     * Vérifier si un tarif est valide pour une date donnée
     */
    public function estTarifValide(Tarif $tarif, Carbon $date): bool
    {
        if (!$tarif->actif) {
            return false;
        }

        if ($tarif->date_debut && $date < $tarif->date_debut) {
            return false;
        }

        if ($tarif->date_fin && $date > $tarif->date_fin) {
            return false;
        }

        return true;
    }
}
