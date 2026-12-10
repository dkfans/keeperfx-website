<?php

namespace App\Controller\Workshop;

use App\Account;
use App\AwardHandler;
use App\Config\Config;
use App\Entity\User;
use App\Entity\UserBio;
use App\Entity\WorkshopItem;
use App\Entity\WorkshopTag;
use App\Enum\WorkshopCategory;
use App\FlashMessage;
use Doctrine\ORM\EntityManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Twig\Environment as TwigEnvironment;

class WorkshopUserController
{
    public function userIndex(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
        Account $account,
        FlashMessage $flash,
        string $username,
    ): Response {

        // Get user
        $user = $em->getRepository(User::class)->findOneBy(['username' => $username]);
        if (!$user) {
            throw new HttpNotFoundException($request);
        }

        $response->getBody()->write(
            $twig->render('workshop/user.workshop.html.twig', [
                'user'           => $user,
                'workshop_items' => $em->getRepository(WorkshopItem::class)->findBy([
                    'submitter'           => $user,
                    'is_last_file_broken' => false,
                    'is_published'        => true,
                ]),
                'categories'                    => WorkshopCategory::cases(),
                'categories_without_difficulty' => Config::get('app.workshop.item_categories_without_difficulty'),
                'awards'                        => AwardHandler::getAwardsFromCollection($user->getAwards()),
                'bio'                           => $em->getRepository(UserBio::class)->findOneBy(['user' => $user]),
                // 'tags'                          => $em->getRepository(WorkshopTag::class)->findBy([], ['name' => 'ASC']),
            ])
        );

        return $response;
    }
}
