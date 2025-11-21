<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::where('email', 'agent.user@example.com')->first();
echo 'User: ' . ($user ? $user->nom . ' ' . $user->prenom : 'null') . PHP_EOL;

$agent = App\Services\AgentHelperService::getAgentFromUser($user);
echo 'Agent: ' . ($agent ? $agent->nom . ' ' . $agent->prenom . ' (Company: ' . ($agent->idCompagnie ?? 'null') . ')' : 'null') . PHP_EOL;

echo 'Buses for company ' . ($agent ? $agent->idCompagnie : 'null') . ':' . PHP_EOL;
if ($agent && $agent->idCompagnie) {
    $buses = App\Models\Bus::where('idCompagnie', $agent->idCompagnie)->get();
    foreach ($buses as $bus) {
        echo '- ' . $bus->immatriculation . PHP_EOL;
    }
}
