<?php

namespace App;

use App\Config\Config;
use App\Config\ConfigException;
use App\Entity\GithubAlphaBuild;
use App\Entity\GithubRelease;
use App\Entity\NewsArticle;
use App\Entity\WorkshopImage;
use App\Entity\WorkshopItem;
use App\Twig\Extension\EnumTwigExtension;
use DiscordWebhooks\Client;
use DiscordWebhooks\Embed;
use Doctrine\ORM\EntityManager;
use Xenokore\Utility\Helper\StringHelper;

// When APP_ROOT_URL points to a URL that is not publicly available and is not accessible
// by Discord's servers, the images will not be shown. (which is a good thing)
class DiscordNotifier
{
    private const COLOR_NEW_WORKSHOP_ITEM = '212121';
    private const COLOR_NEW_NEWS_ARTICLE  = '02f4ec';
    private const COLOR_NEW_ALPHA_PATCH   = 'b402f4';
    private const COLOR_NEW_STABLE_BUILD  = '06f402';

    private ?Client $webhook = null;

    private ?Client $streams_webhook = null;

    public function __construct(
        private EntityManager $em,
    ) {

        // Check if a webhook is set
        if (!empty($_ENV['APP_DISCORD_NOTIFY_WEBHOOK_URL'])) {

            // Get the URL
            $url = (string) $_ENV['APP_DISCORD_NOTIFY_WEBHOOK_URL'];

            // Make sure URL is a valid Discord webhook URL
            if (
                \filter_var($url, \FILTER_VALIDATE_URL) === false
                || !StringHelper::startsWith($url, 'https://discord.com/api/webhooks/')
            ) {
                throw new \Exception('invalid discord webhook URL');
            }

            // Load client for webhook communication
            $this->webhook = new Client($url);

            // Set username
            if (!empty($_ENV['APP_DISCORD_NOTIFY_WEBHOOK_USERNAME'])) {
                $this->webhook->username((string) $_ENV['APP_DISCORD_NOTIFY_WEBHOOK_USERNAME']);
            }

            // Set avatar
            if (!empty($_ENV['APP_DISCORD_NOTIFY_WEBHOOK_AVATAR'])) {
                $this->webhook->avatar((string) $_ENV['APP_DISCORD_NOTIFY_WEBHOOK_AVATAR']);
            }
        }

        // Setup Stream Webhook
        if (!empty($_ENV['APP_DISCORD_NOTIFY_STREAMS_WEBHOOK_URL'])) {

            // Get the URL
            $url = (string) $_ENV['APP_DISCORD_NOTIFY_STREAMS_WEBHOOK_URL'];

            // Make sure URL is a valid Discord webhook URL
            if (
                \filter_var($url, \FILTER_VALIDATE_URL) === false
                || !StringHelper::startsWith($url, 'https://discord.com/api/webhooks/')
            ) {
                throw new \Exception('invalid discord webhook URL');
            }

            // Load client for webhook communication
            $this->streams_webhook = new Client($url);

            // Set username
            if (!empty($_ENV['APP_DISCORD_NOTIFY_STREAMS_WEBHOOK_USERNAME'])) {
                $this->streams_webhook->username((string) $_ENV['APP_DISCORD_NOTIFY_STREAMS_WEBHOOK_USERNAME']);
            }

            // Set avatar
            if (!empty($_ENV['APP_DISCORD_NOTIFY_STREAMS_WEBHOOK_AVATAR'])) {
                $this->streams_webhook->avatar((string) $_ENV['APP_DISCORD_NOTIFY_STREAMS_WEBHOOK_AVATAR']);
            }
        }
    }

    /**
     * Send a message to the webhook.
     *
     * A webhook is always linked to a specific Discord channel.
     */
    public function sendMessage(string $message): bool
    {
        try {
            if ($this->webhook === null) {
                return false;
            }

            $hook = clone $this->webhook;
            $hook->message($message);
            $hook->send();

            return true;
        } catch (\Exception $ex) {
            return false;
        }
    }

