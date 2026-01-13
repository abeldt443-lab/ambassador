<?php
/*
Plugin Name: Ambassador Mall
Description: Manage shops and floors for Ambassador Shopping Mall. Registers a 'shop' post type and a 'floor' taxonomy. Provides admin UI, floor icons, auto-generated floor menu, CSV import, shop logos, and sample data.
Version: 1.3.0
Author: Copilot (generated)
Text Domain: ambassador-mall
*/

if ( ! defined( 'ABSPATH' ) ) exit;

class AmbassadorMall {

    public function __construct() {
        add_action( 'init', array( $this, 'register_shop_cpt' ) );
        add_action( 'init', array( $this, 'register_floor_taxonomy' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_shop_meta_boxes' ) );
        add_action( 'save_post_shop', array( $this, 'save_shop_meta' ), 10, 2 );

        add_action( 'admin_menu', array( $this, 'register_admin_pages' ) );
        add_action( 'admin_post_ambassador_add_shop', array( $this, 'handle_add_shop' ) );
        add_action( 'admin_post_ambassador_rename_floor', array( $this, 'handle_rename_floor' ) );
        add_action( 'admin_post_ambassador_delete_shop', array( $this, 'handle_delete_shop' ) );
        add_action( 'admin_post_ambassador_import_samples', array( $this, 'handle_import_samples' ) );
        add_action( 'admin_post_ambassador_generate_floor_menu', array( $this, 'handle_generate_floor_menu' ) );
        add_action( 'admin_post_ambassador_import_csv', array( $this, 'handle_import_csv' ) );

        add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue' ) );

        add_shortcode( 'ambassador_floor', array( $this, 'shortcode_floor' ) );
        add_shortcode( 'ambassador_mall', array( $this, 'shortcode_mall_tabs' ) );

        register_activation_hook( __FILE__, array( $this, 'on_activation' ) );
    }

    public function register_shop_cpt() {
        $labels = array(
            'name' => 'Shops',
            'singular_name' => 'Shop',
            'add_new' => 'Add Shop',
            'add_new_item' => 'Add New Shop',
            'edit_item' => 'Edit Shop',
            'new_item' => 'New Shop',
            'view_item' => 'View Shop',
            'search_items' => 'Search Shops',
            'not_found' => 'No shops found',
            'not_found_in_trash' => 'No shops found in Trash',
        );

        $args = array(
            'labels' => $labels,
            'public' => true,
            'has_archive' => true,
            'rewrite' => array( 'slug' => 'shops' ),
            'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
            'show_in_rest' => true,
        );

        register_post_type( 'shop', $args );
    }

    public function register_floor_taxonomy() {
        $labels = array(
            'name' => 'Floors',
            'singular_name' => 'Floor',
            'search_items' => 'Search Floors',
            'all_items' => 'All Floors',
            'edit_item' => 'Edit Floor',
            'update_item' => 'Update Floor',
            'add_new_item' => 'Add New Floor',
            'new_item_name' => 'New Floor Name',
            'menu_name' => 'Floors',
        );

        $args = array(
            'hierarchical' => true,
            'labels' => $labels,
            'show_ui' => true,
            'show_in_rest' => true,
            'rewrite' => array( 'slug' => 'floor' ),
        );

        register_taxonomy( 'floor', array( 'shop' ), $args );
    }

    public function add_shop_meta_boxes() {
        add_meta_box( 'shop_phone', 'Phone Number', array( $this, 'render_phone_meta_box' ), 'shop', 'normal', 'high' );
        add_meta_box( 'shop_floor', 'Floor', array( $this, 'render_floor_meta_box' ), 'shop', 'side', 'default' );
        // Featured image handled by WP; ensure support 'thumbnail' in CPT supports it.
    }

    public function render_phone_meta_box( $post ) {
        wp_nonce_field( 'ambassador_shop_save', 'ambassador_shop_nonce' );
        $phone = get_post_meta( $post->ID, '_shop_phone', true );
        echo '<input type="text" style="width:100%;" name="shop_phone" value="'. esc_attr( $phone ) .'" placeholder="+1-555-555-0123" />';
        echo '<p class="description">Enter a phone number (clickable on frontend).</p>';
    }

    public function render_floor_meta_box( $post ) {
        $terms = get_terms( array(
            'taxonomy' => 'floor',
            'hide_empty' => false,
        ) );
        $current = wp_get_post_terms( $post->ID, 'floor', array( 'fields' => 'ids' ) );
        echo '<select name="shop_floor" style="width:100%;">';
        echo '<option value="">— Select floor —</option>';
        foreach ( $terms as $term ) {
            $sel = in_array( $term->term_id, (array) $current ) ? 'selected' : '';
            echo '<option value="' . esc_attr( $term->term_id ) . '" '. $sel .'>' . esc_html( $term->name ) . '</option>';
        }
        echo '</select>';
    }

    public function save_shop_meta( $post_id, $post ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! isset( $_POST['ambassador_shop_nonce'] ) || ! wp_verify_nonce( $_POST['ambassador_shop_nonce'], 'ambassador_shop_save' ) ) return;
        if ( $post->post_type !== 'shop' ) return;

        if ( isset( $_POST['shop_phone'] ) ) {
            $phone = sanitize_text_field( $_POST['shop_phone'] );
            update_post_meta( $post_id, '_shop_phone', $phone );
        }

        if ( isset( $_POST['shop_floor'] ) && $_POST['shop_floor'] !== '' ) {
            $term_id = intval( $_POST['shop_floor'] );
            wp_set_post_terms( $post_id, array( $term_id ), 'floor' );
        }
    }

    public function register_admin_pages() {
        add_menu_page( 'Mall Manager', 'Mall Manager', 'manage_options', 'ambassador-mall', array( $this, 'admin_page' ), 'dashicons-store', 26 );
    }

    public function admin_enqueue( $hook ) {
        // Only enqueue on our plugin admin page
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'ambassador-mall' ) {
            wp_enqueue_media();
            wp_enqueue_script( 'ambassador-mall-admin', plugin_dir_url( __FILE__ ) . 'js/admin.js', array( 'jquery' ), '1.0', true );
            wp_localize_script( 'ambassador-mall-admin', 'ambassadorMall', array(
                'uploadTitle' => __( 'Choose Floor Icon', 'ambassador-mall' ),
                'uploadButton' => __( 'Use this icon', 'ambassador-mall' ),
            ) );
            wp_enqueue_style( 'ambassador-mall-admin-css', plugin_dir_url( __FILE__ ) . 'css/admin.css', array(), '1.0' );
        }
    }

