<?php
/**
 * Plugin Name:     Universal REST Endpoint
 * Plugin URI:      https://github.com/yourname/universal-rest-endpoint
 * Description:     Универсальная точка входа для POST-запросов к любым плагинам.
/* Urep Endpoints: — не используется в самом плагине, но читается у подключаемых */
 * Version:         1.0.0
 * Author:          sergeyvladimirovich & Copilot
 * License:         GPL-3.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Автоматическая регистрация обработчиков
 * на основе заголовка "Urep Endpoints" в других плагинах.
 */
add_action( 'plugins_loaded', function() {
    if ( ! function_exists( 'get_plugins' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $all_plugins = get_plugins();

    foreach ( $all_plugins as $file => $meta ) {
        if ( empty( $meta['Urep Endpoints'] ) ) {
            continue;
        }

        $plugin_slug = dirname( $file );
        $actions     = array_map( 'trim', explode( ',', $meta['Urep Endpoints'] ) );

        foreach ( $actions as $action ) {
            $hook    = "urep_{$plugin_slug}_{$action}";
            $handler = "{$plugin_slug}_{$action}_handler";

            if ( is_callable( $handler ) ) {
                add_filter( $hook, $handler, 10, 3 );
            }
        }
    }
}, 5 );

/**
 * Регистрация REST-маршрута /wp-json/urep/v1/{plugin}/{action}
 */
add_action( 'rest_api_init', function() {
    register_rest_route(
        'urep/v1',
        '/(?P<plugin>[A-Za-z0-9_-]+)/(?P<action>[A-Za-z0-9_-]+)',
        [
            'methods'             => 'POST',
            'callback'            => 'urep_handle_request',
            'permission_callback' => '__return_true',  // здесь можно добавить свои проверки
        ]
    );
});

/**
 * Общий обработчик всех POST-запросов
 *
 * @param WP_REST_Request $request
 * @return WP_REST_Response|WP_Error
 */
function urep_handle_request( WP_REST_Request $request ) {
    $plugin = $request->get_param( 'plugin' );
    $action = $request->get_param( 'action' );
    $body   = $request->get_json_params();
    $hook   = "urep_{$plugin}_{$action}";

    if ( has_filter( $hook ) ) {
        $result = apply_filters( $hook, null, $body, $request );
        return rest_ensure_response( $result );
    }

    return new WP_Error(
        'urep_no_route',
        sprintf( 'Не найден обработчик для %s/%s', $plugin, $action ),
        [ 'status' => 404 ]
    );
}
