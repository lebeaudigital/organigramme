<?php
/**
 * Aperçu HTML d'un organigramme non encore enregistré.
 *
 * POST /organigramme/v1/preview
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_API_Preview {

    public static function register(): void {
        register_rest_route(Organigramme_API_Routes::NAMESPACE, '/preview', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'preview'],
            'permission_callback' => [Organigramme_API_Routes::class, 'can_manage'],
        ]);
    }

    public static function preview(WP_REST_Request $request): WP_REST_Response {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = [];
        }

        $html = Organigramme_Renderer::render($params, [
            'preview' => true,
            'print' => false,
        ]);

        return new WP_REST_Response(['html' => $html]);
    }
}