    /**
     * Send an Embed to the webhook.
     *
     * A webhook is always linked to a specific Discord channel.
     *
     * @param string|null $message an optional message to add to the Embed
     */
    public function sendEmbed(Embed $embed, ?string $message = null): bool
    {
        try {
            if ($this->webhook === null) {
                return false;
            }

            $hook = clone $this->webhook;
            $hook->embed($embed);

            if ($message !== null) {
                $hook->message($message);
            }

            $hook->send();

            return true;
        } catch (\Exception $ex) {
            return false;
        }
    }

    public function sendStreamsEmbed(Embed $embed, ?string $message = null): bool
    {
        try {
            if ($this->streams_webhook === null) {
                return false;
            }

            $hook = clone $this->streams_webhook;
            $hook->embed($embed);

            if ($message !== null) {
                $hook->message($message);
            }

            $hook->send();

            return true;
        } catch (\Exception $ex) {
            return false;
        }
    }

    public function notifyNewWorkshopItem(WorkshopItem $item): bool
    {
        if ($this->webhook === null) {
            return false;
        }

        if ($this->em->contains($item) === false) {
            throw new \Exception('workshop item is not persisted yet');
        }

        // Create the Embed
        $embed = new Embed();
        $embed->title($item->getName());
        $embed->color(self::COLOR_NEW_WORKSHOP_ITEM);
        $embed->timestamp($item->getCreatedTimestamp()->format('Y-m-d H:i'));
        $embed->url($_ENV['APP_ROOT_URL'] . '/workshop/item/' . $item->getId() . '/' . Helper\SlugHelper::slugify($item->getName()));
        $embed->field(
            EnumTwigExtension::enumBeautify($item->getCategory()->name), // Little hack
            ''
        );

        // Add description
        if ($item->getDescription()) {
            $description = $item->getDescription();
            if (\strlen($description) > 350) {
                $description = \substr($description, 0, 347) . '...';
            }
            $embed->description($description);
        }

        // Add thumbnail
        // For some reason we have to manually get the thumbnail from the DB if the WorkshopItem just got persisted
        $thumbnail = $this->em->getRepository(WorkshopImage::class)->findOneBy(['item' => $item, 'weight' => 0]);
        if ($thumbnail) {
            $embed->thumbnail($_ENV['APP_ROOT_URL'] . '/workshop/image/' . $item->getId() . '/' . $thumbnail->getFilename());
        } else {
            $embed->thumbnail($_ENV['APP_ROOT_URL'] . '/img/no-image-256.png');
        }

        // Add user
        if ($item->getSubmitter()) {
            $user = $item->getSubmitter();
            if ($user->getAvatar()) {
                $embed->footer($user->getUsername(), $_ENV['APP_ROOT_URL'] . '/avatar/' . $user->getAvatar());
            } else {
                $embed->footer($user->getUsername(), $_ENV['APP_ROOT_URL'] . '/img/horny-face-256.png');
            }
        }

        // Send the embed
        return $this->sendEmbed($embed, 'New workshop item!');
    }

    public function notifyNewNewsItem(NewsArticle $article): bool
    {
        if ($this->webhook === null) {
            return false;
        }

        // Create the Embed
        $embed = new Embed();
        $embed->title($article->getTitle());
        $embed->color(self::COLOR_NEW_NEWS_ARTICLE);
        $embed->timestamp($article->getCreatedTimestamp()->format('Y-m-d H:i'));
        $embed->url($_ENV['APP_ROOT_URL'] . '/news/' . $article->getId() . '/' . $article->getCreatedTimestamp()->format('Y-m-d') . '/' . $article->getTitleSlug());
        $embed->footer('KeeperFX Team');

        // Add excerpt
        if ($article->getExcerpt()) {
            $embed->description($article->getExcerpt());
        } else {
            $embed->description($article->getContents());
        }

        // Send the embed
        return $this->sendEmbed($embed);
    }

