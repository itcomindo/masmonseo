<?php

/**
 * Plugin Name: Masmonseo Content Generator
 * Description: Plugin otomatisasi konten massal dengan UI Modern, Spintax, ACF Support, Preset Manager, dan Smart Delay.
 * Version: 2.2.0
 * Author: Masmonseo Engineer
 */

defined('ABSPATH') || exit;

class MasMonSeo_Generator
{

    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_menu_page']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);

        // AJAX Hooks
        add_action('wp_ajax_masmonseo_get_terms', [$this, 'ajax_get_terms']);
        add_action('wp_ajax_masmonseo_config', [$this, 'handle_config_ajax']);
    }

    public function register_menu_page()
    {
        add_menu_page(
            'Masmonseo Gen',
            'Masmonseo Gen',
            'manage_options',
            'masmonseo-generator',
            [$this, 'render_admin_page'],
            'dashicons-performance',
            6
        );
    }

    public function enqueue_assets($hook)
    {
        if ($hook !== 'toplevel_page_masmonseo-generator') {
            return;
        }
        wp_enqueue_media();
        // Versi aset saya naikkan agar cache browser refresh
        wp_enqueue_style('masmonseo-style', plugin_dir_url(__FILE__) . 'assets/css/style.css', [], '2.2.0');
        wp_enqueue_script('masmonseo-script', plugin_dir_url(__FILE__) . 'assets/js/script.js', ['jquery'], '2.2.0', true);
    }

    /**
     * AJAX: Handle Save, Load, Delete Config
     */
    public function handle_config_ajax()
    {
        check_ajax_referer('masmonseo_generate', '_nonce');

        $mode = sanitize_text_field($_POST['mode']);
        $presets = get_option('masmonseo_presets', []);

        if ($mode === 'save') {
            $name = sanitize_text_field($_POST['config_name']);
            if (empty($name)) wp_send_json_error('Nama konfigurasi wajib diisi!');

            $data = [
                'post_type'   => sanitize_text_field($_POST['post_type']),
                'title'       => sanitize_text_field($_POST['title']),
                'content'     => wp_kses_post($_POST['content']),
                'target_loop' => $_POST['target_loop'],
                'acf_map'     => $_POST['acf_map'],
                'images'      => sanitize_text_field($_POST['images']),
                'auto_tags'   => sanitize_text_field($_POST['auto_tags']),
                'categories'  => isset($_POST['categories']) ? $_POST['categories'] : []
            ];

            $presets[$name] = $data;
            update_option('masmonseo_presets', $presets);
            wp_send_json_success(['message' => 'Konfigurasi "' . $name . '" berhasil disimpan!', 'presets' => array_keys($presets)]);
        } elseif ($mode === 'load') {
            $name = sanitize_text_field($_POST['config_name']);
            if (isset($presets[$name])) {
                wp_send_json_success($presets[$name]);
            } else {
                wp_send_json_error('Konfigurasi tidak ditemukan.');
            }
        } elseif ($mode === 'delete') {
            $name = sanitize_text_field($_POST['config_name']);
            if (isset($presets[$name])) {
                unset($presets[$name]);
                update_option('masmonseo_presets', $presets);
                wp_send_json_success(['message' => 'Konfigurasi dihapus.', 'presets' => array_keys($presets)]);
            }
        }
    }

    public function ajax_get_terms()
    {
        $post_type = sanitize_text_field($_POST['post_type']);
        $taxonomies = get_object_taxonomies($post_type, 'objects');
        $html = '';
        $has_terms = false;
        $supports_tags = false;

        if (!empty($taxonomies)) {
            foreach ($taxonomies as $tax) {
                if ($tax->hierarchical) {
                    $terms = get_terms(['taxonomy' => $tax->name, 'hide_empty' => false]);
                    if (!empty($terms) && !is_wp_error($terms)) {
                        $has_terms = true;
                        $html .= '<div class="taxonomy-group"><h4>' . esc_html($tax->label) . '</h4><div class="checkbox-grid">';
                        foreach ($terms as $term) {
                            $html .= '<label><input type="checkbox" name="masmon_categories[' . $tax->name . '][]" value="' . $term->term_id . '"> ' . esc_html($term->name) . '</label>';
                        }
                        $html .= '</div></div>';
                    }
                } else {
                    $supports_tags = true;
                }
            }
        }
        wp_send_json_success(['html' => $html, 'has_terms' => $has_terms, 'supports_tags' => $supports_tags]);
    }

    // --- MAIN LOGIC GENERATE (MODIFIED WITH SMART DELAY) ---
    private function handle_post_request()
    {
        if (!isset($_POST['masmonseo_action']) || !wp_verify_nonce($_POST['_wpnonce'], 'masmonseo_generate')) return;

        // Pastikan script tidak timeout jika proses lama
        set_time_limit(0);

        $post_type = sanitize_text_field($_POST['masmon_post_type']);
        $target_loop = trim($_POST['masmon_target_loop']);
        $title_template = sanitize_text_field($_POST['masmon_title']);
        $content_template = $_POST['masmon_content'];
        $acf_map = trim($_POST['masmon_acf_map']);
        $image_ids_str = sanitize_text_field($_POST['masmon_featured_images']);
        $create_tags = isset($_POST['masmon_create_tags']);
        $categories = isset($_POST['masmon_categories']) ? $_POST['masmon_categories'] : [];
        $image_ids = !empty($image_ids_str) ? explode(',', $image_ids_str) : [];

        // 1. Bersihkan Data Loop untuk menghitung Total
        $rows = explode("\n", $target_loop);
        $rows = array_filter(array_map('trim', $rows)); // Hapus baris kosong
        $total_posts = count($rows);
        $count = 0;

        // 2. LOGIKA SMART DELAY
        // usleep menggunakan satuan mikrodethik (1 detik = 1.000.000)
        $delay_micros = 0;
        $status_msg = '';

        if ($total_posts > 50) {
            $delay_micros = 2000000; // 2 Detik
            $status_msg = 'Mode Santai (Delay 2s/post)';
        } elseif ($total_posts > 20) {
            $delay_micros = 1000000; // 1 Detik
            $status_msg = 'Mode Normal (Delay 1s/post)';
        } elseif ($total_posts > 5) {
            $delay_micros = 200000; // 0.2 Detik
            $status_msg = 'Mode Cepat (Delay 0.2s/post)';
        } else {
            $status_msg = 'Mode Kilat (No Delay)';
        }

        foreach ($rows as $row) {
            $cols = explode('|', $row);
            $data = [
                '[kota]' => isset($cols[0]) ? trim($cols[0]) : '',
                '[provinsi]' => isset($cols[1]) ? trim($cols[1]) : '',
                '[alamat]' => isset($cols[2]) ? trim($cols[2]) : '',
                '[kodepos]' => isset($cols[3]) ? trim($cols[3]) : '',
            ];

            $final_title = $this->process_content($title_template, $data);
            $final_content = $this->process_content($content_template, $data);

            $post_data = ['post_title' => $final_title, 'post_content' => $final_content, 'post_status' => 'publish', 'post_type' => $post_type];
            $post_id = wp_insert_post($post_data);

            if ($post_id) {
                $count++;
                if (!empty($categories)) {
                    foreach ($categories as $tax => $term_ids) {
                        $term_ids = array_map('intval', $term_ids);
                        wp_set_object_terms($post_id, $term_ids, $tax);
                    }
                }
                if (!empty($acf_map)) {
                    $acf_rows = explode("\n", $acf_map);
                    foreach ($acf_rows as $acf_row) {
                        $parts = explode('=', $acf_row, 2);
                        if (count($parts) == 2) {
                            $key = trim($parts[0]);
                            $val_template = trim($parts[1]);
                            $final_val = $this->process_content($val_template, $data);
                            if (function_exists('update_field')) {
                                update_field($key, $final_val, $post_id);
                            } else {
                                update_post_meta($post_id, $key, $final_val);
                            }
                        }
                    }
                }
                if (!empty($image_ids)) {
                    set_post_thumbnail($post_id, $image_ids[array_rand($image_ids)]);
                }
                if ($create_tags) {
                    $this->generate_random_tags($post_id, $post_type);
                }

                // 3. EKSEKUSI DELAY
                if ($delay_micros > 0) {
                    usleep($delay_micros);
                }
            }
        }

        echo '<div class="notice notice-success is-dismissible"><p><strong>Sukses!</strong> ' . $count . ' artikel berhasil digenerate. <small><em>(' . $status_msg . ')</em></small></p></div>';
    }

    private function generate_random_tags($post_id, $post_type)
    {
        $tags = [];
        for ($i = 1; $i <= 5; $i++) {
            $tags[] = 'Tag ' . rand(100, 999);
        }
        $taxonomies = get_object_taxonomies($post_type, 'names');
        $tag_tax = in_array('post_tag', $taxonomies) ? 'post_tag' : (in_array('portfolio_tag', $taxonomies) ? 'portfolio_tag' : '');
        if ($tag_tax) {
            wp_set_post_terms($post_id, $tags, $tag_tax);
        }
    }

    private function process_content($text, $data)
    {
        foreach ($data as $key => $val) {
            $text = str_replace($key, $val, $text);
        }
        while (preg_match('/\{([^{}]*)\}/', $text)) {
            $text = preg_replace_callback('/\{([^{}]*)\}/', function ($m) {
                $options = explode('|', $m[1]);
                return $options[array_rand($options)];
            }, $text);
        }
        return $text;
    }

    public function render_admin_page()
    {
        $this->handle_post_request();
        $post_types = get_post_types(['public' => true], 'objects');
        $presets = get_option('masmonseo_presets', []);
?>
        <div class="wrap masmon-wrap">
            <h1 class="wp-heading-inline">Masmonseo Content Generator</h1>
            <hr class="wp-header-end">

            <form method="post" action="">
                <?php wp_nonce_field('masmonseo_generate', '_wpnonce'); ?>
                <input type="hidden" name="masmonseo_action" value="1">

                <div class="masmon-grid">
                    <!-- Kolom Kiri -->
                    <div class="masmon-col-main">
                        <div class="masmon-card">
                            <h2 class="masmon-card-title">1. Konfigurasi Post</h2>
                            <div class="form-group">
                                <label for="masmon_post_type">Pilih Post Type</label>
                                <select name="masmon_post_type" id="masmon_post_type" class="widefat">
                                    <?php foreach ($post_types as $pt): ?>
                                        <option value="<?php echo esc_attr($pt->name); ?>" <?php selected($pt->name, 'post'); ?>><?php echo esc_html($pt->label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div id="category-container" class="form-group hidden">
                                <label>Pilih Kategori</label>
                                <div id="category-list" class="masmon-box-scroll"></div>
                            </div>
                        </div>

                        <div class="masmon-card">
                            <h2 class="masmon-card-title">2. Konten Artikel</h2>
                            <div class="form-group">
                                <label for="masmon_title">Judul Post (Spintax Support)</label>
                                <input type="text" name="masmon_title" id="masmon_title" class="widefat" placeholder="{Jasa|Layanan} Website di [kota]" required>
                            </div>
                            <div class="form-group">
                                <label>Isi Artikel</label>
                                <?php
                                wp_editor('', 'masmon_content', [
                                    'textarea_name' => 'masmon_content',
                                    'media_buttons' => true,
                                    'textarea_rows' => 15,
                                    'editor_class'  => 'widefat'
                                ]);
                                ?>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan -->
                    <div class="masmon-col-sidebar">
                        <div class="masmon-card highlight-card-green">
                            <h2 class="masmon-card-title">Manajemen Konfigurasi</h2>
                            <div class="form-group">
                                <label>Load Preset Tersimpan</label>
                                <div style="display:flex; gap:5px;">
                                    <select id="masmon_preset_list" class="widefat" style="margin-bottom:0;">
                                        <option value="">-- Pilih Konfigurasi --</option>
                                        <?php foreach ($presets as $name => $data): ?>
                                            <option value="<?php echo esc_attr($name); ?>"><?php echo esc_html($name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" id="btn-load-config" class="button button-secondary"><span class="dashicons dashicons-update"></span></button>
                                    <button type="button" id="btn-delete-config" class="button button-link-delete"><span class="dashicons dashicons-trash"></span></button>
                                </div>
                            </div>
                            <hr style="border: 0; border-top: 1px dashed #ccc; margin: 15px 0;">
                            <div class="form-group">
                                <label>Simpan Konfigurasi Saat Ini</label>
                                <div style="display:flex; gap:5px;">
                                    <input type="text" id="masmon_config_name" class="widefat" placeholder="Nama Preset" style="margin-bottom:0;">
                                    <button type="button" id="btn-save-config" class="button button-primary">Save</button>
                                </div>
                            </div>
                        </div>

                        <div class="masmon-card highlight-card">
                            <h2 class="masmon-card-title">3. Data Source</h2>
                            <div class="form-group">
                                <label for="masmon_target_loop">Target Loop Data</label>
                                <textarea name="masmon_target_loop" id="masmon_target_loop" class="widefat code-input" rows="8" placeholder="Bandung|Jawa Barat|Jl ABC|40000" required></textarea>
                            </div>
                            <div class="form-group">
                                <label for="masmon_acf_map">ACF Field Mapping</label>
                                <textarea name="masmon_acf_map" id="masmon_acf_map" class="widefat code-input" rows="5" placeholder="lokasi_kota=[kota]"></textarea>
                            </div>
                        </div>

                        <div class="masmon-card">
                            <h2 class="masmon-card-title">4. Media & Tags</h2>
                            <div class="form-group">
                                <label>Featured Image (Random)</label>
                                <div id="image-preview-container" class="image-grid"></div>
                                <button id="select-images-btn" class="button button-secondary">Pilih Gambar</button>
                                <input type="hidden" name="masmon_featured_images" id="masmon_featured_images">
                            </div>
                            <div id="tag-container" class="form-group hidden border-top">
                                <label for="masmon_create_tags" class="checkbox-label">
                                    <input type="checkbox" name="masmon_create_tags" id="masmon_create_tags" value="1">
                                    Auto Generate Tags (Random)
                                </label>
                            </div>
                        </div>

                        <div class="masmon-card action-card">
                            <button type="submit" id="btn-start" class="button button-primary button-large full-width" disabled>Start Generate Posts</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
<?php
    }
}

new MasMonSeo_Generator();
