<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Ajoute des index de performance pour améliorer les temps de réponse des requêtes fréquentes
     */
    public function up(): void
    {
        // Index pour la table reservations
        Schema::table('reservations', function (Blueprint $table) {
            $table->index('idTrajet', 'idx_reservations_idTrajet');
            $table->index('idVoyageur', 'idx_reservations_idVoyageur');
            $table->index('statut', 'idx_reservations_statut');
            $table->index('dateReservation', 'idx_reservations_dateReservation');
            // Index composite pour les requêtes fréquentes (trajets avec statut)
            $table->index(['idTrajet', 'statut'], 'idx_reservations_trajet_statut');
        });

        // Index pour la table trajets
        Schema::table('trajets', function (Blueprint $table) {
            $table->index('dateDepart', 'idx_trajets_dateDepart');
            $table->index('statut', 'idx_trajets_statut');
            $table->index('idBus', 'idx_trajets_idBus');
            $table->index('idCompagnie', 'idx_trajets_idCompagnie');
            // Index composite pour les recherches par villes
            $table->index(['villeDepart', 'villeArrivee'], 'idx_trajets_villes');
            // Index composite pour les trajets disponibles (date + statut)
            $table->index(['dateDepart', 'statut'], 'idx_trajets_date_statut');
        });

        // Index pour la table paiements
        Schema::table('paiements', function (Blueprint $table) {
            $table->index('idReservation', 'idx_paiements_idReservation');
            $table->index('datePaiement', 'idx_paiements_datePaiement');
            // Vérifier si la colonne statut existe avant d'ajouter l'index
            if (Schema::hasColumn('paiements', 'statut')) {
                $table->index('statut', 'idx_paiements_statut');
            }
        });

        // Index pour la table notifications
        Schema::table('notifications', function (Blueprint $table) {
            $table->index('idUtilisateur', 'idx_notifications_idUtilisateur');
            // Vérifier si la colonne statut existe
            if (Schema::hasColumn('notifications', 'statut')) {
                $table->index('statut', 'idx_notifications_statut');
            }
            // Index pour les notifications non lues
            if (Schema::hasColumn('notifications', 'lu')) {
                $table->index('lu', 'idx_notifications_lu');
                $table->index(['idUtilisateur', 'lu'], 'idx_notifications_user_lu');
            }
            // Index pour les notifications par type
            if (Schema::hasColumn('notifications', 'type')) {
                $table->index('type', 'idx_notifications_type');
            }
        });

        // Index pour la table position_buses
        Schema::table('position_buses', function (Blueprint $table) {
            $table->index('bus_id', 'idx_position_buses_bus_id');
            $table->index('created_at', 'idx_position_buses_created_at');
            // Index composite pour récupérer la dernière position d'un bus
            $table->index(['bus_id', 'created_at'], 'idx_position_buses_bus_created');
        });

        // Index pour la table arrets
        Schema::table('arrets', function (Blueprint $table) {
            $table->index('trajet_id', 'idx_arrets_trajet_id');
            $table->index(['trajet_id', 'ordre'], 'idx_arrets_trajet_ordre');
        });

        // Index pour la table incidents
        if (Schema::hasTable('incidents')) {
            Schema::table('incidents', function (Blueprint $table) {
                $table->index('idTrajet', 'idx_incidents_idTrajet');
                if (Schema::hasColumn('incidents', 'idBus')) {
                    $table->index('idBus', 'idx_incidents_idBus');
                }
                if (Schema::hasColumn('incidents', 'statut')) {
                    $table->index('statut', 'idx_incidents_statut');
                }
                if (Schema::hasColumn('incidents', 'type')) {
                    $table->index('type', 'idx_incidents_type');
                }
            });
        }

        // Index pour la table bagages
        if (Schema::hasTable('bagages')) {
            Schema::table('bagages', function (Blueprint $table) {
                $table->index('idReservation', 'idx_bagages_idReservation');
                if (Schema::hasColumn('bagages', 'statut')) {
                    $table->index('statut', 'idx_bagages_statut');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer les index de reservations
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex('idx_reservations_idTrajet');
            $table->dropIndex('idx_reservations_idVoyageur');
            $table->dropIndex('idx_reservations_statut');
            $table->dropIndex('idx_reservations_dateReservation');
            $table->dropIndex('idx_reservations_trajet_statut');
        });

        // Supprimer les index de trajets
        Schema::table('trajets', function (Blueprint $table) {
            $table->dropIndex('idx_trajets_dateDepart');
            $table->dropIndex('idx_trajets_statut');
            $table->dropIndex('idx_trajets_idBus');
            $table->dropIndex('idx_trajets_idCompagnie');
            $table->dropIndex('idx_trajets_villes');
            $table->dropIndex('idx_trajets_date_statut');
        });

        // Supprimer les index de paiements
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropIndex('idx_paiements_idReservation');
            $table->dropIndex('idx_paiements_datePaiement');
            if (Schema::hasColumn('paiements', 'statut')) {
                $table->dropIndex('idx_paiements_statut');
            }
        });

        // Supprimer les index de notifications
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('idx_notifications_idUtilisateur');
            if (Schema::hasColumn('notifications', 'statut')) {
                $table->dropIndex('idx_notifications_statut');
            }
            if (Schema::hasColumn('notifications', 'lu')) {
                $table->dropIndex('idx_notifications_lu');
                $table->dropIndex('idx_notifications_user_lu');
            }
            if (Schema::hasColumn('notifications', 'type')) {
                $table->dropIndex('idx_notifications_type');
            }
        });

        // Supprimer les index de position_buses
        Schema::table('position_buses', function (Blueprint $table) {
            $table->dropIndex('idx_position_buses_bus_id');
            $table->dropIndex('idx_position_buses_created_at');
            $table->dropIndex('idx_position_buses_bus_created');
        });

        // Supprimer les index de arrets
        Schema::table('arrets', function (Blueprint $table) {
            $table->dropIndex('idx_arrets_trajet_id');
            $table->dropIndex('idx_arrets_trajet_ordre');
        });

        // Supprimer les index de incidents
        if (Schema::hasTable('incidents')) {
            Schema::table('incidents', function (Blueprint $table) {
                $table->dropIndex('idx_incidents_idTrajet');
                if (Schema::hasColumn('incidents', 'idBus')) {
                    $table->dropIndex('idx_incidents_idBus');
                }
                if (Schema::hasColumn('incidents', 'statut')) {
                    $table->dropIndex('idx_incidents_statut');
                }
                if (Schema::hasColumn('incidents', 'type')) {
                    $table->dropIndex('idx_incidents_type');
                }
            });
        }

        // Supprimer les index de bagages
        if (Schema::hasTable('bagages')) {
            Schema::table('bagages', function (Blueprint $table) {
                $table->dropIndex('idx_bagages_idReservation');
                if (Schema::hasColumn('bagages', 'statut')) {
                    $table->dropIndex('idx_bagages_statut');
                }
            });
        }
    }
};
