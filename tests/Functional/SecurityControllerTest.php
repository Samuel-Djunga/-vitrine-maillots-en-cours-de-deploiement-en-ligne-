<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityControllerTest extends WebTestCase
{
    public function testLoginPageLoads(): void
    {
        $client = static::createClient();
        $client->request('GET', '/connexion');

        self::assertResponseIsSuccessful();
    }

    public function testLoginPageContainsForm(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/connexion');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('form'));
        self::assertCount(1, $crawler->filter('input[name="email"]'));
        self::assertCount(1, $crawler->filter('input[name="password"]'));
    }

    public function testLoginPageContainsRememberMeCheckbox(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/connexion');

        self::assertCount(1, $crawler->filter('input[name="_remember_me"]'));
    }

    public function testRegisterPageLoads(): void
    {
        $client = static::createClient();
        $client->request('GET', '/inscription');

        self::assertResponseIsSuccessful();
    }

    public function testCookiePolicyPageLoads(): void
    {
        $client = static::createClient();
        $client->request('GET', '/politique-cookies');

        self::assertResponseIsSuccessful();
    }

    public function testAdminRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');

        // Doit rediriger vers la page de login (302)
        self::assertResponseRedirects('/connexion');
    }
}
