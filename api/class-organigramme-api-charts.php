<?php
/**
 * CRUD des organigrammes.
 *
 * GET    /organigramme/v1/charts
 * POST   /organigramme/v1/charts
 * POST   /organigramme/v1/charts/example
 * GET    /organigramme/v1/charts/{id}
 * PUT    /organigramme/v1/charts/{id}
 * DELETE /organigramme/v1/charts/{id}
 * POST   /organigramme/v1/charts/{id}/duplicate
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_API_Charts {

    public static function register(): void {
        $permission = [Organigramme_API_Routes::class, 'can_manage'];

        register_rest_route(Organigramme_API_Routes::NAMESPACE, '/charts', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'list_charts'],
                'permission_callback' => $permission,
            ],
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'create_chart'],
                'permission_callback' => $permission,
            ],
        ]);

        register_rest_route(Organigramme_API_Routes::NAMESPACE, '/charts/example', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'create_example'],
            'permission_callback' => $permission,
        ]);

        register_rest_route(Organigramme_API_Routes::NAMESPACE, '/charts/(?P<id>\d+)', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'get_chart'],
                'permission_callback' => $permission,
            ],
            [
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => [self::class, 'update_chart'],
                'permission_callback' => $permission,
            ],
            [
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => [self::class, 'delete_chart'],
                'permission_callback' => $permission,
            ],
        ]);

        register_rest_route(Organigramme_API_Routes::NAMESPACE, '/charts/(?P<id>\d+)/duplicate', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'duplicate_chart'],
            'permission_callback' => $permission,
        ]);
    }

    public static function list_charts(): WP_REST_Response {
        return new WP_REST_Response(Organigramme_Chart::summaries());
    }

    public static function get_chart(WP_REST_Request $request) {
        $chart = Organigramme_Chart::present((int) $request['id']);
        if ($chart === null) {
            return new WP_Error('organigramme_not_found', __('Organigramme introuvable.', 'organigramme'), ['status' => 404]);
        }
        return new WP_REST_Response($chart);
    }

    public static function create_chart(WP_REST_Request $request) {
        $params = self::params($request);
        $post_id = Organigramme_Chart::create(
            (string) ($params['title'] ?? ''),
            (string) ($params['status'] ?? 'publish'),
            $params
        );

        return self::respond_saved($post_id, 201);
    }

    public static function create_example(): WP_REST_Response|WP_Error {
        $post_id = Organigramme_Chart::create(
            __('Organigramme du club', 'organigramme'),
            'publish',
            Organigramme_Chart::example()
        );

        return self::respond_saved($post_id, 201);
    }

    public static function update_chart(WP_REST_Request $request) {
        $params = self::params($request);
        $post_id = Organigramme_Chart::update(
            (int) $request['id'],
            (string) ($params['title'] ?? ''),
            (string) ($params['status'] ?? 'publish'),
            $params
        );

        return self::respond_saved($post_id, 200);
    }

    public static function delete_chart(WP_REST_Request $request) {
        $deleted = Organigramme_Chart::trash((int) $request['id']);
        if (!$deleted) {
            return new WP_Error('organigramme_not_found', __('Organigramme introuvable.', 'organigramme'), ['status' => 404]);
        }
        return new WP_REST_Response(['deleted' => true]);
    }

    public static function duplicate_chart(WP_REST_Request $request) {
        $post_id = Organigramme_Chart::duplicate((int) $request['id']);
        return self::respond_saved($post_id, 201);
    }

    /**
     * @param int|WP_Error $post_id
     */
    private static function respond_saved($post_id, int $status) {
        if (is_wp_error($post_id)) {
            return $post_id;
        }

        $chart = Organigramme_Chart::present((int) $post_id);
        if ($chart === null) {
            return new WP_Error('organigramme_save_failed', __('Enregistrement impossible.', 'organigramme'), ['status' => 500]);
        }

        return new WP_REST_Response($chart, $status);
    }

    /**
     * @return array<string, mixed>
     */
    private static function params(WP_REST_Request $request): array {
        $params = $request->get_json_params();
        return is_array($params) ? $params : [];
    }
}
