<?php

namespace App\Enum;

/**
 * Workshop item categories.
 *
 * If a new category is added and it should not have a difficulty rating:
 *      Update the config value: `app.workshop.item_categories_without_difficulty`
 */
enum WorkshopCategory: int
{
    // With difficulty rating
    case Map                = 10;
    case MapPack            = 15;
    case Campaign           = 20;
    case MultiplayerMap     = 30;
    case MultiplayerMapPack = 35;
    case Mod                = 40;

    // Without difficulty rating
    case Creature    = 45;
    case Application = 50;
    case Other       = 100;

    public function toSlug(): string
    {
        return match ($this) {
            self::Map                => 'maps',
            self::MapPack            => 'map-packs',
            self::Campaign           => 'campaigns',
            self::MultiplayerMap     => 'multiplayer-maps',
            self::MultiplayerMapPack => 'multiplayer-map-packs',
            self::Mod                => 'mods',
            self::Creature           => 'creatures',
            self::Application        => 'applications',
            self::Other              => 'other',
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        return match (\strtolower($slug)) {
            'maps'                  => self::Map,
            'map-packs'             => self::MapPack,
            'campaigns'             => self::Campaign,
            'multiplayer-maps'      => self::MultiplayerMap,
            'multiplayer-map-packs' => self::MultiplayerMapPack,
            'mods'                  => self::Mod,
            'creatures'             => self::Creature,
            'applications'          => self::Application,
            'other'                 => self::Other,
            default                 => null,
        };
    }
}
