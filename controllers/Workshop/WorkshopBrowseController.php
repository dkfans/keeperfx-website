<?php

namespace App\Controller\Workshop;

use App\Config\Config;
use App\Entity\User;
use App\Entity\WorkshopItem;
use App\Enum\WorkshopCategory;
use App\Pagination\PaginatorBuilder;
use App\Repository\WorkshopItemRepository;
use Doctrine\ORM\EntityManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Twig\Environment as TwigEnvironment;

class WorkshopBrowseController
{
    public function browseIndex(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
        ?string $category = null,
        ?string $user = null,
        ?string $original_author = null,
    ) {

        $q               = $request->getQueryParams();
        $page            = \max(1, \is_numeric($q['page'] ?? null) ? (int) $q['page'] : 1);
        $limit           = Config::get('app.workshop.default_browse_amount');
        $filters         = [];
        $active_category = null;
        $submitter       = null;

        if ($category !== null) {
            $active_category = WorkshopCategory::fromSlug($category);
            if ($active_category === null) {
                throw new HttpNotFoundException($request, "Workshop category '{$category}' not found.");
            }
            $filters['category'] = $active_category;
        }

        if ($user !== null) {
            if ($user === 'keeperfx-team') {
                $filters['user'] = 'keeperfx-team';
                $submitter       = 'KeeperFX Team';
            } else {
                $user_entity = $em->getRepository(User::class)->findOneBy(['username' => $user]);
                if ($user_entity === null) {
                    throw new HttpNotFoundException($request, "Workshop user '{$user}' not found.");
                }
                $filters['user'] = $user_entity;
                $submitter       = $user_entity->getUsername();
            }
        } elseif ($original_author !== null) {
            $filters['original_author'] = $original_author;
        }
        if (!empty($q['search']) && \is_string($q['search'])) {
            $filters['search'] = $q['search'];
        }
        if (!empty($q['order_by']) && \is_string($q['order_by'])) {
            $filters['order_by'] = $q['order_by'];
        }

        /** @var WorkshopItemRepository $repo */
        $repo        = $em->getRepository(WorkshopItem::class);
        $window_page = $repo->findPaginatedForBrowse($filters, $page, $limit);
        $total_items = $window_page->getTotalCount();
        $total_pages = \max(1, (int) \ceil($total_items / $limit));
        $base_path   = $request->getUri()->getPath();

        $query_params = \array_filter([
            'search'   => $filters['search']   ?? null,
            'order_by' => $filters['order_by'] ?? null,
        ]);

        if ($page > $total_pages) {
            $redirect_url = $base_path . ($query_params ? '?' . \http_build_query($query_params) : '');

            return $response->withHeader('Location', $redirect_url)->withStatus(302);
        }

        $response->getBody()->write(
            $twig->render('workshop/browse.workshop.html.twig', [
                'workshop_items'                => \iterator_to_array($window_page),
                'categories'                    => WorkshopCategory::cases(),
                'categories_without_difficulty' => Config::get('app.workshop.item_categories_without_difficulty'),
                'pagination'                    => PaginatorBuilder::build($page, $total_pages, $base_path, $query_params),
                'active_category'               => $active_category,
                'submitter'                     => $submitter,
                'original_author'               => $original_author,
            ])
        );

        return $response;
    }
}
