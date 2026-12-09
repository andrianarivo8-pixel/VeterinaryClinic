<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\PostController;
use App\Controller\ProprietaireController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/inscription', [AuthController::class, 'formulaireInscription']);
        $router->post('/inscription', [AuthController::class, 'inscrire']);
        $router->get('/connexion', [AuthController::class, 'formulaireConnexion']);
        $router->post('/connexion', [AuthController::class, 'connecter']);
        $router->post('/deconnexion', [AuthController::class, 'deconnecter']);
        $router->get('/proprietaires', [ProprietaireController::class, 'lister']);
        $router->get('/proprietaires/@id:[0-9]+', [ProprietaireController::class, 'afficher']);
        $router->get('/proprietaires/nouveau', [ProprietaireController::class, 'formulaireCreation']);
        $router->post('/proprietaires/enregistrer', [ProprietaireController::class, 'enregistrer']);

        $router->get(
            '/proprietaires/@id:[0-9]+/modifier',
            [ProprietaireController::class, 'formulaireModification']
        );

        $router->post(
            '/proprietaires/@id:[0-9]+/modifier',
            [ProprietaireController::class, 'mettreAJour']
        );

        $router->post(
            '/proprietaires/@id:[0-9]+/archiver',
            [ProprietaireController::class, 'archiver']
        );
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);

//test
$router->get('/test-php', function () use ($app) {
    $app->phpView()->render('test/php', [
        'titre' => 'Test des vues PHP'
    ]);
});

$router->get('/test-creation', [ProprietaireController::class, 'testCreation']);
$router->get('/test-modif', [ProprietaireController::class, 'testModification']);