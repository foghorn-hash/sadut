<?php
/**
 * Plugin Name: OpenAI Satugeneraattori
 * Plugin URI: https://example.com/openai-satugeneraattori
 * Description: Generoi ajastetusti viisi suomenkielista lastensatua satunnaisilla aiheilla ja luo jokaiseen aiheeseen sopivan kuvan OpenAI:n avulla.
 * Version: 1.0.0
 * Author: GitHub Copilot
 * Text Domain: openai-satugeneraattori
 */

if (!defined('ABSPATH')) {
    exit;
}

final class OpenAI_Satugeneraattori
{
    private const OPTION_KEY = 'oasg_settings';
    private const CRON_HOOK = 'oasg_generate_stories_event';
    private const NONCE_ACTION = 'oasg_generate_now';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_admin_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action(self::CRON_HOOK, [$this, 'run_generation_job']);

        add_filter('cron_schedules', [$this, 'add_cron_schedules']);
        add_action('update_option_' . self::OPTION_KEY, [$this, 'reschedule_on_settings_change'], 10, 2);

        add_action('admin_post_oasg_generate_now', [$this, 'handle_manual_generation']);
    }

    public static function activate(): void
    {
        $instance = new self();
        $instance->schedule_event_if_missing();
    }

    public static function deactivate(): void
    {
        $timestamp = wp_next_scheduled(self::CRON_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }
    }

    public function add_cron_schedules(array $schedules): array
    {
        $schedules['oasg_every_30_minutes'] = [
            'interval' => 30 * MINUTE_IN_SECONDS,
            'display'  => __('30 minuutin valein', 'openai-satugeneraattori'),
        ];

        return $schedules;
    }

    public function register_admin_page(): void
    {
        add_options_page(
            __('OpenAI Satugeneraattori', 'openai-satugeneraattori'),
            __('OpenAI Satugeneraattori', 'openai-satugeneraattori'),
            'manage_options',
            'openai-satugeneraattori',
            [$this, 'render_admin_page']
        );
    }

    public function register_settings(): void
    {
        register_setting(self::OPTION_KEY, self::OPTION_KEY, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_settings'],
            'default'           => $this->default_settings(),
        ]);

        add_settings_section(
            'oasg_main_section',
            __('Yleiset asetukset', 'openai-satugeneraattori'),
            function (): void {
                echo '<p>' . esc_html__('Aseta OpenAI API-avain ja valitse, kuinka usein satuja luodaan.', 'openai-satugeneraattori') . '</p>';
            },
            self::OPTION_KEY
        );

        add_settings_field(
            'api_key',
            __('OpenAI API-avain', 'openai-satugeneraattori'),
            [$this, 'render_api_key_field'],
            self::OPTION_KEY,
            'oasg_main_section'
        );

        add_settings_field(
            'cron_interval',
            __('Ajastusvali', 'openai-satugeneraattori'),
            [$this, 'render_interval_field'],
            self::OPTION_KEY,
            'oasg_main_section'
        );

        add_settings_field(
            'posts_per_run',
            __('Satuja per ajo', 'openai-satugeneraattori'),
            [$this, 'render_posts_per_run_field'],
            self::OPTION_KEY,
            'oasg_main_section'
        );

        add_settings_field(
            'post_status',
            __('Julkaisun tila', 'openai-satugeneraattori'),
            [$this, 'render_post_status_field'],
            self::OPTION_KEY,
            'oasg_main_section'
        );

        add_settings_field(
            'text_model',
            __('Tekstimalli', 'openai-satugeneraattori'),
            [$this, 'render_text_model_field'],
            self::OPTION_KEY,
            'oasg_main_section'
        );

        add_settings_field(
            'image_model',
            __('Kuvamalli', 'openai-satugeneraattori'),
            [$this, 'render_image_model_field'],
            self::OPTION_KEY,
            'oasg_main_section'
        );
    }

    public function sanitize_settings(array $input): array
    {
        $defaults = $this->default_settings();

        $settings = [
            'api_key'       => sanitize_text_field($input['api_key'] ?? $defaults['api_key']),
            'cron_interval' => sanitize_key($input['cron_interval'] ?? $defaults['cron_interval']),
            'posts_per_run' => absint($input['posts_per_run'] ?? $defaults['posts_per_run']),
            'post_status'   => sanitize_key($input['post_status'] ?? $defaults['post_status']),
            'text_model'    => sanitize_text_field($input['text_model'] ?? $defaults['text_model']),
            'image_model'   => sanitize_text_field($input['image_model'] ?? $defaults['image_model']),
        ];

        $valid_intervals = ['hourly', 'twicedaily', 'daily', 'oasg_every_30_minutes'];
        if (!in_array($settings['cron_interval'], $valid_intervals, true)) {
            $settings['cron_interval'] = $defaults['cron_interval'];
        }

        if ($settings['posts_per_run'] < 1 || $settings['posts_per_run'] > 10) {
            $settings['posts_per_run'] = 5;
        }

        if (!in_array($settings['post_status'], ['draft', 'publish'], true)) {
            $settings['post_status'] = 'draft';
        }

        if ($settings['api_key'] !== '' && strpos($settings['api_key'], 'sk-') !== 0) {
            add_settings_error(
                self::OPTION_KEY,
                'oasg_api_key_warning',
                __('API-avain ei nayta tavalliselta OpenAI-avaimelta. Tarkista avain.', 'openai-satugeneraattori'),
                'warning'
            );
        }

        return $settings;
    }

    public function render_admin_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = $this->get_settings();
        $next_run = wp_next_scheduled(self::CRON_HOOK);
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('OpenAI Satugeneraattori', 'openai-satugeneraattori'); ?></h1>
            <p>
                <?php echo esc_html__('Plugini luo automaattisesti lastensatuja satunnaisilla aiheilla ja liittaa jokaiseen OpenAI:lla luodun kuvan.', 'openai-satugeneraattori'); ?>
            </p>

            <?php settings_errors(self::OPTION_KEY); ?>

            <form method="post" action="options.php">
                <?php
                settings_fields(self::OPTION_KEY);
                do_settings_sections(self::OPTION_KEY);
                submit_button(__('Tallenna asetukset', 'openai-satugeneraattori'));
                ?>
            </form>

            <hr />

            <h2><?php echo esc_html__('Ajastuksen tila', 'openai-satugeneraattori'); ?></h2>
            <p>
                <?php
                if ($next_run) {
                    /* translators: %s: datetime */
                    printf(
                        esc_html__('Seuraava automaattinen ajo: %s', 'openai-satugeneraattori'),
                        esc_html(date_i18n('d.m.Y H:i:s', $next_run))
                    );
                } else {
                    echo esc_html__('Ajastusta ei ole asetettu. Tallenna asetukset uudelleen.', 'openai-satugeneraattori');
                }
                ?>
            </p>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="oasg_generate_now" />
                <?php wp_nonce_field(self::NONCE_ACTION); ?>
                <?php submit_button(__('Generoi nyt heti', 'openai-satugeneraattori'), 'secondary'); ?>
            </form>

            <p>
                <?php
                echo esc_html__('Nykyinen asetus: ', 'openai-satugeneraattori');
                echo '<strong>' . esc_html((string) $settings['posts_per_run']) . '</strong> ';
                echo esc_html__('satua per ajo.', 'openai-satugeneraattori');
                ?>
            </p>
        </div>
        <?php
    }

    public function render_api_key_field(): void
    {
        $settings = $this->get_settings();
        ?>
        <input
            type="password"
            name="<?php echo esc_attr(self::OPTION_KEY); ?>[api_key]"
            value="<?php echo esc_attr($settings['api_key']); ?>"
            class="regular-text"
            autocomplete="off"
        />
        <p class="description">
            <?php echo esc_html__('OpenAI API-avain muodossa sk-... Tallennetaan WordPressin asetuksiin.', 'openai-satugeneraattori'); ?>
        </p>
        <?php
    }

    public function render_interval_field(): void
    {
        $settings = $this->get_settings();
        $options = [
            'oasg_every_30_minutes' => __('30 minuuttia', 'openai-satugeneraattori'),
            'hourly'                => __('1 tunti', 'openai-satugeneraattori'),
            'twicedaily'            => __('12 tuntia', 'openai-satugeneraattori'),
            'daily'                 => __('24 tuntia', 'openai-satugeneraattori'),
        ];
        ?>
        <select name="<?php echo esc_attr(self::OPTION_KEY); ?>[cron_interval]">
            <?php foreach ($options as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($settings['cron_interval'], $value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    public function render_posts_per_run_field(): void
    {
        $settings = $this->get_settings();
        ?>
        <input
            type="number"
            min="1"
            max="10"
            name="<?php echo esc_attr(self::OPTION_KEY); ?>[posts_per_run]"
            value="<?php echo esc_attr((string) $settings['posts_per_run']); ?>"
        />
        <p class="description">
            <?php echo esc_html__('Aseta arvoksi 5, jos haluat aina viisi satua per ajo.', 'openai-satugeneraattori'); ?>
        </p>
        <?php
    }

    public function render_post_status_field(): void
    {
        $settings = $this->get_settings();
        ?>
        <select name="<?php echo esc_attr(self::OPTION_KEY); ?>[post_status]">
            <option value="draft" <?php selected($settings['post_status'], 'draft'); ?>>
                <?php echo esc_html__('Luonnos', 'openai-satugeneraattori'); ?>
            </option>
            <option value="publish" <?php selected($settings['post_status'], 'publish'); ?>>
                <?php echo esc_html__('Julkaise suoraan', 'openai-satugeneraattori'); ?>
            </option>
        </select>
        <?php
    }

    public function render_text_model_field(): void
    {
        $settings = $this->get_settings();
        ?>
        <input
            type="text"
            name="<?php echo esc_attr(self::OPTION_KEY); ?>[text_model]"
            value="<?php echo esc_attr($settings['text_model']); ?>"
            class="regular-text"
        />
        <p class="description">
            <?php echo esc_html__('Esim. gpt-4.1-mini', 'openai-satugeneraattori'); ?>
        </p>
        <?php
    }

    public function render_image_model_field(): void
    {
        $settings = $this->get_settings();
        ?>
        <input
            type="text"
            name="<?php echo esc_attr(self::OPTION_KEY); ?>[image_model]"
            value="<?php echo esc_attr($settings['image_model']); ?>"
            class="regular-text"
        />
        <p class="description">
            <?php echo esc_html__('Esim. gpt-image-1', 'openai-satugeneraattori'); ?>
        </p>
        <?php
    }

    public function reschedule_on_settings_change($old_value, $new_value): void
    {
        $old_interval = is_array($old_value) ? ($old_value['cron_interval'] ?? '') : '';
        $new_interval = is_array($new_value) ? ($new_value['cron_interval'] ?? '') : '';

        if ($old_interval !== $new_interval) {
            $timestamp = wp_next_scheduled(self::CRON_HOOK);
            if ($timestamp) {
                wp_unschedule_event($timestamp, self::CRON_HOOK);
            }

            $this->schedule_event_if_missing();
        }
    }

    public function handle_manual_generation(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Ei oikeuksia.', 'openai-satugeneraattori'));
        }

        check_admin_referer(self::NONCE_ACTION);

        $result = $this->run_generation_job();
        $status = empty($result['errors']) ? 'success' : 'warning';
        $created = (int) ($result['created'] ?? 0);
        $errors = count($result['errors'] ?? []);

        $message = sprintf(
            /* translators: 1: number of created posts, 2: number of errors */
            __('Valmis. Luotuja satuja: %1$d. Virheita: %2$d.', 'openai-satugeneraattori'),
            $created,
            $errors
        );

        $redirect_url = add_query_arg([
            'page'         => 'openai-satugeneraattori',
            'oasg_notice'  => rawurlencode($message),
            'oasg_status'  => $status,
        ], admin_url('options-general.php'));

        wp_safe_redirect($redirect_url);
        exit;
    }

    public function run_generation_job(): array
    {
        $settings = $this->get_settings();
        $api_key = trim((string) $settings['api_key']);

        if ($api_key === '') {
            return [
                'created' => 0,
                'errors'  => [__('API-avain puuttuu.', 'openai-satugeneraattori')],
            ];
        }

        $count = max(1, (int) $settings['posts_per_run']);
        $post_status = $settings['post_status'];

        $result = [
            'created' => 0,
            'errors'  => [],
        ];

        for ($i = 0; $i < $count; $i++) {
            $topic = $this->random_topic();
            $story = $this->generate_story($api_key, $settings['text_model'], $topic);

            if (is_wp_error($story)) {
                $result['errors'][] = $story->get_error_message();
                continue;
            }

            $post_id = wp_insert_post([
                'post_type'    => 'post',
                'post_title'   => wp_strip_all_tags($story['title']),
                'post_content' => wp_kses_post($story['content_html']),
                'post_excerpt' => sanitize_text_field($story['excerpt']),
                'post_status'  => $post_status,
                'post_category'=> [$this->ensure_story_category()],
                'tags_input'   => ['lastensadut', sanitize_text_field($topic)],
            ], true);

            if (is_wp_error($post_id)) {
                $result['errors'][] = $post_id->get_error_message();
                continue;
            }

            $image_id = $this->generate_and_attach_image(
                $api_key,
                $settings['image_model'],
                $story['image_prompt'],
                (int) $post_id,
                $story['title']
            );

            if (is_wp_error($image_id)) {
                $result['errors'][] = sprintf(
                    '%s (%s)',
                    __('Kuvan generointi epaonnistui', 'openai-satugeneraattori'),
                    $image_id->get_error_message()
                );
            }

            $result['created']++;
        }

        update_option('oasg_last_run', [
            'time'   => time(),
            'result' => $result,
        ], false);

        return $result;
    }

    private function schedule_event_if_missing(): void
    {
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            $settings = $this->get_settings();
            $interval = $settings['cron_interval'];
            wp_schedule_event(time() + 60, $interval, self::CRON_HOOK);
        }
    }

    private function get_settings(): array
    {
        $defaults = $this->default_settings();
        $saved = get_option(self::OPTION_KEY, []);

        if (!is_array($saved)) {
            $saved = [];
        }

        return wp_parse_args($saved, $defaults);
    }

    private function default_settings(): array
    {
        return [
            'api_key'       => '',
            'cron_interval' => 'daily',
            'posts_per_run' => 5,
            'post_status'   => 'draft',
            'text_model'    => 'gpt-4.1-mini',
            'image_model'   => 'gpt-image-1',
        ];
    }

    private function random_topic(): string
    {
        $places = ['taikametsa', 'kuutamolinna', 'sateenkaarisilta', 'pilviluola', 'merensyvyyden puutarha'];
        $heroes = ['pieni kettutytto', 'rohkea siili', 'haaveileva pöllö', 'ystavallinen lohikaarme', 'utelias pupu'];
        $themes = ['ystavyys', 'rohkeus', 'jakaminen', 'uuden oppiminen', 'luonnon suojelu'];

        $place = $places[array_rand($places)];
        $hero = $heroes[array_rand($heroes)];
        $theme = $themes[array_rand($themes)];

        return sprintf('%s %s - teemana %s', $hero, $place, $theme);
    }

    private function generate_story(string $api_key, string $model, string $topic)
    {
        $prompt = "Kirjoita yksi uusi suomenkielinen lastensatu aiheesta: {$topic}. "
            . 'Satu sopii 4-9 vuotiaille. Savy: lempea, turvallinen, opettavainen. '
            . 'Pituus: noin 500-700 sanaa. Sisallyta selkea alku, keskikohta ja loppu. '
            . 'Palauta vain validi JSON-rakenne muodossa: '
            . '{"title":"...","excerpt":"...","content_html":"<p>...</p>","image_prompt":"..."}. '
            . 'content_html saa sisaltaa vain turvallista HTML:aa (p, h2, ul, li, strong, em). '
            . 'image_prompt kuvaa lapsiystavallista kuvituskohtaa samasta sadusta.';

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 120,
            'body'    => wp_json_encode([
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Olet lasten satuja kirjoittava avustaja. Palauta aina vain pyydetty JSON.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
                'temperature' => 0.9,
                'response_format' => ['type' => 'json_object'],
            ]),
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code < 200 || $code >= 300) {
            return new WP_Error('oasg_openai_text_error', 'OpenAI tekstikutsu epaonnistui: HTTP ' . $code . ' - ' . $body);
        }

        $json = json_decode($body, true);
        $content = $json['choices'][0]['message']['content'] ?? '';
        $story = json_decode((string) $content, true);

        if (!is_array($story)) {
            return new WP_Error('oasg_story_parse_error', __('Satuvastauksen kasittely epaonnistui.', 'openai-satugeneraattori'));
        }

        $title = sanitize_text_field($story['title'] ?? 'Uusi lastensatu');
        $excerpt = sanitize_text_field($story['excerpt'] ?? 'Lumoava satuhetki.');
        $content_html = wp_kses_post((string) ($story['content_html'] ?? ''));
        $image_prompt = sanitize_text_field($story['image_prompt'] ?? 'Lapsiystavallinen satukuvitus.');

        if ($content_html === '') {
            return new WP_Error('oasg_empty_story', __('Satu oli tyhja.', 'openai-satugeneraattori'));
        }

        return [
            'title' => $title,
            'excerpt' => $excerpt,
            'content_html' => $content_html,
            'image_prompt' => $image_prompt,
        ];
    }

    private function generate_and_attach_image(string $api_key, string $model, string $prompt, int $post_id, string $title)
    {
        $response = wp_remote_post('https://api.openai.com/v1/images/generations', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 120,
            'body'    => wp_json_encode([
                'model'  => $model,
                'prompt' => $prompt,
                'size'   => '1536x1024',
            ]),
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code < 200 || $code >= 300) {
            return new WP_Error('oasg_openai_image_error', 'OpenAI kuvakutsu epaonnistui: HTTP ' . $code . ' - ' . $body);
        }

        $json = json_decode($body, true);
        $b64 = $json['data'][0]['b64_json'] ?? '';

        if (!$b64) {
            return new WP_Error('oasg_missing_image', __('Kuvadata puuttuu vastauksesta.', 'openai-satugeneraattori'));
        }

        $binary = base64_decode($b64, true);
        if ($binary === false) {
            return new WP_Error('oasg_invalid_image', __('Kuvan base64-koodaus oli virheellinen.', 'openai-satugeneraattori'));
        }

        $slug = sanitize_title($title) ?: 'lastensatu-kuva';
        $filename = $slug . '-' . wp_generate_password(6, false, false) . '.png';

        $upload = wp_upload_bits($filename, null, $binary);

        if (!empty($upload['error'])) {
            return new WP_Error('oasg_upload_failed', $upload['error']);
        }

        $filetype = wp_check_filetype($upload['file']);

        $attachment = [
            'post_mime_type' => $filetype['type'] ?? 'image/png',
            'post_title'     => sanitize_text_field($title . ' kuvitus'),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = wp_insert_attachment($attachment, $upload['file'], $post_id, true);

        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }

        $attach_data = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        wp_update_attachment_metadata($attachment_id, $attach_data);

        set_post_thumbnail($post_id, (int) $attachment_id);

        return (int) $attachment_id;
    }

    private function ensure_story_category(): int
    {
        $name = __('Lastensadut', 'openai-satugeneraattori');
        $term = term_exists($name, 'category');

        if (!$term) {
            $term = wp_insert_term($name, 'category', [
                'slug' => 'lastensadut',
            ]);
        }

        if (is_wp_error($term) || !is_array($term)) {
            return (int) get_option('default_category', 1);
        }

        return (int) ($term['term_id'] ?? get_option('default_category', 1));
    }
}

$openai_satugeneraattori = new OpenAI_Satugeneraattori();
register_activation_hook(__FILE__, ['OpenAI_Satugeneraattori', 'activate']);
register_deactivation_hook(__FILE__, ['OpenAI_Satugeneraattori', 'deactivate']);

add_action('admin_notices', static function (): void {
    if (!is_admin() || !current_user_can('manage_options')) {
        return;
    }

    if (!isset($_GET['page']) || $_GET['page'] !== 'openai-satugeneraattori') {
        return;
    }

    if (empty($_GET['oasg_notice'])) {
        return;
    }

    $status = isset($_GET['oasg_status']) ? sanitize_key((string) $_GET['oasg_status']) : 'info';
    $class = $status === 'success' ? 'notice notice-success' : 'notice notice-warning';

    echo '<div class="' . esc_attr($class) . '"><p>' . esc_html(rawurldecode((string) $_GET['oasg_notice'])) . '</p></div>';
});