    public function admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        $action = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'dashboard';
        echo '<div class="wrap"><h1>Ambassador Mall Manager</h1>';
        echo '<h2 class="nav-tab-wrapper">';
        $tabs = array(
            'dashboard' => 'Dashboard',
            'add-shop' => 'Add Shop',
            'shops' => 'Shops',
            'floors' => 'Floors',
            'import' => 'Import'
        );
        foreach ( $tabs as $k => $label ) {
            $class = $k === $action ? 'nav-tab nav-tab-active' : 'nav-tab';
            echo '<a class="'. $class .'" href="?page=ambassador-mall&tab='. $k .'">'. $label .'</a>';
        }
        echo '</h2>';

        switch ( $action ) {
            case 'add-shop':
                $this->render_add_shop_form();
                break;
            case 'shops':
                $this->render_shops_list();
                break;
            case 'floors':
                $this->render_floors_manager();
                break;
            case 'import':
                $this->render_import_page();
                break;
            default:
                $this->render_dashboard();
        }

        echo '</div>';
    }

    private function render_dashboard() {
        echo '<h2>Overview</h2>';
        $counts = wp_count_posts( 'shop' );
        $total = intval( $counts->publish );
        echo '<p>Total shops: <strong>' . $total . '</strong></p>';
        $terms = get_terms( array( 'taxonomy' => 'floor', 'hide_empty' => false ) );
        echo '<ul>';
        foreach ( $terms as $t ) {
            $num = $t->count;
            echo '<li>' . esc_html( $t->name ) . ': ' . intval( $num ) . ' shop(s)</li>';
        }
        echo '</ul>';
    }

    private function render_add_shop_form() {
        ?>
        <h2>Add Shop</h2>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
            <?php wp_nonce_field( 'ambassador_admin_add_shop', 'ambassador_admin_nonce' ); ?>
            <input type="hidden" name="action" value="ambassador_add_shop" />
            <table class="form-table">
                <tr>
                    <th><label for="shop_title">Shop Name</label></th>
                    <td><input name="shop_title" id="shop_title" type="text" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="shop_description">Description</label></th>
                    <td><textarea name="shop_description" id="shop_description" rows="6" class="large-text"></textarea></td>
                </tr>
                <tr>
                    <th><label for="shop_phone">Phone</label></th>
                    <td><input name="shop_phone" id="shop_phone" type="text" class="regular-text" placeholder="+1-555-555-0199"></td>
                </tr>
                <tr>
                    <th><label for="shop_floor">Floor</label></th>
                    <td>
                        <select name="shop_floor" id="shop_floor">
                            <option value="">— Select Floor —</option>
                            <?php
                            $terms = get_terms( array( 'taxonomy' => 'floor', 'hide_empty' => false ) );
                            foreach ( $terms as $t ) {
                                echo '<option value="'. esc_attr( $t->term_id ) .'">'. esc_html( $t->name ) .'</option>';
                            }
                            ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="shop_logo">Shop Logo</label></th>
                    <td>
                        <input type="file" name="shop_logo" id="shop_logo" accept="image/*" />
                        <p class="description">Upload a logo for the shop (will be set as Featured Image).</p>
                    </td>
                </tr>
            </table>
            <?php submit_button( 'Add Shop' ); ?>
        </form>
        <?php
    }

    public function handle_add_shop() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        if ( ! isset( $_POST['ambassador_admin_nonce'] ) || ! wp_verify_nonce( $_POST['ambassador_admin_nonce'], 'ambassador_admin_add_shop' ) ) {
            wp_die( 'Invalid nonce' );
        }
        $title = sanitize_text_field( $_POST['shop_title'] );
        $content = wp_kses_post( $_POST['shop_description'] );
        $phone = sanitize_text_field( $_POST['shop_phone'] );
        $floor = isset( $_POST['shop_floor'] ) ? intval( $_POST['shop_floor'] ) : 0;

        $post_id = wp_insert_post( array(
            'post_type' => 'shop',
            'post_title' => $title,
            'post_content' => $content,
            'post_status' => 'publish',
        ) );

        if ( $post_id && $phone ) update_post_meta( $post_id, '_shop_phone', $phone );
        if ( $post_id && $floor ) wp_set_post_terms( $post_id, array( $floor ), 'floor' );

        // Handle uploaded logo file (if any)
        if ( $post_id && ! empty( $_FILES['shop_logo'] ) && ! empty( $_FILES['shop_logo']['tmp_name'] ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            // media_handle_upload will attach and return attachment ID or WP_Error
            $attachment_id = media_handle_upload( 'shop_logo', $post_id );
            if ( ! is_wp_error( $attachment_id ) ) {
                set_post_thumbnail( $post_id, $attachment_id );
            }
        }

        wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=shops' ) );
        exit;
    }

    private function render_shops_list() {
        $args = array(
            'post_type' => 'shop',
            'posts_per_page' => -1,
            'post_status' => 'publish',
        );
        $q = new WP_Query( $args );
        echo '<h2>Shops</h2>';
        if ( $q->have_posts() ) {
            echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>Shop</th><th>Floor</th><th>Phone</th><th>Logo</th><th>Actions</th></tr></thead><tbody>';
            while ( $q->have_posts() ) {
                $q->the_post();
                $id = get_the_ID();
                $phone = get_post_meta( $id, '_shop_phone', true );
                $terms = wp_get_post_terms( $id, 'floor' );
                $floor = ( ! empty( $terms ) ) ? $terms[0]->name : '';
                $thumb = get_the_post_thumbnail( $id, array(48,48) );
                echo '<tr>';
                echo '<td>' . esc_html( get_the_title() ) . '</td>';
                echo '<td>' . esc_html( $floor ) . '</td>';
                echo '<td>' . esc_html( $phone ) . '</td>';
                echo '<td>' . ( $thumb ? $thumb : '' ) . '</td>';
                $delete_url = wp_nonce_url( admin_url( 'admin-post.php?action=ambassador_delete_shop&shop_id=' . $id ), 'ambassador_delete_shop_' . $id );
                $edit_link = get_edit_post_link( $id );
                echo '<td><a class="button" href="'. esc_url( $edit_link ) .'">Edit</a> ';
                echo '<a class="button button-danger" href="'. esc_url( $delete_url ) .'" onclick="return confirm(\'Delete this shop?\')">Delete</a></td>';
                echo '</tr>';
            }
            wp_reset_postdata();
            echo '</tbody></table>';
        } else {
            echo '<p>No shops yet.</p>';
        }
    }

    public function handle_delete_shop() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        $id = isset( $_GET['shop_id'] ) ? intval( $_GET['shop_id'] ) : 0;
        if ( ! $id ) wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=shops' ) );
        check_admin_referer( 'ambassador_delete_shop_' . $id );
        wp_delete_post( $id, true );
        wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=shops' ) );
        exit;
    }

    private function render_floors_manager() {
        echo '<h2>Floors</h2>';
        $terms = get_terms( array( 'taxonomy' => 'floor', 'hide_empty' => false ) );
        if ( is_wp_error( $terms ) ) return;

        // Regenerate menu button
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-bottom:16px;">';
        wp_nonce_field( 'ambassador_generate_floor_menu_nonce', 'ambassador_generate_floor_menu_field' );
        echo '<input type="hidden" name="action" value="ambassador_generate_floor_menu">';
        submit_button( 'Regenerate Floor Menu', 'primary', '', false );
        echo '<p class="description">Creates or updates the "Floor Menu (Auto)" and assigns it to the theme location "Floor Menu".</p>';
        echo '</form>';

        echo '<table class="wp-list-table widefat fixed striped"><thead><tr><th>Floor</th><th>Icon</th><th>Actions</th></tr></thead><tbody>';
        foreach ( $terms as $t ) {
            $icon_id = get_term_meta( $t->term_id, 'floor_icon', true );
            $icon_url = $icon_id ? wp_get_attachment_image_url( $icon_id, 'thumbnail' ) : '';
            echo '<tr>';
            echo '<td>' . esc_html( $t->name ) . '</td>';
            echo '<td style="width:220px;">';
            echo '<div class="amb-floor-icon-wrap" data-term-id="'. esc_attr( $t->term_id ) .'">';
            if ( $icon_url ) {
                echo '<img src="'. esc_url( $icon_url ) .'" alt="" style="max-height:48px;display:block;margin-bottom:6px;" class="amb-floor-icon-preview">';
            } else {
                echo '<img src="" alt="" style="display:none;margin-bottom:6px;" class="amb-floor-icon-preview">';
            }
            echo '<input type="hidden" name="floor_icon_id_'. esc_attr( $t->term_id ) .'" id="floor_icon_id_'. esc_attr( $t->term_id ) .'" value="'. esc_attr( $icon_id ) .'">';
            echo '<button type="button" class="button amb-upload-floor-icon" data-term-id="'. esc_attr( $t->term_id ) .'">Upload / Choose Icon</button> ';
            echo '<button type="button" class="button amb-remove-floor-icon" data-term-id="'. esc_attr( $t->term_id ) .'">Remove</button>';
            echo '</div>';
            echo '</td>';
            echo '<td>';
            // Rename + save icon form
            echo '<form style="display:inline-block;margin-right:8px;" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
            echo '<input type="hidden" name="action" value="ambassador_rename_floor">';
            echo '<input type="hidden" name="term_id" value="'. esc_attr( $t->term_id ) .'">';
            wp_nonce_field( 'ambassador_rename_floor_' . $t->term_id, 'ambassador_rename_nonce' );
            echo '<input type="text" name="new_name" value="'. esc_attr( $t->name ) .'" style="margin-right:6px;" />';

            // Hidden input for icon (will be set by JS from the hidden inputs above)
            echo '<input type="hidden" name="floor_icon_id" id="form_floor_icon_id_'. esc_attr( $t->term_id ) .'" value="'. esc_attr( $icon_id ) .'">';

            submit_button( 'Update', 'secondary small', '', false );
            echo '</form> ';
            echo '<a class="button" href="'. esc_url( get_term_link( $t ) ) .'" target="_blank">View on site</a>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        // Small script to copy per-term hidden icon id into the form hidden input before submit
        ?>
        <script>
        (function($){
            $(document).on('click', '.amb-upload-floor-icon', function(e){
                // handled by admin.js (media uploader)
            });

            // When any update form is submitted, copy the value from the per-term hidden input into the form hidden input
            $(document).on('submit', 'form[action*="ambassador_rename_floor"]', function(){
                var termId = $(this).find('input[name="term_id"]').val();
                var iconId = $('#floor_icon_id_' + termId).val() || '';
                $('#form_floor_icon_id_' + termId).val(iconId);
                return true;
            });
        })(jQuery);
        </script>
        <?php
    }

    public function handle_rename_floor() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        $term_id = isset( $_POST['term_id'] ) ? intval( $_POST['term_id'] ) : 0;
        if ( ! $term_id ) wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=floors' ) );
        if ( ! isset( $_POST['ambassador_rename_nonce'] ) || ! wp_verify_nonce( $_POST['ambassador_rename_nonce'], 'ambassador_rename_floor_' . $term_id ) ) {
            wp_die( 'Invalid nonce' );
        }
        $new_name = sanitize_text_field( $_POST['new_name'] );
        wp_update_term( $term_id, 'floor', array( 'name' => $new_name ) );

        // Save icon attachment id if provided
        $icon_id = isset( $_POST['floor_icon_id'] ) ? intval( $_POST['floor_icon_id'] ) : 0;
        if ( $icon_id ) {
            update_term_meta( $term_id, 'floor_icon', $icon_id );
        } else {
            delete_term_meta( $term_id, 'floor_icon' );
        }

        // Regenerate auto menu so it uses the possibly-updated term names
        $this->create_or_update_floor_menu();

        wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=floors' ) );
        exit;
    }

    private function render_import_page() {
        // Show any import messages
        if ( isset( $_GET['imported'] ) ) {
            $imported = intval( $_GET['imported'] );
            echo '<div class="updated"><p>' . esc_html( $imported ) . ' rows imported.</p></div>';
        }
        if ( isset( $_GET['import_errors'] ) ) {
            $errors = sanitize_text_field( $_GET['import_errors'] );
            echo '<div class="notice notice-error"><p>Some rows had errors: ' . esc_html( $errors ) . '</p></div>';
        }
        ?>
        <h2>Import</h2>

        <h3>Import sample data</h3>
        <p>Click the button below to create the default floors and 10 sample shops per floor.</p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:20px;">
            <?php wp_nonce_field( 'ambassador_import_samples_nonce', 'ambassador_import_samples_field' ); ?>
            <input type="hidden" name="action" value="ambassador_import_samples">
            <?php submit_button( 'Import Sample Data', 'primary', '', false ); ?>
        </form>

        <h3>Import shops from CSV</h3>
        <p>Upload a CSV with columns: <code>name,description,phone,floor,image_url</code>. The header row is required. image_url is optional; if provided the importer will try to sideload that image and set it as the shop logo.</p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
            <?php wp_nonce_field( 'ambassador_import_csv_nonce', 'ambassador_import_csv_field' ); ?>
            <input type="hidden" name="action" value="ambassador_import_csv" />
            <table class="form-table">
                <tr>
                    <th><label for="import_csv_file">CSV file</label></th>
                    <td><input type="file" name="import_csv_file" id="import_csv_file" accept=".csv,text/csv" required></td>
                </tr>
            </table>
            <?php submit_button( 'Import CSV', 'primary' ); ?>
        </form>

        <h4>Sample CSV</h4>
        <pre>name,description,phone,floor,image_url
Coffee House,"Great coffee","+1-555-1001","Ground Floor","https://example.com/logo1.png"
Bookstore,"Books & gifts","+1-555-1002","First Floor",""</pre>

        <?php
    }

    public function handle_import_samples() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        if ( ! isset( $_POST['ambassador_import_samples_field'] ) || ! wp_verify_nonce( $_POST['ambassador_import_samples_field'], 'ambassador_import_samples_nonce' ) ) {
            wp_die( 'Invalid nonce' );
        }
        $this->create_default_floors_and_samples( true );
        // Regenerate menu to include any newly created floors
        $this->create_or_update_floor_menu();
        wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=import' ) );
        exit;
    }

    /**
     * CSV import handler
     */
    public function handle_import_csv() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        if ( ! isset( $_POST['ambassador_import_csv_field'] ) || ! wp_verify_nonce( $_POST['ambassador_import_csv_field'], 'ambassador_import_csv_nonce' ) ) {
            wp_die( 'Invalid nonce' );
        }

        if ( empty( $_FILES['import_csv_file'] ) || empty( $_FILES['import_csv_file']['tmp_name'] ) ) {
            wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=import&imported=0&import_errors=' . urlencode( 'No file uploaded' ) ) );
            exit;
        }

        $file = $_FILES['import_csv_file']['tmp_name'];
        $handle = fopen( $file, 'r' );
        if ( ! $handle ) {
            wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=import&imported=0&import_errors=' . urlencode( 'Unable to open file' ) ) );
            exit;
        }

        $row = 0;
        $imported = 0;
        $errors = array();

        // Read header
        $header = fgetcsv( $handle );
        if ( ! $header ) {
            fclose( $handle );
            wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=import&imported=0&import_errors=' . urlencode( 'Empty CSV or invalid header' ) ) );
            exit;
        }
        // Normalize header: lower-case, trimmed
        $cols = array_map( function( $c ) { return strtolower( trim( $c ) ); }, $header );

        while ( ( $data = fgetcsv( $handle ) ) !== false ) {
            $row++;
            // Map columns
            $row_assoc = array();
            foreach ( $cols as $i => $col ) {
                $row_assoc[ $col ] = isset( $data[ $i ] ) ? $data[ $i ] : '';
            }

            $name = isset( $row_assoc['name'] ) ? sanitize_text_field( $row_assoc['name'] ) : '';
            if ( empty( $name ) ) {
                $errors[] = "Row $row: missing name";
                continue;
            }
            $description = isset( $row_assoc['description'] ) ? wp_kses_post( $row_assoc['description'] ) : '';
            $phone = isset( $row_assoc['phone'] ) ? sanitize_text_field( $row_assoc['phone'] ) : '';
            $floor_name = isset( $row_assoc['floor'] ) ? sanitize_text_field( $row_assoc['floor'] ) : '';
            $image_url = isset( $row_assoc['image_url'] ) ? trim( $row_assoc['image_url'] ) : '';

            // Create or find floor term
            $term_id = 0;
            if ( $floor_name ) {
                $term = term_exists( $floor_name, 'floor' );
                if ( $term === 0 || $term === null ) {
                    $t = wp_insert_term( $floor_name, 'floor' );
                    if ( ! is_wp_error( $t ) && isset( $t['term_id'] ) ) {
                        $term_id = intval( $t['term_id'] );
                    }
                } else {
                    $term_id = is_array( $term ) ? intval( $term['term_id'] ) : intval( $term );
                }
            }

            // Create shop
            $post_id = wp_insert_post( array(
                'post_type' => 'shop',
                'post_title' => $name,
                'post_content' => $description,
                'post_status' => 'publish',
            ) );

            if ( is_wp_error( $post_id ) || ! $post_id ) {
                $errors[] = "Row $row: failed to create shop";
                continue;
            }

            if ( $phone ) update_post_meta( $post_id, '_shop_phone', $phone );
            if ( $term_id ) wp_set_post_terms( $post_id, array( $term_id ), 'floor' );

            // Sideload image if provided
            if ( ! empty( $image_url ) ) {
                require_once( ABSPATH . 'wp-admin/includes/file.php' );
                require_once( ABSPATH . 'wp-admin/includes/media.php' );
                require_once( ABSPATH . 'wp-admin/includes/image.php' );

                // Attempt to sideload
                $tmp = media_sideload_image( $image_url, $post_id, null, 'src' );
                // media_sideload_image with return 'src' returns URL string or WP_Error
                if ( is_wp_error( $tmp ) ) {
                    // try with default behavior (HTML) then find attachment
                    $res = media_sideload_image( $image_url, $post_id );
                    if ( is_wp_error( $res ) ) {
                        $errors[] = "Row $row: image sideload failed";
                    } else {
                        // find attachment just created
                        $attachments = get_posts( array(
                            'post_type' => 'attachment',
                            'posts_per_page' => 1,
                            'post_parent' => $post_id,
                            'orderby' => 'date',
                            'order' => 'DESC',
                        ) );
                        if ( ! empty( $attachments ) && isset( $attachments[0]->ID ) ) {
                            set_post_thumbnail( $post_id, $attachments[0]->ID );
                        }
                    }
                } else {
                    // $tmp holds image URL; find attachment by URL
                    $attachments = get_posts( array(
                        'post_type' => 'attachment',
                        'posts_per_page' => 1,
                        'meta_query' => array(
                            array(
                                'key' => '_wp_attachment_metadata',
                                'compare' => 'EXISTS',
                            ),
                        ),
                        'orderby' => 'date',
                        'order' => 'DESC',
                        'post_parent' => $post_id,
                    ) );
                    if ( ! empty( $attachments ) && isset( $attachments[0]->ID ) ) {
                        set_post_thumbnail( $post_id, $attachments[0]->ID );
                    } else {
                        // Fallback: try to find attachment by URL
                        $attachment_id = $this->get_attachment_id_by_url( $tmp );
                        if ( $attachment_id ) {
                            set_post_thumbnail( $post_id, $attachment_id );
                        }
                    }
                }
            }

            $imported++;
        }

        fclose( $handle );

        $errors_str = '';
        if ( ! empty( $errors ) ) {
            $errors_str = implode( '; ', $errors );
            $errors_str = wp_strip_all_tags( $errors_str );
            $errors_str = substr( $errors_str, 0, 200 ); // trim long errors in URL
        }

        wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=import&imported=' . intval( $imported ) . '&import_errors=' . urlencode( $errors_str ) ) );
        exit;
    }

    /**
     * Try to find attachment ID by its URL (used by sideload fallback)
     */
    private function get_attachment_id_by_url( $url ) {
        global $wpdb;
        $upload_dir_paths = wp_upload_dir();
        // If URL is in uploads directory, try to find it
        if ( strpos( $url, $upload_dir_paths['baseurl'] ) !== false ) {
            $relative_path = str_replace( $upload_dir_paths['baseurl'] . '/', '', $url );
            $attachment = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE guid LIKE %s", '%' . $wpdb->esc_like( $relative_path ) . '%' ) );
            if ( ! empty( $attachment ) ) {
                return intval( $attachment[0] );
            }
        }
        return 0;
    }

    public function shortcode_floor( $atts ) {
        $atts = shortcode_atts( array( 'floor' => '' ), $atts, 'ambassador_floor' );
        $floor = $atts['floor'];
        if ( empty( $floor ) ) return '<p>No floor specified.</p>';
        $term = get_term_by( 'name', $floor, 'floor' );
        if ( ! $term ) return '<p>Floor not found.</p>';
        $args = array(
            'post_type' => 'shop',
            'tax_query' => array( array( 'taxonomy' => 'floor', 'field' => 'term_id', 'terms' => $term->term_id ) ),
            'posts_per_page' => -1,
            'post_status' => 'publish',
        );
        $q = new WP_Query( $args );
        if ( ! $q->have_posts() ) return '<p>No shops found on this floor.</p>';
        $out = '<div class="ambassador-floor-list">';
        while ( $q->have_posts() ) {
            $q->the_post();
            $phone = get_post_meta( get_the_ID(), '_shop_phone', true );
            $phone_html = $phone ? '<a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a>' : '';
            $excerpt = has_excerpt() ? get_the_excerpt() : wp_trim_words( get_the_content(), 20 );
            $thumb = get_the_post_thumbnail( get_the_ID(), array(80,80), array( 'class' => 'shop-logo' ) );
            $out .= '<div class="ambassador-shop">';
            $out .= '<h3 class="ambassador-shop-name">' . esc_html( get_the_title() ) . '</h3>';
            if ( $thumb ) $out .= '<div class="ambassador-shop-logo">' . $thumb . '</div>';
            $out .= '<div class="ambassador-shop-desc">' . wp_kses_post( wpautop( $excerpt ) ) . '</div>';
            $out .= '<div class="ambassador-shop-phone">' . $phone_html . '</div>';
            $out .= '</div>';
        }
        wp_reset_postdata();
        $out .= '</div>';
        return $out;
    }

    public function shortcode_mall_tabs( $atts ) {
        $terms = get_terms( array( 'taxonomy' => 'floor', 'hide_empty' => false ) );
        if ( empty( $terms ) ) return '<p>No floors defined.</p>';
        $out = '<div class="ambassador-mall-tabs">';
        $out .= '<ul class="ambassador-floor-tabs">';
        foreach ( $terms as $t ) {
            $link = get_term_link( $t );
            $icon_id = get_term_meta( $t->term_id, 'floor_icon', true );
            $icon_html = $icon_id ? wp_get_attachment_image( $icon_id, array(20,20), false, array('class'=>'floor-icon') ) . ' ' : '';
            $out .= '<li><a href="' . esc_url( $link ) . '">' . $icon_html . esc_html( $t->name ) . '</a></li>';
        }
        $out .= '</ul></div>';
        return $out;
    }

    public function on_activation() {
        // Ensure CPT & taxonomy registered first
        $this->register_shop_cpt();
        $this->register_floor_taxonomy();
        flush_rewrite_rules();
        $this->create_default_floors_and_samples();
        // Create or update the floor menu and assign it
        $this->create_or_update_floor_menu();
    }

    private function create_default_floors_and_samples( $force = false ) {
        $default_floors = array( 'Ground Floor', 'First Floor', 'Second Floor', 'Third Floor', 'Fourth Floor' );
        foreach ( $default_floors as $floor ) {
            if ( ! term_exists( $floor, 'floor' ) ) {
                wp_insert_term( $floor, 'floor' );
            }
        }

        // Create sample shops only if none exist or forced
        $existing = get_posts( array( 'post_type' => 'shop', 'posts_per_page' => 1 ) );
        if ( ! empty( $existing ) && ! $force ) return;

        foreach ( $default_floors as $floor ) {
            $term = get_term_by( 'name', $floor, 'floor' );
            $floor_slug = sanitize_title( $floor );
            for ( $i = 1; $i <= 10; $i++ ) {
                $slug = $floor_slug . '-sample-shop-' . $i;
                // Avoid duplicates by slug
                if ( get_page_by_path( $slug, OBJECT, 'shop' ) ) continue;
                $title = $floor . ' Shop ' . $i;
                $desc = $title . ' — A modern shop at the ' . $floor . '. Serving customers with friendly service and great products.';
                $phone = '+1-555-01' . str_pad( (string) (100 + $i), 2, '0', STR_PAD_LEFT );
                $post_id = wp_insert_post( array(
                    'post_type' => 'shop',
                    'post_title' => $title,
                    'post_name' => $slug,
                    'post_content' => $desc,
                    'post_status' => 'publish',
                ) );
                if ( $post_id ) {
                    update_post_meta( $post_id, '_shop_phone', $phone );
                    if ( $term ) wp_set_post_terms( $post_id, array( $term->term_id ), 'floor' );
                }
            }
        }
    }

    /**
     * Create or update a WP menu with floor terms and assign to theme location 'floor_menu'.
     */
    public function create_or_update_floor_menu() {
        $menu_name = 'Floor Menu (Auto)';
        $menu_exists = wp_get_nav_menu_object( $menu_name );

        if ( ! $menu_exists ) {
            $menu_id = wp_create_nav_menu( $menu_name );
        } else {
            $menu_id = $menu_exists->term_id;
        }

        // Collect floor terms
        $terms = get_terms( array( 'taxonomy' => 'floor', 'hide_empty' => false ) );
        if ( is_wp_error( $terms ) ) return;

        // Remove existing menu items for this menu to rebuild (keeps other menus untouched)
        $items = wp_get_nav_menu_items( $menu_id );
        if ( ! empty( $items ) ) {
            foreach ( $items as $it ) {
                wp_delete_post( $it->ID, true );
            }
        }

        // Add menu items for each floor (taxonomy type menu item so object is floor)
        foreach ( $terms as $t ) {
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title' => $t->name,
                'menu-item-object-id' => $t->term_id,
                'menu-item-object' => 'floor',
                'menu-item-type' => 'taxonomy',
                'menu-item-status' => 'publish'
            ) );
        }

        // Assign to theme location 'floor_menu' if theme supports it
        $locations = get_theme_mod( 'nav_menu_locations' );
        if ( ! is_array( $locations ) ) $locations = array();
        $locations['floor_menu'] = $menu_id;
        set_theme_mod( 'nav_menu_locations', $locations );
    }

    public function handle_generate_floor_menu() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        if ( ! isset( $_POST['ambassador_generate_floor_menu_field'] ) || ! wp_verify_nonce( $_POST['ambassador_generate_floor_menu_field'], 'ambassador_generate_floor_menu_nonce' ) ) {
            wp_die( 'Invalid nonce' );
        }
        $this->create_or_update_floor_menu();
        wp_redirect( admin_url( 'admin.php?page=ambassador-mall&tab=floors' ) );
        exit;
    }
}

new AmbassadorMall();