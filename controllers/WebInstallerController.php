<?php

namespace App\Controller;

use App\Config\Config;
use App\Entity\LauncherRelease;
use Doctrine\ORM\EntityManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

class WebInstallerController
{
    /**
     * A file output endpoint so users don't see the launcher version in the URL.
     *
     * This way they can't get confused about what installer they are actually downloading, which is irrelevant because it auto updates.
     */
    public function outputFile(
        Request $request,
        Response $response,
        EntityManager $em,
        string $name_hash,
        string $filename,
    ): Response {
        // Get all launcher releases
        $launcher_releases = $em->getRepository(LauncherRelease::class)->findBy([], ['timestamp' => 'DESC']);
        if (\count($launcher_releases) === 0) {
            throw new HttpNotFoundException($request, 'no launcher releases found');
        }

        // Loop trough all launcher releases
        /** @var LauncherRelease $launcher_release */
        foreach ($launcher_releases as $launcher_release) {

            if ($launcher_release->getNameHash() === $name_hash) {

                // Get filepath of web installer
                $filepath = Config::get('storage.path.launcher') . '/' . $launcher_release->getName() . '/' . $filename;

                // Check if file exists
                if (!\file_exists($filepath)) {
                    throw new HttpNotFoundException($request, 'file does not exist');
                }

                // Force download using X-Accel-Redirect (works for Nginx)
                return $response
                    ->withHeader('Cache-Control', 'public')
                    ->withHeader('Content-Type', 'application/octet-stream')
                    ->withHeader('Content-Transfer-Encoding', 'Binary')
                    ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                    ->withHeader('X-Accel-Redirect', '/internal/launcher/download/' . $launcher_release->getName() . '/' . $filename);
            }
        }

        throw new HttpNotFoundException($request, 'launcher release not found');
    }
}
