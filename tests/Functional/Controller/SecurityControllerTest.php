<?php

namespace App\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityControllerTest extends WebTestCase
{
    public function testLoginPageIsAccessible(): void
    {
        // Arrange
        $client = static::createClient();

        // Act
        $client->request('GET', '/login');

        // Assert
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(
            'main h1',
            'Connexion'
        );
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        // Arrange
        $client = static::createClient();

        // Act
        $client->request('GET', '/tasks');

        // Assert
        self::assertResponseRedirects();

        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_login');
    }
}
