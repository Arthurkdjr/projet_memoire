<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Services\UserService;
use App\Services\AgentService;
use App\Services\TrajetService;
use App\Services\ReservationService;
use App\Services\PaiementService;
use App\Services\IncidentService;
use App\Services\NotificationService;

class ServiceBindingProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register()
    {
        $this->app->bind(UserService::class, function ($app) {
            return new UserService();
        });

        $this->app->bind(AgentService::class, function ($app) {
            return new AgentService();
        });

        $this->app->bind(TrajetService::class, function ($app) {
            return new TrajetService();
        });

        $this->app->bind(ReservationService::class, function ($app) {
            return new ReservationService();
        });

        $this->app->bind(PaiementService::class, function ($app) {
            return new PaiementService();
        });

        $this->app->bind(IncidentService::class, function ($app) {
            return new IncidentService();
        });

        $this->app->bind(NotificationService::class, function ($app) {
            return new NotificationService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Routes are now handled in bootstrap/app.php
    }
}