    public function notifyNewAlphaPatch(GithubAlphaBuild $alpha_build): bool
    {
        if ($this->webhook === null) {
            return false;
        }

        // Handle description
        // Remove invalid issue strings
        // Convert issue/PR reference to markdown
        $description = $alpha_build->getWorkflowTitle();
        $description = \preg_replace('/\s*(\(.*?\…)/', '…', $description);
        $description = \preg_replace('/\(\#(\d{1,6})\)/', '([#$1](https://github.com/dkfans/keeperfx/issues/$1))', $description);

        // Create the Embed
        $embed = new Embed();
        $embed->title($alpha_build->getName());
        $embed->color(self::COLOR_NEW_ALPHA_PATCH);
        $embed->timestamp($alpha_build->getTimestamp()->format('Y-m-d H:i'));
        $embed->url($_ENV['APP_ROOT_URL'] . '/download/alpha/' . $alpha_build->getFilename());
        $embed->description($description);
        $embed->footer(Helper\FormatHelper::formatBytes($alpha_build->getSizeInBytes()));

        // Send the embed
        return $this->sendEmbed($embed, 'New alpha patch!');
    }

    public function notifyNewStableBuild(GithubRelease $github_release): bool
    {
        if ($this->webhook === null) {
            return false;
        }

        // Create the Embed
        $embed = new Embed();
        $embed->title($github_release->getName());
        $embed->color(self::COLOR_NEW_STABLE_BUILD);
        $embed->timestamp($github_release->getTimestamp()->format('Y-m-d H:i'));
        $embed->url($github_release->getDownloadUrl());
        $embed->thumbnail($_ENV['APP_ROOT_URL'] . '/img/download.png');
        $embed->footer(Helper\FormatHelper::formatBytes($github_release->getSizeInBytes()));
        $embed->description('A new game update!');

        // Send the embed
        return $this->sendEmbed($embed, 'New game update!');
    }

    /**
     * @param array<string, mixed> $stream
     */
    public function notifyTwitchStream(array $stream, ?array $user = null): bool
    {
        if ($this->streams_webhook === null) {
            return false;
        }

        // Get language
        $language_code   = \strtolower($stream['language'] ?? 'xx');
        $language_string = null;
        if ($language_code !== '' && \strlen($language_code) < 10) {
            try {
                $language_flag   = Config::get('language_flag.' . $language_code);
                $language_name   = Config::get('language_name.' . $language_code);
                $language_string = $language_flag . ' ' . $language_name;
            } catch (ConfigException $ex) {
                $language_string = \strtoupper($language_code);
            }
        }

        $username   = $stream['user_name']  ?? $user['display_name'] ?? 'Unknown Streamer';
        $user_login = $stream['user_login'] ?? $user['login'] ?? '';
        $title      = $stream['title']      ?? 'Live Stream';
        $game_name  = $stream['game_name']  ?? 'Unknown';
        $stream_url = 'https://twitch.tv/' . $user_login;

        // Replace template placeholders in Twitch thumbnail URL
        $thumbnail = $stream['thumbnail_url'] ?? '';
        $thumbnail = \str_replace(['{width}', '{height}'], ['1280', '720'], $thumbnail);

        // Create embed
        $embed = new Embed();
        $embed->title($title);
        $embed->url($stream_url);
        $embed->author($username, $stream_url, $user['profile_image_url'] ?? '');
        $embed->color('6441a5'); // Twitch Purple hex color
        $embed->footer('Live on Twitch!');
        $embed->timestamp(new \DateTime('now')->format('Y-m-d H:i'));

        // Add stream thumbnail
        if (!empty($thumbnail)) {
            $embed->image($thumbnail . '?' . \md5((string) \time())); // bypass cache
        }

        // Add little thumbnail containing a "LIVE" icon
        $embed->thumbnail($_ENV['APP_ROOT_URL'] . '/img/twitch-live.png');

        // Add fields
        $embed->field('Game', $game_name, true);
        $embed->field('Language', $language_string ?? 'Unknown', true);

        return $this->sendStreamsEmbed($embed, \sprintf('**%s** just went live streaming **%s**!', $username, $game_name));
    }
}
