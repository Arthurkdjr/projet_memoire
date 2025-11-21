<?php

namespace App\Services\Payment;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class FlutterwaveService
{
    protected Client $client;
    protected array $config;

    public function __construct()
    {
        $this->config = config('services.flutterwave');
        $this->client = new Client([
            'base_uri' => 'https://api.flutterwave.com/v3/',
            'timeout' => 30,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $this->config['secret_key'],
            ]
        ]);
    }

    /**
     * Initier un paiement Flutterwave
     */
    public function initierPaiement(array $donnees): array
    {
        try {
            $payload = [
                'tx_ref' => $donnees['reference'],
                'amount' => $donnees['montant'],
                'currency' => 'XAF',
                'redirect_url' => route('api.paiements.success'),
                'payment_options' => 'mobilemoney',
                'customer' => [
                    'email' => $donnees['email'] ?? 'user@example.com',
                    'phonenumber' => $this->formatterNumero($donnees['telephone']),
                    'name' => $donnees['nom'] ?? 'Client Transport',
                ],
                'customizations' => [
                    'title' => 'Paiement Transport',
                    'description' => $donnees['description'] ?? 'Paiement de réservation',
                ],
                'meta' => [
                    'reservation_id' => $donnees['reservation_id'] ?? null,
                ]
            ];

            Log::info('Flutterwave - Initiation paiement', [
                'reference' => $donnees['reference'],
                'montant' => $donnees['montant']
            ]);

            $response = $this->client->post('payments', [
                'json' => $payload
            ]);

            $resultat = json_decode($response->getBody()->getContents(), true);

            Log::info('Flutterwave - Paiement initié avec succès', [
                'reference' => $donnees['reference'],
                'payment_link' => $resultat['data']['link'] ?? null
            ]);

            return [
                'success' => true,
                'payment_link' => $resultat['data']['link'] ?? null,
                'transaction_id' => $resultat['data']['id'] ?? null,
                'reference' => $donnees['reference'],
                'data' => $resultat
            ];

        } catch (RequestException $e) {
            Log::error('Flutterwave - Erreur initiation paiement', [
                'reference' => $donnees['reference'],
                'error' => $e->getMessage(),
                'response' => $e->getResponse() ? $e->getResponse()->getBody()->getContents() : null
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'reference' => $donnees['reference']
            ];
        }
    }

    /**
     * Vérifier le statut d'un paiement
     */
    public function verifierPaiement(string $transactionId): array
    {
        try {
            $response = $this->client->get("transactions/{$transactionId}/verify");

            $resultat = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => true,
                'status' => $resultat['data']['status'] ?? 'unknown',
                'transaction_id' => $transactionId,
                'reference' => $resultat['data']['tx_ref'] ?? null,
                'montant' => $resultat['data']['amount'] ?? 0,
                'data' => $resultat
            ];

        } catch (RequestException $e) {
            Log::error('Flutterwave - Erreur vérification paiement', [
                'transaction_id' => $transactionId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'transaction_id' => $transactionId
            ];
        }
    }

    /**
     * Formater le numéro de téléphone
     */
    private function formatterNumero(string $numero): string
    {
        // Nettoyer le numéro
        $numero = preg_replace('/[^0-9]/', '', $numero);

        // Pour le Tchad, s'assurer que le numéro commence par 235
        if (substr($numero, 0, 1) === '0') {
            $numero = '235' . substr($numero, 1);
        } elseif (substr($numero, 0, 3) !== '235') {
            $numero = '235' . $numero;
        }

        return $numero;
    }

    /**
     * Traiter un webhook Flutterwave
     */
    public function traiterWebhook(array $donnees): array
    {
        Log::info('Flutterwave - Webhook reçu', $donnees);

        // Vérifier la signature du webhook
        $signature = $donnees['signature'] ?? '';
        $expectedSignature = hash_hmac('sha256', json_encode($donnees), $this->config['webhook_secret']);

        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Flutterwave - Signature webhook invalide');
            return ['error' => 'Signature invalide'];
        }

        return [
            'transaction_id' => $donnees['data']['id'] ?? null,
            'reference' => $donnees['data']['tx_ref'] ?? null,
            'status' => $donnees['data']['status'] ?? 'unknown',
            'montant' => $donnees['data']['amount'] ?? 0,
            'data' => $donnees
        ];
    }

    /**
     * Rembourser un paiement
     */
    public function rembourserPaiement(string $transactionId, float $montant = null): array
    {
        try {
            $payload = [
                'amount' => $montant,
            ];

            $response = $this->client->post("transactions/{$transactionId}/refund", [
                'json' => $payload
            ]);

            $resultat = json_decode($response->getBody()->getContents(), true);

            Log::info('Flutterwave - Remboursement initié', [
                'transaction_id' => $transactionId,
                'montant' => $montant
            ]);

            return [
                'success' => true,
                'refund_id' => $resultat['data']['id'] ?? null,
                'status' => $resultat['data']['status'] ?? 'pending',
                'data' => $resultat
            ];

        } catch (RequestException $e) {
            Log::error('Flutterwave - Erreur remboursement', [
                'transaction_id' => $transactionId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'transaction_id' => $transactionId
            ];
        }
    }
}
