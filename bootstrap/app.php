<?php

use App\Clients\Courier\CourierApiClient;
use App\Clients\Marketplace\MarketplaceApiClient;
use App\Console\Commands\SyncOrdersCommand;
use App\Contracts\CourierClientInterface;
use App\Contracts\MarketplaceClientInterface;
use App\Services\OrderSyncService;
use Dotenv\Dotenv;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

// Load environment variables
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Create service container
$container = new Container();
Container::setInstance($container);

// Register database
$capsule = new Capsule();
$capsule->addConnection([
    'driver' => env('DB_CONNECTION', 'mysql'),
    'host' => env('DB_HOST', 'localhost'),
    'port' => env('DB_PORT', 3306),
    'database' => env('DB_DATABASE', 'swapni_marketplace'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
]);
$capsule->setEventDispatcher(new Dispatcher($container));
$capsule->setAsGlobal();
$capsule->bootEloquent();

// Register logging
$logger = new Logger('swapni');
$logger->pushHandler(
    new StreamHandler(
        __DIR__ . '/../storage/logs/swapni.log',
        Logger::toMonologLevel(env('LOG_LEVEL', 'debug'))
    )
);
$container->instance('log', $logger);

// Bind contracts to implementations
$container->singleton(MarketplaceClientInterface::class, function() {
    return new MarketplaceApiClient(
        useMock: env('MARKETPLACE_USE_MOCK', true)
    );
});

$container->singleton(CourierClientInterface::class, function() {
    return new CourierApiClient(
        useMock: env('COURIER_USE_MOCK', true)
    );
});

$container->singleton(OrderSyncService::class, function() use ($container) {
    return new OrderSyncService(
        $container->make(MarketplaceClientInterface::class),
        $container->make(CourierClientInterface::class),
    );
});

// Register commands
$container->singleton(SyncOrdersCommand::class, function() use ($container) {
    return new SyncOrdersCommand(
        $container->make(OrderSyncService::class)
    );
});

return $container;
