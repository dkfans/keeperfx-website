<?php

namespace App\Controller;

use App\Account;
use App\Entity\GithubRelease;
use App\Entity\NewsArticle;
use App\Entity\WorkshopItem;
use App\FlashMessage;
use Doctrine\ORM\EntityManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\SimpleCache\CacheInterface;
use Twig\Environment as TwigEnvironment;

class IndexController
{
    public function index(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
        CacheInterface $cache,
        FlashMessage $flash,
        Account $account,
    ): Response {
        // Grab some stuff from DB to show on main page
        $articles = $em->getRepository(NewsArticle::class)->findBy([], ['created_timestamp' => 'DESC'], 3);
        $release  = $em->getRepository(GithubRelease::class)->findOneBy([], ['timestamp' => 'DESC']);

        $latest_workshop_items = $em->createQueryBuilder()
            ->select('item', 'images', 'submitter')
            ->from(WorkshopItem::class, 'item')
            ->leftJoin('item.images', 'images')
            ->leftJoin('item.submitter', 'submitter')
            ->where('item.is_published = :published')
            ->andWhere('item.is_last_file_broken = :broken')
            ->setParameter('published', true)
            ->setParameter('broken', false)
            ->orderBy('item.created_timestamp', 'DESC')
            ->setMaxResults(3)
            ->getQuery()
            ->setCacheable(true) // SLC
            ->getResult();

        $response->getBody()->write(
            $twig->render('index.html.twig', [
                'articles'                => $articles,
                'release'                 => $release,
                'latest_workshop_items'   => $latest_workshop_items,
                'forum_threads'           => $cache->get('keeperfx_forum_threads', []),
                'discord_info'            => $cache->get('discord_info', []),
                'twitch_homepage_streams' => $cache->get('twitch_homepage_streams', []),
                'twitch_parent_host'      => \parse_url($_ENV['APP_ROOT_URL'], \PHP_URL_HOST),
            ])
        );

        return $response;
    }
}
