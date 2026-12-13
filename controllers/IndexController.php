<?php

namespace App\Controller;

use App\Entity\GithubRelease;
use App\Entity\NewsArticle;
use App\Entity\WorkshopItem;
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
    ): Response {

        $response->getBody()->write(
            $twig->render('index.html.twig', [
                'articles'                => $em->getRepository(NewsArticle::class)->findBy([], ['created_timestamp' => 'DESC'], 3),
                'release'                 => $em->getRepository(GithubRelease::class)->findOneBy([], ['timestamp' => 'DESC']),
                'latest_workshop_items'   => $em->getRepository(WorkshopItem::class)->findBy(['is_published' => true, 'is_last_file_broken' => false], ['created_timestamp' => 'DESC'], 3),
                'forum_threads'           => $cache->get('keeperfx_forum_threads', []),
                'discord_info'            => $cache->get('discord_info', []),
                'twitch_homepage_streams' => $cache->get('twitch_homepage_streams', []),
                'twitch_parent_host'      => \parse_url($_ENV['APP_ROOT_URL'], \PHP_URL_HOST),
            ])
        );

        return $response;
    }
}
