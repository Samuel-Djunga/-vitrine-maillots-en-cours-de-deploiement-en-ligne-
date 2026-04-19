<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

class HomeControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // Crée la base de test MySQL et son schéma (une seule fois par classe)
        $kernel = static::bootKernel();
        $application = new Application($kernel);
        $application->setAutoExit(false);

        $application->run(
            new ArrayInput(['command' => 'doctrine:database:create', '--if-not-exists' => true]),
            new NullOutput()
        );
        $application->run(
            new ArrayInput(['command' => 'doctrine:schema:drop', '--force' => true, '--full-database' => true]),
            new NullOutput()
        );
        $application->run(
            new ArrayInput(['command' => 'doctrine:schema:create']),
            new NullOutput()
        );

        static::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }

    public function testHomepageLoads(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
    }

    public function testHomepageReturnsHtml(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(
            'text/html',
            (string) $this->client->getResponse()->headers->get('Content-Type')
        );
    }

    public function testShopPageLoads(): void
    {
        $this->client->request('GET', '/boutique/');

        self::assertResponseIsSuccessful();
    }
}
