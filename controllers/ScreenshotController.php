<?php

namespace App\Controller;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Twig\Environment as TwigEnvironment;

class ScreenshotController
{
    public function screenshotsIndex(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
    ): Response {
        $screenshots = [
            [
                'src'               => '/screenshots/keeperfx-new-map-scripts.png',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-new-map-scripts.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-new-map-scripts.jxl',
                'width'             => 1920,
                'height'            => 1080,
                'title'             => 'Improved scripting support',
                'caption'           => 'Includes many new DKScript commands as well as LUA support for much deeper customization.',
            ],
            [
                'src'               => '/screenshots/keeperfx-customizability.png',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-customizability.png',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-customizability.jxl',
                'width'             => 1920,
                'height'            => 1080,
                'title'             => 'Customizability',
                'caption'           => 'Mapmakers and modders can easily add custom creatures, sounds, textures, and much more.',
            ],
            [
                'src'               => '/screenshots/keeperfx-ctrl-hold-mine.png',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-ctrl-hold-mine.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-ctrl-hold-mine.jxl',
                'width'             => 1745,
                'height'            => 982,
                'title'             => 'Bulk mining',
                'caption'           => 'Hold a keybind to expand your mining selection box and designate large areas to dig at once.',
            ],
            [
                'src'               => '/screenshots/keeperfx-drag-rooms.png',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-drag-rooms.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-drag-rooms.jxl',
                'width'             => 1225,
                'height'            => 869,
                'title'             => 'Place rooms by dragging an area',
                'caption'           => 'Click and drag to lay out rooms of any size in one motion, just like in Dungeon Keeper 2.',
            ],
            [
                'src'               => '/screenshots/keeperfx-shift-room-creation.png',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-shift-room-creation.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-shift-room-creation.jxl',
                'width'             => 1024,
                'height'            => 687,
                'title'             => 'Smart room placement',
                'caption'           => 'Automatically size and fill an entire available area with a room.',
            ],
            [
                'src'               => '/screenshots/keeperfx-new-sprites-and-textures.png',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-new-sprites-and-textures.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-new-sprites-and-textures.jxl',
                'width'             => 1273,
                'height'            => 654,
                'title'             => 'Extra textures and sprites',
                'caption'           => 'Includes bundled textures and sprites that mapmakers can use right out of the box.',
            ],
            [
                'src'               => '/screenshots/keeperfx-higher-render-distance.png',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-higher-render-distance.png',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-higher-render-distance.jxl',
                'width'             => 1609,
                'height'            => 943,
                'title'             => 'Higher render distance',
                'caption'           => 'Greatly increased view distance lets you see much further across your dungeon.',
            ],
            [
                'src'               => '/screenshots/keeperfx-far-zoom.jpg',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-far-zoom.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-far-zoom.jxl',
                'width'             => 1660,
                'height'            => 934,
                'title'             => 'Far zoom',
                'caption'           => 'Zoom out much further to oversee larger sections of your dungeon at once.',
            ],
            [
                'src'               => '/screenshots/keeperfx-new-hotkeys.jpg',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-new-hotkeys.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-new-hotkeys.jxl',
                'width'             => 1587,
                'height'            => 893,
                'title'             => 'New hotkeys',
                'caption'           => 'Dozens of new quality-of-life hotkeys make dungeon management easier.',
            ],
            [
                'src'               => '/screenshots/keeperfx-multiplayer.jpg',
                'thumbnail_src'     => '/screenshots/thumbnail/keeperfx-multiplayer.jpg',
                'thumbnail_src_jxl' => '/screenshots/thumbnail/keeperfx-multiplayer.jxl',
                'width'             => 1389,
                'height'            => 799,
                'title'             => 'Modern multiplayer support',
                'caption'           => 'Supports up to 8 players with a built-in master lobby and improved networking code.',
            ],
        ];

        $response->getBody()->write(
            $twig->render('screenshots.html.twig', [
                'screenshots' => $screenshots,
            ])
        );

        return $response;
    }
}
