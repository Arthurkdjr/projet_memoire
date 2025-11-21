<?php

namespace App\Services\Payment;

use App\Models\Paiement;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentGatewayService
{
    protected array $gateways = [];

    public function __construct()
    {
        $this->gateways = [
            'airtel_money' => AirtelMoneyService::class,
            'moov_money' => MoovMoneyService::class,
            'orange_money' => OrangeMoneyService::class,
            'flutterwave' => FlutterwaveService::class,
        ];
    }

    /**
     * Initier un paiement via une passerelle spécifique
     */
    public function initierPaiement(string $operateur, array $donnees): array
    {
        if (!isset($this->gateways[$operateur])) {
            return [
                'success' => false,
                'error' => 'Passerelle de paiement non supportée'
            ];
        }

        $gatewayClass = $this->gateways[$operateur];
        $gateway = app($gatewayClass);

        // Générer une référence unique si non fournie
        if (!isset($donnees['reference'])) {
            $donnees['reference'] = $this->genererReference();
        }

        $resultat = $gateway->initierPaiement($donnees);

        // Mettre à jour le paiement en base si nécessaire
        if ($resultat['success'] && isset($donnees['paiement_id'])) {
            $this->mettreAJourPaiement($donnees['paiement_id'], [
                'reference' => $resultat['reference'],
                'statut' => 'en_attente',
                'operateur_mobile' => $operateur,
                'numero_telephone' => $donnees['telephone'],
                'donnees_api' => $resultat['data'] ?? null,
            ]);
        }

        return $resultat;
    }

    /**
     * Vérifier le statut d'un paiement
     */
    public function verifierPaiement(string $operateur, string $transactionId): array
    {
        if (!isset($this->gateways[$operateur])) {
            return [
                'success' => false,
                'error' => 'Passerelle de paiement non supportée'
            ];
        }

        $gatewayClass = $this->gateways[$operateur];
        $gateway = app($gatewayClass);

        return $gateway->verifierPaiement($transactionId);
    }

    /**
     * Traiter un webhook de paiement
     */
    public function traiterWebhook(string $operateur, array $donnees): array
    {
        if (!isset($this->gateways[$operateur])) {
            return [
                'success' => false,
                'error' => 'Passerelle de paiement non supportée'
            ];
        }

        $gatewayClass = $this->gateways[$operateur];
        $gateway = app($gatewayClass);

        $resultatWebhook = $gateway->traiterWebhook($donnees);

        // Mettre à jour le paiement en base
        if ($resultatWebhook['reference']) {
            $this->mettreAJourPaiementParReference(
                $resultatWebhook['reference'],
                $this->mapperStatut($operateur, $resultatWebhook['status']),
                $resultatWebhook
            );
        }

        return $resultatWebhook;
    }

    /**
     * Rembourser un paiement
     */
    public function rembourserPaiement(string $operateur, string $transactionId, float $montant = null): array
    {
        if (!isset($this->gateways[$operateur])) {
            return [
                'success' => false,
                'error' => 'Passerelle de paiement non supportée'
            ];
        }

        $gatewayClass = $this->gateways[$operateur];
        $gateway = app($gatewayClass);

        // Vérifier si la passerelle supporte les remboursements
        if (!method_exists($gateway, 'rembourserPaiement')) {
            return [
                'success' => false,
                'error' => 'Remboursement non supporté pour cette passerelle'
            ];
        }

        $resultat = $gateway->rembourserPaiement($transactionId, $montant);

        if ($resultat['success']) {
            // Marquer le paiement comme remboursé
            $paiement = Paiement::where('reference', $resultat['reference'] ?? null)->first();
            if ($paiement) {
                $paiement->update([
                    'est_rembourse' => true,
                    'date_remboursement' => now(),
                    'motif_remboursement' => 'Remboursement via API',
                    'donnees_api' => array_merge($paiement->donnees_api ?? [], [
                        'remboursement' => $resultat
                    ])
                ]);
            }
        }

        return $resultat;
    }

    /**
     * Générer une référence unique pour le paiement
     */
    private function genererReference(): string
    {
        return 'PAY_' . Str::upper(Str::random(12)) . '_' . time();
    }

    /**
     * Mettre à jour un paiement en base
     */
    private function mettreAJourPaiement(int $paiementId, array $donnees): void
    {
        $paiement = Paiement::where('idPaiement', $paiementId)->first();
        if ($paiement) {
            $paiement->update($donnees);
        }
    }

    /**
     * Mettre à jour un paiement par référence
     */
    private function mettreAJourPaiementParReference(string $reference, string $statut, array $donneesApi = []): void
    {
        $paiement = Paiement::where('reference', $reference)->first();
        if ($paiement) {
            $updateData = ['statut' => $statut];

            if (!empty($donneesApi)) {
                $updateData['donnees_api'] = array_merge($paiement->donnees_api ?? [], $donneesApi);
            }

            $paiement->update($updateData);

            Log::info('Paiement mis à jour via webhook', [
                'reference' => $reference,
                'statut' => $statut
            ]);
        }
    }

    /**
     * Mapper le statut de la passerelle vers notre système
     */
    private function mapperStatut(string $operateur, string $statutExterne): string
    {
        $mappings = [
            'airtel_money' => [
                'success' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
            'moov_money' => [
                'success' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
            'orange_money' => [
                'success' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
            'flutterwave' => [
                'successful' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
        ];

        return $mappings[$operateur][strtolower($statutExterne)] ?? 'en_attente';
    }

    /**
     * Obtenir la liste des passerelles disponibles
     */
    public function getPasserellesDisponibles(): array
    {
        return array_keys($this->gateways);
    }

    /**
     * Vérifier si une passerelle est disponible
     */
    public function estPasserelleDisponible(string $operateur): bool
    {
        return isset($this->gateways[$operateur]);
    }
}
