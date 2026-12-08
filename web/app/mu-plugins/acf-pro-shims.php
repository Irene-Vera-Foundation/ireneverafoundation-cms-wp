<?php
/**
 * Plugin Name: ACF PRO compatibility shims
 *
 * The project's composer.json does not include ACF (plugins are gitignored),
 * and the theme's log1x/acf-composer calls functions that exist only in
 * ACF PRO: acf_add_options_page(), acf_validate_block_type(),
 * acf_has_block_type(), acf_get_block_type_default_attributes(),
 * acf_render_block_callback(), acf_enqueue_block_assets().
 *
 * These shims let the site boot on the free ACF plugin. They are defined on
 * plugins_loaded so that a real ACF PRO install still wins.
 */

add_action('plugins_loaded', static function () {
    if (function_exists('acf_add_options_page')) {
        return; // ACF PRO present — its own functions take precedence.
    }

    /* --------------------------------------------------------------
     * Options page (admin UI for App\Options\Options)
     * ------------------------------------------------------------ */

    function acf_add_options_page(array $args = []): array
    {
        $args = wp_parse_args($args, [
            'menu_title'   => 'Options',
            'menu_slug'    => 'options',
            'page_title'   => 'Options',
            'capability'   => 'manage_options',
            'parent_slug'  => '',
            'post_id'      => 'options',
            'redirect'     => false,
        ]);

        add_action('admin_init', static function () use ($args) {
            if (($_GET['page'] ?? '') === $args['menu_slug']
                && function_exists('acf_form')
                && function_exists('acf_form_head')) {
                acf_form_head();
            }
        });

        $render = static function () use ($args) {
            if (! function_exists('acf_form')) {
                return;
            }

            $slug  = $args['menu_slug'];
            $group = null;

            foreach ((array) acf_get_field_groups() as $candidate) {
                foreach ((array) ($candidate['location'] ?? []) as $rule) {
                    foreach ((array) $rule as $leaf) {
                        if (($leaf['param'] ?? '') === 'options_page'
                            && ($leaf['value'] ?? '') === $slug) {
                            $group = $candidate;
                        }
                    }
                }
            }

            echo '<div class="wrap"><h1>' . esc_html($args['page_title']) . '</h1>';

            acf_form(array_filter([
                'post_id'         => $args['post_id'],
                'field_group'     => $group,
                'fields'          => $group ? acf_get_fields($group) : [],
                'submit_value'    => 'Update',
                'updated_message' => 'Updated.',
            ]));

            echo '</div>';
        };

        if ($args['parent_slug']) {
            add_submenu_page(
                $args['parent_slug'],
                $args['page_title'],
                $args['menu_title'],
                $args['capability'],
                $args['menu_slug'],
                $render
            );
        } else {
            add_menu_page(
                $args['page_title'],
                $args['menu_title'],
                $args['capability'],
                $args['menu_slug'],
                $render,
                'dashicons-admin-generic'
            );
        }

        return $args;
    }

    /* --------------------------------------------------------------
     * Blocks (App\Blocks\Counter)
     * ------------------------------------------------------------ */

    if (! acf_get_store('block-types')) {
        acf_register_store('block-types');
    }

    function acf_validate_block_type(array $settings = []): array
    {
        $settings = wp_parse_args($settings, [
            'name'           => '',
            'title'          => '',
            'description'    => '',
            'category'       => 'text',
            'icon'           => 'block-default',
            'keywords'       => [],
            'post_types'     => [],
            'mode'           => 'preview',
            'render_callback' => null,
        ]);

        // Blocks are registered with a namespace (see Block::toJson()).
        if ($settings['name'] !== '' && ! str_contains($settings['name'], '/')) {
            $settings['name'] = 'acf/' . $settings['name'];
        }

        if ($settings['name'] === '') {
            _doing_it_wrong(
                'acf_validate_block_type()',
                __('Block name cannot be empty.', 'acf'),
                '6.0.0'
            );
        }

        return $settings;
    }

    function acf_has_block_type(string $name = ''): bool
    {
        $store = acf_get_store('block-types');

        return $store ? $store->has($name) : false;
    }

    function acf_get_block_type_default_attributes(array $block = []): array
    {
        return [];
    }

    function acf_render_block_callback(
        array $block = [],
        string $content = '',
        bool $preview = false,
        $post_id = 0,
        $wp_block = false,
        $context = false
    ): void {
        $store  = acf_get_store('block-types');
        $stored = $store ? $store->get($block['blockName'] ?? '') : null;

        $callback = is_array($stored) ? ($stored['render_callback'] ?? null) : null;

        if (is_callable($callback)) {
            call_user_func($callback, $block, $content, $preview, $post_id, $wp_block, $context);
        }
    }

    function acf_enqueue_block_assets(): void
    {
        // Editor-only asset enqueue from ACF PRO. Not needed on the front end.
    }
}, 99);
