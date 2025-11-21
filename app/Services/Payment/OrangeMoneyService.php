<?php

namespace App\Services\Payment;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class OrangeMoneyService
{
    protected Client $client;
    protected array $config;

    public function __construct()
    {
        $this->config = config('services.orange_money');
        $this->client = new Client([
            'base_uri' => $this->config['api_url'],
            'timeout' => 30,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]
        ]);
    }

    /**
     * Initier un paiement Orange Money
     */
    public function initierPaiement(array $donnees): array
    {
        try {
            // Générer un token d'accès
            $token = $this->obtenirTokenAcces();

            $payload = [
                'merchant_key' => $this->config['merchant_key'],
                'currency' => $this->config['currency'],
                'order_id' => $donnees['reference'],
                'amount' => $donnees['montant'],
                'return_url' => route('api.paiements.success'),
                'cancel_url' => route('api.paiements.cancel'),
                'notif_url' => route('api.paiements.webhook.orange-money'),
                'lang' => 'fr',
                'reference' => $donnees['reference'],
                'customer' => [
                    'phone' => $this->formatterNumero($donnees['telephone']),
                    'email' => $donnees['email'] ?? null,
                ]
            ];

            Log::info('Orange Money - Initiation paiement', [
                'reference' => $donnees['reference'],
                'montant' => $donnees['montant']
            ]);

            $response = $this->client->post('api/ecommerce/v1/payments', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'X-Country' => $this->config['country'],
                ],
                'json' => $payload
            ]);

            $resultat = json_decode($response->getBody()->getContents(), true);

            Log::info('Orange Money - Paiement initié avec succès', [
                'reference' => $donnees['reference'],
                'payment_url' => $resultat['payment_url'] ?? null
            ]);

            return [
                'success' => true,
                'payment_url' => $resultat['payment_url'] ?? null,
                'transaction_id' => $resultat['transaction_id'] ?? null,
                'status' => $resultat['status'] ?? 'pending',
                'reference' => $donnees['reference'],
                'data' => $resultat
            ];

        } catch (RequestException $e) {
            Log::error('Orange Money - Erreur initiation paiement', [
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
            $token = $this->obtenirTokenAcces();

            $response = $this->client->get("api/ecommerce/v1/payments/{$transactionId}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'X-Country' => $this->config['country'],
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
            Log::error('Orange Money - Erreur vérification paiement', [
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
     * Obtenir un token d'accès OAuth2
     */
    private function obtenirTokenAcces(): string
    {
        try {
            $response = $this->client->post('oauth/v3/token', [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode(
                        $this->config['merchant_key'] . ':' . $this->config['merchant_secret']
                    ),
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                'form_params' => [
                    'grant_type' => 'client_credentials'
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return $data['access_token'];

        } catch (RequestException $e) {
            Log::error('Orange Money - Erreur obtention token', [
                'error' => $e->getMessage()
            ]);
            throw $e;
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
     * Traiter un webhook Orange Money
     */
    public function traiterWebhook(array $donnees): array
    {
        Log::info('Orange Money - Webhook reçu', $donnees);

        return [
            'transaction_id' => $donnees['transaction_id'] ?? null,
            'reference' => $donnees['order_id'] ?? null,
            'status' => $donnees['status'] ?? 'unknown',
            'montant' => $donnees['amount'] ?? 0,
            'data' => $donnees
        ];
    }
}
