<?php

namespace App\Services\Payment;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class MoovMoneyService
{
    protected Client $client;
    protected array $config;

    public function __construct()
    {
        $this->config = config('services.moov_money');
        $this->client = new Client([
            'base_uri' => $this->config['api_url'],
            'timeout' => 30,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Ocp-Apim-Subscription-Key' => $this->config['subscription_key'],
            ]
        ]);
    }

    /**
     * Initier un paiement Moov Money
     */
    public function initierPaiement(array $donnees): array
    {
        try {
            $payload = [
                'amount' => $donnees['montant'],
                'currency' => $this->config['currency'],
                'external_id' => $donnees['reference'],
                'recipient_phone_number' => $this->formatterNumero($donnees['telephone']),
                'description' => $donnees['description'] ?? 'Paiement transport',
                'callback_url' => route('api.paiements.webhook.moov-money'),
            ];

            Log::info('Moov Money - Initiation paiement', [
                'reference' => $donnees['reference'],
                'montant' => $donnees['montant']
            ]);

            $response = $this->client->post('api/v1/payments/request', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->config['api_key'],
                    'Ocp-Apim-Subscription-Key' => $this->config['subscription_key'],
                ],
                'json' => $payload
            ]);

            $resultat = json_decode($response->getBody()->getContents(), true);

            Log::info('Moov Money - Paiement initié avec succès', [
                'reference' => $donnees['reference'],
                'transaction_id' => $resultat['transaction_id'] ?? null
            ]);

            return [
                'success' => true,
                'transaction_id' => $resultat['transaction_id'] ?? null,
                'status' => $resultat['status'] ?? 'pending',
                'reference' => $donnees['reference'],
                'data' => $resultat
            ];

        } catch (RequestException $e) {
            Log::error('Moov Money - Erreur initiation paiement', [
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
            $response = $this->client->get("api/v1/payments/{$transactionId}/status", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->config['api_key'],
                    'Ocp-Apim-Subscription-Key' => $this->config['subscription_key'],
                ]
            ]);

            $resultat = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => true,
                'status' => $resultat['status'] ?? 'unknown',
                'transaction_id' => $transactionId,
                'data' => $resultat
            ];

        } catch (RequestException $e) {
            Log::error('Moov Money - Erreur vérification paiement', [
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
     * Traiter un webhook Moov Money
     */
    public function traiterWebhook(array $donnees): array
    {
        Log::info('Moov Money - Webhook reçu', $donnees);

        return [
            'transaction_id' => $donnees['transaction_id'] ?? null,
            'reference' => $donnees['external_id'] ?? null,
            'status' => $donnees['status'] ?? 'unknown',
            'montant' => $donnees['amount'] ?? 0,
            'data' => $donnees
        ];
    }
}
