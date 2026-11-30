<?php

namespace App\Controller;

use App\Config\Config;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

class UploadsDownloadController
{
    public function outputFile(
        Request $request,
        Response $response,
        string $filename,
    ): Response {

        // Make sure admin uploads are enabled
        if (!isset($_ENV['APP_ADMIN_UPLOAD_ENABLED']) || !$_ENV['APP_ADMIN_UPLOAD_ENABLED']) {
            throw new HttpNotFoundException($request);
        }

        // Get uploaded file filepath
        $filepath = Config::get('storage.path.admin-upload') . '/' . $filename;

        // TODO: loop trough folder, compare filenames
        // This should protect against any possible LFI

        // Check if file exists
        if (!\file_exists($filepath)) {
            throw new HttpNotFoundException($request, 'file does not exist');
        }

        // Force download using X-Accel-Redirect with no caching
        return $response
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->withHeader('Pragma', 'no-cache')
            ->withHeader('Expires', '0')
            ->withHeader('Content-Type', 'application/octet-stream')
            ->withHeader('Content-Transfer-Encoding', 'Binary')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withHeader('X-Accel-Redirect', '/internal/upload/download/' . $filename);
    }
}
