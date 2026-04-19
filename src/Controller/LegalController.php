<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LegalController extends AbstractController
{
    #[Route('/politique-cookies', name: 'app_cookie_policy')]
    public function cookiesPolicy(): Response
    {
        return $this->render('legal/cookies.html.twig');
    }
}
