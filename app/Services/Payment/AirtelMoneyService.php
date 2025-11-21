<?php

namespace App\Services\Payment;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class AirtelMoneyService
{
    protected Client $client;
    protected array $config;

    public function __construct()
    {
        $this->config = config('services.airtel_money');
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
     * Initier un paiement Airtel Money
     */
    public function initierPaiement(array $donnees): array
    {
        try {
            // Générer un token d'accès si nécessaire
            $token = $this->obtenirTokenAcces();

            $payload = [
                'reference' => $donnees['reference'],
                'subscriber' => [
                    'country' => $this->config['country'],
                    'currency' => $this->config['currency'],
                    'msisdn' => $this->formatterNumero($donnees['telephone'])
                ],
                'transaction' => [
                    'amount' => $donnees['montant'],
                    'country' => $this->config['country'],
                    'currency' => $this->config['currency'],
                    'id' => $donnees['reference']
                ]
            ];

            Log::info('Airtel Money - Initiation paiement', [
                'reference' => $donnees['reference'],
                'montant' => $donnees['montant']
            ]);

            $response = $this->client->post('merchant/v1/payments/', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'X-Country' => $this->config['country'],
                    'X-Currency' => $this->config['currency'],
                ],
                'json' => $payload
            ]);

            $resultat = json_decode($response->getBody()->getContents(), true);

            Log::info('Airtel Money - Paiement initié avec succès', [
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
            Log::error('Airtel Money - Erreur initiation paiement', [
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

            $response = $this->client->get("merchant/v1/payments/{$transactionId}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'X-Country' => $this->config['country'],
                    'X-Currency' => $this->config['currency'],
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
            Log::error('Airtel Money - Erreur vérification paiement', [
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
            $response = $this->client->post('auth/oauth2/token', [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode(
                        $this->config['client_id'] . ':' . $this->config['client_secret']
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
            Log::error('Airtel Money - Erreur obtention token', [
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
     * Traiter un webhook Airtel Money
     */
    public function traiterWebhook(array $donnees): array
    {
        Log::info('Airtel Money - Webhook reçu', $donnees);

        // Vérifier la signature si disponible
        // $isValid = $this->verifierSignature($donnees);

        return [
            'transaction_id' => $donnees['transaction_id'] ?? null,
            'reference' => $donnees['reference'] ?? null,
            'status' => $donnees['status'] ?? 'unknown',
            'montant' => $donnees['amount'] ?? 0,
            'data' => $donnees
        ];
    }
}
