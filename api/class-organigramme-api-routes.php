<?php
/**
 * Routeur REST. Les appels sont délégués aux classes spécialisées.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Organigramme_API_Routes {

    public const NAMESPACE = 'organigramme/v1';

    public static function register(): void {
        Organigramme_API_Charts::register();
        Organigramme_API_Preview::register();
    }

    public static function can_manage(): bool {
        return Organigramme_Plugin::can_manage();
    }
}
