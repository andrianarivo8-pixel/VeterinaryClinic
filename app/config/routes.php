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
use App\Controller\AnimalController;
use App\Controller\AppointmentController;
use App\Controller\VaccinationController;
use App\Controller\ProductController;
use App\Controller\ProfileController;
use App\Controller\PostController;
use App\Controller\ProprietaireController;
use App\Controller\VeterinaireController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

$router->group('', function (Router $router) use ($config) {
    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/', [AuthController::class, 'accueil']);
        $router->get('/inscription', [AuthController::class, 'formulaireInscription']);
        $router->post('/inscription', [AuthController::class, 'inscrire']);
        $router->get('/connexion', [AuthController::class, 'formulaireConnexion']);
        $router->post('/connexion', [AuthController::class, 'connecter']);
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    } else {
        $router->get('/', [HomeController::class, 'index']);
    }
    // Routes accessibles uniquement aux utilisateurs connectés
    $router->group('', function (Router $router) {

        $verifierPermission = static function (string $permission): callable {
            return static function () use ($permission): void {
                $middleware = \Flight::app()->make(\App\Middleware\RoleMiddleware::class);
                $middleware->verifierPermission($permission);
            };
        };

        $router->post('/deconnexion', [AuthController::class, 'deconnecter']);
        $router->get('/profil', [ProfileController::class, 'afficher']);
        $router->get('/profil/modifier', [ProfileController::class, 'formulaireModification']);
        $router->post('/profil/modifier', [ProfileController::class, 'mettreAJour']);
        $router->get('/profil/mot-de-passe', [ProfileController::class, 'formulaireMotDePasse']);
        $router->post('/profil/mot-de-passe', [ProfileController::class, 'changerMotDePasse']);

        $router->group('/animaux', function (Router $router) use ($verifierPermission) {
            $router->get('', [AnimalController::class, 'lister']);
            $router->get('/@id:[0-9]+', [AnimalController::class, 'afficher']);
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [AnimalController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [AnimalController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [AnimalController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [AnimalController::class, 'mettreAJour']);
                $router->post('/@id:[0-9]+/archiver', [AnimalController::class, 'archiver']);
            }, [$verifierPermission('animaux.gerer')]);
        }, [$verifierPermission('animaux.consulter')]);

        $router->group('/rendezvous', function (Router $router) use ($verifierPermission) {
            $router->get('', [AppointmentController::class, 'lister']);
            $router->get('/@id:[0-9]+', [AppointmentController::class, 'afficher']);
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [AppointmentController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [AppointmentController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [AppointmentController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [AppointmentController::class, 'mettreAJour']);
                $router->post('/@id:[0-9]+/annuler', [AppointmentController::class, 'annuler']);
            }, [$verifierPermission('rendezvous.gerer')]);
        }, [$verifierPermission('rendezvous.consulter')]);

        $router->group('/vaccinations', function (Router $router) {
            $router->get('', [VaccinationController::class, 'lister']);
            $router->get('/nouveau', [VaccinationController::class, 'formulaireCreation']);
            $router->post('/enregistrer', [VaccinationController::class, 'enregistrer']);
            $router->get('/@id:[0-9]+', [VaccinationController::class, 'afficher']);
            $router->get('/@id:[0-9]+/modifier', [VaccinationController::class, 'formulaireModification']);
            $router->post('/@id:[0-9]+/modifier', [VaccinationController::class, 'mettreAJour']);
        }, [$verifierPermission('vaccinations.gerer')]);

        $router->group('/produits', function (Router $router) {
            $router->get('', [ProductController::class, 'lister']);
            $router->get('/nouveau', [ProductController::class, 'formulaireCreation']);
            $router->post('/enregistrer', [ProductController::class, 'enregistrer']);
            $router->get('/@id:[0-9]+', [ProductController::class, 'afficher']);
            $router->get('/@id:[0-9]+/modifier', [ProductController::class, 'formulaireModification']);
            $router->post('/@id:[0-9]+/modifier', [ProductController::class, 'mettreAJour']);
        }, [$verifierPermission('produits.gerer')]);

        $router->group('/proprietaires', function (Router $router) use ($verifierPermission) {

            $router->get('', [ProprietaireController::class, 'lister']);
            $router->get('/@id:[0-9]+', [ProprietaireController::class, 'afficher']);

            $router->get('/nouveau', [ProprietaireController::class, 'formulaireCreation']);
            $router->post('/enregistrer', [ProprietaireController::class, 'enregistrer']);

            $router->get('/@id:[0-9]+/modifier', [ProprietaireController::class, 'formulaireModification']);
            $router->post('/@id:[0-9]+/modifier', [ProprietaireController::class, 'mettreAJour']);

            $router->post('/@id:[0-9]+/archiver', [ProprietaireController::class, 'archiver']);

        }, [
            function () {
                $middleware = \Flight::app()->make(\App\Middleware\RoleMiddleware::class);
                $middleware->verifier('UTILISATEUR');
            }
        ]);
        $router->group('/veterinaires', function (Router $router) {

            $router->get('', [VeterinaireController::class, 'lister']);
            $router->get('/@id:[0-9]+', [VeterinaireController::class, 'afficher']);
        }, [
            function () {
                $middleware = \Flight::app()->make(\App\Middleware\RoleMiddleware::class);
                $middleware->verifier('UTILISATEUR');
            }
        ]);
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [ProprietaireController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [ProprietaireController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [ProprietaireController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [ProprietaireController::class, 'mettreAJour']);
                $router->post('/@id:[0-9]+/archiver', [ProprietaireController::class, 'archiver']);
            }, [$verifierPermission('proprietaires.gerer')]);
        }, [$verifierPermission('proprietaires.consulter')]);
    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);

//test
$router->get('/test-php', function () use ($app) {
    $app->phpView()->render('test/php', [
        'titre' => 'Test des vues PHP'
    ]);
});

$router->get('/test-creation', [ProprietaireController::class, 'testCreation']);
$router->get('/test-modif', [ProprietaireController::class, 'testModification']);
