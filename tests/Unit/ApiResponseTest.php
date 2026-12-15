<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Api\Response;
use flight\Engine;
use flight\net\Request;
use PHPUnit\Framework\TestCase;

class ApiResponseTest extends TestCase
{
    public function testUneErreurApiInexistanteEstRetourneeEnJson(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json', 'request'])
            ->getMock();
        $request = new Request();
        $request->url = '/api/v1/inconnue';
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('json')->with(
            ['erreur' => 'Ressource API introuvable.'],
            404,
            true,
            'utf-8',
            JSON_PRETTY_PRINT
        );

        self::assertTrue(Response::isApiRequest($app));
        Response::notFound($app);
    }

    public function testErreurInterneRetourneUnMessageGenerique(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())->method('json')->with(
            ['erreur' => 'Une erreur interne est survenue.'],
            500,
            true,
            'utf-8',
            JSON_PRETTY_PRINT
        );

        Response::internalError($app);
    }
}
