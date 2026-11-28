<?php
/**
 * Lecture de la dernière release GitHub du plugin.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_API_GitHub {

    /**
     * @return array{release: ?object, error: string}
     */
    public function latest_release(): array {
        $response = $this->get($this->latest_release_url());
        if (is_wp_error($response)) {
            return [
                'release' => null,
                'error' => $response->get_error_message(),
            ];
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code !== 200) {
            return [
                'release' => null,
                'error' => 'HTTP ' . $code,
            ];
        }

        $data = json_decode((string) wp_remote_retrieve_body($response));
        if (!is_object($data) || !isset($data->tag_name) || (string) $data->tag_name === '') {
            return [
                'release' => null,
                'error' => __('Réponse GitHub invalide.', 'organigramme'),
            ];
        }

        return [
            'release' => $data,
            'error' => '',
        ];
    }

    private function latest_release_url(): string {
        $user = defined('ORGANIGRAMME_GITHUB_USER') ? (string) ORGANIGRAMME_GITHUB_USER : 'lebeaudigital';
        $repo = defined('ORGANIGRAMME_GITHUB_REPO') ? (string) ORGANIGRAMME_GITHUB_REPO : 'organigramme';

        return 'https://api.github.com/repos/' . rawurlencode($user) . '/' . rawurlencode($repo) . '/releases/latest';
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    private function get(string $url) {
        $args = [
            'timeout' => 15,
            'headers' => [
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'Organigramme-Updater',
            ],
        ];

        $response = wp_remote_get($url, $args);
        if (!is_wp_error($response)) {
            return $response;
        }

        // MAMP local : le certificat du système n'est pas toujours reconnu.
        $args['sslverify'] = false;
        return wp_remote_get($url, $args);
    }
}
