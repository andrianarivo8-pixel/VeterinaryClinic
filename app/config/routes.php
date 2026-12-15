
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
use App\Controller\AppointmentControllerV1;
use App\Controller\VaccinationController;
use App\Controller\ProductController;
use App\Controller\ProfileController;
use App\Controller\PostController;
use App\Controller\ProprietaireController;
use App\Controller\VeterinaireController;
use App\Controller\ConsultationController;
use App\Controller\VenteController;
use App\Controller\DashboardController;
use App\Controller\TrashController;
use App\Controller\UtilisateurController;

use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

use App\Utils\DatabaseFactory;
use flight\net\Router;

// =====================================================
// ROUTES PRINCIPALES
// =====================================================

$router->group('', function (Router $router) use ($config) {
    // Routes publiques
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

    // =================================================
    // ROUTES ACCESSIBLES AUX UTILISATEURS CONNECTÉS
    // =================================================

    $router->group('', function (Router $router) {
        // Vérification des permissions
        $verifierPermission = static function (string $permission): callable {
            return static function () use ($permission): void {
                $middleware = \Flight::app()->make(RoleMiddleware::class);
                $middleware->verifierPermission($permission);
            };
        };

        // ---------------------------------------------
        // DÉCONNEXION
        // ---------------------------------------------

        $router->post('/deconnexion', [AuthController::class, 'deconnecter']);

        // ---------------------------------------------
        // PROFIL
        // ---------------------------------------------

        $router->get('/profil', [ProfileController::class, 'afficher']);
        $router->get('/profil/modifier', [ProfileController::class, 'formulaireModification']);
        $router->post('/profil/modifier', [ProfileController::class, 'mettreAJour']);
        $router->get('/profil/mot-de-passe', [ProfileController::class, 'formulaireMotDePasse']);
        $router->post('/profil/mot-de-passe', [ProfileController::class, 'changerMotDePasse']);

        // ---------------------------------------------
        // TABLEAU DE BORD GESTIONNAIRE
        // ---------------------------------------------

        $router->group('/dashboard', function (Router $router) {
            $router->get('', [DashboardController::class, 'afficher']);
        }, [$verifierPermission('tableau_bord.consulter')]);

        // ---------------------------------------------
        // JOURNAL ET CORBEILLE — ADMINISTRATEUR
        // ---------------------------------------------

        $router->group('', function (Router $router) {
            $router->get('/journal', [TrashController::class, 'journal']);
            $router->get('/corbeille', [TrashController::class, 'corbeille']);
            $router->post('/corbeille/proprietaires/@id:[0-9]+/restaurer', [TrashController::class, 'restaurerProprietaire']);
            $router->post('/corbeille/animaux/@id:[0-9]+/restaurer', [TrashController::class, 'restaurerAnimal']);
        }, [$verifierPermission('journal.consulter')]);

        // ---------------------------------------------
        // UTILISATEURS — ADMINISTRATEUR
        // ---------------------------------------------

        $router->group('/utilisateurs', function (Router $router) use ($verifierPermission) {
            $router->get('', [UtilisateurController::class, 'lister']);
            $router->get('/@id:[0-9]+', [UtilisateurController::class, 'afficher']);
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [UtilisateurController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [UtilisateurController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [UtilisateurController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [UtilisateurController::class, 'mettreAJour']);
            }, [$verifierPermission('utilisateurs.gerer')]);
        }, [$verifierPermission('utilisateurs.consulter')]);

        // ---------------------------------------------
        // ANIMAUX
        // ---------------------------------------------

        $router->group('/animaux', function (Router $router) use ($verifierPermission) {
            // Consultation
            $router->get('', [AnimalController::class, 'lister']);
            $router->get('/@id:[0-9]+', [AnimalController::class, 'afficher']);

            // Gestion
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [AnimalController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [AnimalController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [AnimalController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [AnimalController::class, 'mettreAJour']);
                $router->post('/@id:[0-9]+/archiver', [AnimalController::class, 'archiver']);
            }, [$verifierPermission('animaux.gerer')]);
        }, [$verifierPermission('animaux.consulter')]);

        // ---------------------------------------------
        // RENDEZ-VOUS
        // ---------------------------------------------

        $router->group('/rendezvous', function (Router $router) use ($verifierPermission) {
            // Consultation
            $router->get('', [AppointmentController::class, 'lister']);
            $router->get('/@id:[0-9]+', [AppointmentController::class, 'afficher']);

            // Gestion
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [AppointmentController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [AppointmentController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [AppointmentController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [AppointmentController::class, 'mettreAJour']);
                $router->post('/@id:[0-9]+/annuler', [AppointmentController::class, 'annuler']);
            }, [$verifierPermission('rendezvous.gerer')]);
        }, [$verifierPermission('rendezvous.consulter')]);

        // ---------------------------------------------
        // API v1 — RENDEZ-VOUS EN LECTURE
        // ---------------------------------------------

        $router->group('/api/v1/rendezvous', function (Router $router) use ($verifierPermission) {
            $router->get('', [AppointmentControllerV1::class, 'index']);
            $router->get('/@id:[0-9]+', [AppointmentControllerV1::class, 'show']);
            $router->group('', function (Router $router) {
                $router->post('', [AppointmentControllerV1::class, 'create']);
                $router->put('/@id:[0-9]+', [AppointmentControllerV1::class, 'update']);
                $router->delete('/@id:[0-9]+', [AppointmentControllerV1::class, 'delete']);
            }, [$verifierPermission('rendezvous.gerer')]);
        }, [$verifierPermission('rendezvous.consulter')]);


        // ---------------------------------------------
        // VACCINATIONS
        // ---------------------------------------------

        $router->group('/vaccinations', function (Router $router) {
            $router->get('', [VaccinationController::class, 'lister']);
            $router->get('/nouveau', [VaccinationController::class, 'formulaireCreation']);
            $router->post('/enregistrer', [VaccinationController::class, 'enregistrer']);
            $router->get('/@id:[0-9]+', [VaccinationController::class, 'afficher']);
            $router->get('/@id:[0-9]+/modifier', [VaccinationController::class, 'formulaireModification']);
            $router->post('/@id:[0-9]+/modifier', [VaccinationController::class, 'mettreAJour']);
        }, [$verifierPermission('vaccinations.gerer')]);

        // ---------------------------------------------
        // PRODUITS
        // ---------------------------------------------

        $router->group('/produits', function (Router $router) {
            $router->get('', [ProductController::class, 'lister']);
            $router->get('/nouveau', [ProductController::class, 'formulaireCreation']);
            $router->post('/enregistrer', [ProductController::class, 'enregistrer']);
            $router->get('/@id:[0-9]+', [ProductController::class, 'afficher']);
            $router->get('/@id:[0-9]+/modifier', [ProductController::class, 'formulaireModification']);
            $router->post('/@id:[0-9]+/modifier', [ProductController::class, 'mettreAJour']);
        }, [$verifierPermission('produits.gerer')]);

        // ---------------------------------------------
        // VENTES
        // ---------------------------------------------

        $router->group('/ventes', function (Router $router) {
            $router->get('', [VenteController::class, 'lister']);
            $router->get('/nouveau', [VenteController::class, 'formulaireCreation']);
            $router->post('/enregistrer', [VenteController::class, 'enregistrer']);
            $router->get('/@id:[0-9]+', [VenteController::class, 'afficher']);
            $router->get('/@id:[0-9]+/modifier', [VenteController::class, 'formulaireModification']);
            $router->post('/@id:[0-9]+/modifier', [VenteController::class, 'mettreAJour']);
        }, [$verifierPermission('ventes.consulter')]);

        // ---------------------------------------------
        // PROPRIÉTAIRES
        // ---------------------------------------------

        $router->group('/proprietaires', function (Router $router) use ($verifierPermission) {
            // Consultation
            $router->get('', [ProprietaireController::class, 'lister']);
            $router->get('/@id:[0-9]+', [ProprietaireController::class, 'afficher']);

            // Gestion
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [ProprietaireController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [ProprietaireController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [ProprietaireController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [ProprietaireController::class, 'mettreAJour']);
                $router->post('/@id:[0-9]+/archiver', [ProprietaireController::class, 'archiver']);
            }, [$verifierPermission('proprietaires.gerer')]);
        }, [$verifierPermission('proprietaires.consulter')]);

        // ---------------------------------------------
        // VÉTÉRINAIRES
        // ---------------------------------------------

        $router->group('/veterinaires', function (Router $router) {
            $router->get('', [VeterinaireController::class, 'lister']);
            $router->get('/@id:[0-9]+', [VeterinaireController::class, 'afficher']);
        }, [$verifierPermission('veterinaires.consulter')]);

        // ---------------------------------------------
        // CONSULTATIONS
        // ---------------------------------------------
        $router->group('/consultations', function (Router $router) use ($verifierPermission) {
            $router->get('', [ConsultationController::class, 'lister']);
            $router->get('/@id:[0-9]+', [ConsultationController::class, 'afficher']);
            $router->group('', function (Router $router) {
                $router->get('/nouveau', [ConsultationController::class, 'formulaireCreation']);
                $router->post('/enregistrer', [ConsultationController::class, 'enregistrer']);
                $router->get('/@id:[0-9]+/modifier', [ConsultationController::class, 'formulaireModification']);
                $router->post('/@id:[0-9]+/modifier', [ConsultationController::class, 'mettreAJour']);
            }, [$verifierPermission('consultations.gerer')]);
        }, [$verifierPermission('consultations.consulter')]);

    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);


// =====================================================
// ROUTES DE TEST
// =====================================================

$router->get('/test-php', function () use ($app) {

    $app->phpView()->render('test/php', [
        'titre' => 'Test des vues PHP'
    ]);

});

$router->get('/test-creation', [ProprietaireController::class, 'testCreation']);

$router->get('/test-modif', [ProprietaireController::class, 'testModification']);
