<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\ActionJournal;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class ActionJournalTest extends TestCase
{
    public function testEnregistreActionEtUtilisateurConnecte(): void
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('CREATE TABLE historique (
            id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
            id_utilisateur INTEGER,
            action TEXT NOT NULL,
            table_concernee TEXT NOT NULL,
            id_element INTEGER,
            description TEXT,
            date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        $session = new Session(['test_mode' => true, 'auto_commit' => false]);
        $session->set('auth_user_id', 12);

        (new ActionJournal($db, $session))->enregistrer(
            'MODIFICATION',
            'proprietaires',
            7,
            'Propriétaire modifié.'
        );

        $actionRow = $db->fetchRow('SELECT * FROM historique');
        self::assertNotNull($actionRow);
        $action = $actionRow->getData();
        self::assertSame(12, (int) $action['id_utilisateur']);
        self::assertSame('MODIFICATION', $action['action']);
        self::assertSame('proprietaires', $action['table_concernee']);
        self::assertSame(7, (int) $action['id_element']);
        self::assertSame('Propriétaire modifié.', $action['description']);
    }
}
