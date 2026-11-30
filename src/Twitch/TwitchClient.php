<?php

namespace App\Twitch;

use App\Twitch\Enum\TwitchGame;
use GuzzleHttp\Client;

class TwitchClient
{
    private Client $client;
    private string $client_id;
    private string $client_secret;
    private ?string $access_token = null;

    public function __construct()
    {
        $this->client_id     = $_ENV['APP_OAUTH_TWITCH_CLIENT_ID']     ?? '';
        $this->client_secret = $_ENV['APP_OAUTH_TWITCH_CLIENT_SECRET'] ?? '';
        $this->client        = new Client(['base_uri' => 'https://api.twitch.tv/']);
    }

    private function getAccessToken(): string
    {
        if ($this->access_token === null) {
            $auth_response = $this->client->post('https://id.twitch.tv/oauth2/token', [
                'form_params' => [
                    'client_id'     => $this->client_id,
                    'client_secret' => $this->client_secret,
                    'grant_type'    => 'client_credentials',
                ],
            ]);

            $auth_data          = \json_decode((string) $auth_response->getBody(), true);
            $this->access_token = $auth_data['access_token'];
        }

        return $this->access_token;
    }

    /**
     * @return array<string, string>
     */
    private function getHeaders(): array
    {
        return [
            'Client-Id'     => $this->client_id,
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
        ];
    }

    public function getStreams(TwitchGame $game = TwitchGame::DUNGEON_KEEPER_1): array
    {
        $streams = [];
        $cursor  = null;

        do {
            $query = [
                'game_id' => (string) $game->value,
                'first'   => 100,
            ];

            if ($cursor !== null) {
                $query['after'] = $cursor;
            }

            $response = $this->client->get('helix/streams', [
                'headers' => $this->getHeaders(),
                'query'   => $query,
            ]);

            $data = \json_decode((string) $response->getBody(), true);

            if (!empty($data['data'])) {
                \array_push($streams, ...$data['data']);
            }

            $cursor = $data['pagination']['cursor'] ?? null;

        } while ($cursor !== null);

        return $streams;
    }

    public function getUser(string $user_id): ?array
    {
        $response = $this->client->get('helix/users', [
            'headers' => $this->getHeaders(),
            'query'   => [
                'id' => $user_id,
            ],
        ]);

        $data = \json_decode((string) $response->getBody(), true);

        return $data['data'][0] ?? null;
    }
}
