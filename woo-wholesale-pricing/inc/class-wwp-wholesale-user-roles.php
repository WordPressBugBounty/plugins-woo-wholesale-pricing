<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
/**
 * Class Woo_Wholesale_User_Roles
 */
if (!class_exists('WWP_Wholesale_User_Roles')) {

	class WWP_Wholesale_User_Roles {

		public function __construct() {
			add_action( 'init', array( $this, 'wwp_add_default_role' ), 3 );
			add_action( 'init', array( $this, 'register_taxonomy_for_users' ) );
			add_filter( 'tag_row_actions', array( $this, 'wwp_tag_row_actions' ), 10, 2 );
			add_filter( 'manage_edit-wwp_wholesale_user_roles_columns', array( $this, 'wholesale_user_roles_columns' ), 99, 1 );
			add_action( 'wwp_wholesale_user_roles_edit_form_fields', array( $this, 'wwp_edit_new_field' ), 10, 1 );
			add_action( 'edited_wwp_wholesale_user_roles', array( $this, 'wwp_save_new_field' ), 10, 1 );
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts_user_roles' ) );
			add_filter( 'wp_update_term_data', array( $this, 'wp_update_term_data_wholesale_user_roles' ), 99, 3 );
			add_action( 'pre_delete_term', array( $this, 'wwp_block_delete_wholesale_user_roles' ), 10, 2 );
			add_filter( 'bulk_actions-edit-wwp_wholesale_user_roles', array( $this, 'wwp_remove_bulk_actions' ), 99 );
			add_action( 'admin_menu', array( $this, 'register_menu_for_user_roles' ) );
			add_action( 'admin_footer-term.php', array( $this, 'wwp_lock_default_role_name_field' ) );
		}

		public function register_menu_for_user_roles() {
			add_filter( 'parent_file', array( $this, 'wwp_menu_highlight_wholesale_user_roles' ), 10 );
		}

		public function wwp_menu_highlight_wholesale_user_roles( $parent_file ) {
			global $current_screen;
			if ( 'wwp_wholesale_user_roles' == $current_screen->taxonomy ) {
				$parent_file = 'wwp_wholesale';
			}
			return $parent_file;
		}

		public function wwp_remove_bulk_actions( $actions ) {
			return array();
		}

		public function wwp_add_default_role() {
			add_role('wwp_wholesaler', esc_html__('Wholesaler - Wholesaler Role', 'woo-wholesale-pricing'), array(
				'read' => true,
				'level_0' => true,
			));
		}
		
		/**
		 * Method register_taxonomy_for_users
		 *
		 * @return void
		 */
		public function register_taxonomy_for_users() {
			$labels = array(
				'label'                      => esc_html__( 'Wholesale Roles', 'woo-wholesale-pricing' ),
				'name'                       => esc_html__( 'Wholesale User Roles', 'woo-wholesale-pricing' ),
				'singular_name'              => esc_html__( 'Wholesale Role', 'woo-wholesale-pricing' ),
				'search_items'               => esc_html__( 'Search User Roles', 'woo-wholesale-pricing' ),
				'popular_items'              => esc_html__( 'Popular User Roles', 'woo-wholesale-pricing' ),
				'all_items'                  => esc_html__( 'All User Roles', 'woo-wholesale-pricing' ),
				'parent_item'                => null,
				'parent_item_colon'          => null,
				'edit_item'                  => esc_html__( 'Edit User Role', 'woo-wholesale-pricing' ),
				'update_item'                => esc_html__( 'Update User Role', 'woo-wholesale-pricing' ),
				'add_new_item'               => esc_html__( 'Add New User Role', 'woo-wholesale-pricing' ),
				'new_item_name'              => esc_html__( 'New User Role Name', 'woo-wholesale-pricing' ),
				'separate_items_with_commas' => esc_html__( 'Separate topics with commas', 'woo-wholesale-pricing' ),
				'add_or_remove_items'        => esc_html__( 'Add or remove topics', 'woo-wholesale-pricing' ),
				'choose_from_most_used'      => esc_html__( 'Choose from the most used topics', 'woo-wholesale-pricing' ),
				'menu_name'                  => esc_html__( 'Wholesale Roles', 'woo-wholesale-pricing' ),
			);
			$args   = array(
				'hierarchical'          => false,
				'labels'                => $labels,
				'show_ui'               => true,
				'show_in_menu'          => 'wwp_wholesale',
				'show_admin_column'     => true,
				'update_count_callback' => '_update_post_term_count',
				'query_var'             => true,
				'capabilities'          => array(
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'do_not_allow',
					'assign_terms' => 'manage_options',
					'create_terms' => 'do_not_allow',
				),
			);
			$this->wwp_migrate_role_taxonomy();
			register_taxonomy( 'wwp_wholesale_user_roles', array( 'wwp_requests' ), $args );
			$term = term_exists( 'wwp_wholesaler', 'wwp_wholesale_user_roles' );
			
			if ( null === $term || false === $term ) {
				wp_insert_term( 'Wholesaler - Wholesaler Role', 'wwp_wholesale_user_roles', array( 'slug' => 'wwp_wholesaler' ) );
			}
		}

		/**
		 * Move roles saved under the old unprefixed taxonomy.
		 *
		 * @return void
		 */
		private function wwp_migrate_role_taxonomy() {
			if ( get_option( 'wwp_roles_taxonomy_migrated' ) ) {
				return;
			}

			global $wpdb;
			// One-time move. Core has no API to change a term's taxonomy.
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->term_taxonomy,
				array( 'taxonomy' => 'wwp_wholesale_user_roles' ),
				array( 'taxonomy' => 'wholesale_user_roles' ),
				array( '%s' ),
				array( '%s' )
			);
			wp_cache_delete( 'last_changed', 'terms' );
			update_option( 'wwp_roles_taxonomy_migrated', '1', false );
		}

		/**
		 * @param array   $actions Row actions.
		 * @param WP_Term $tag     Term object.
		 * @return array
		 */
		public function wwp_tag_row_actions( $actions, $tag ) {
			if ( ! isset( $tag->taxonomy ) || 'wwp_wholesale_user_roles' !== $tag->taxonomy ) {
				return $actions;
			}

			unset( $actions['delete'], $actions['view'], $actions['inline hide-if-no-js'] );
			return $actions;
		}

		/**
		 * Prevent deletion of the default wholesaler role.
		 *
		 * @param int    $term_id  Term ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @return void
		 */
		public function wwp_block_delete_wholesale_user_roles( $term_id, $taxonomy ) {
			if ( 'wwp_wholesale_user_roles' !== $taxonomy ) {
				return;
			}

			$term = get_term( $term_id, $taxonomy );
			if ( $term && ! is_wp_error( $term ) && 'wwp_wholesaler' === $term->slug ) {
				wp_die( esc_html__( 'The default wholesaler role cannot be deleted.', 'woo-wholesale-pricing' ) );
			}
		}

		public function wwp_lock_default_role_name_field() {
			$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$tag_id   = isset( $_GET['tag_ID'] ) ? absint( $_GET['tag_ID'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'wwp_wholesale_user_roles' !== $taxonomy || ! $tag_id ) {
				return;
			}
			$term = get_term( $tag_id, 'wwp_wholesale_user_roles' );
			if ( ! $term || is_wp_error( $term ) || 'wwp_wholesaler' !== $term->slug ) {
				return;
			}
			?>
			<script>
			jQuery( function ( $ ) {
				$( '#name' ).prop( 'readonly', true );
			} );
			</script>
			<?php
		}

		/**
		 * Method wholesale_user_roles_columns
		 *
		 * @param $columns array
		 *
		 * @return array
		 */
		public function wholesale_user_roles_columns( $columns ) {
			unset( $columns['posts'] );   
			return $columns;
		}
		
		public function wwp_edit_new_field( $term ) {
			$term_id = $term->term_id;
			wp_nonce_field( 'wwp_wholesale_user_roles', 'wwp_wholesale_user_roles' ); ?>
			<tr class="form-field term-gateways-wrap">
				<th><label for="wwp_restricted_pmethods_wholesaler">
					<?php esc_html_e( 'Disable Payment Methods', 'woo-wholesale-pricing' ); ?></label>
				</th>
				<td>
					<?php
						$value              = get_term_meta( $term_id, 'wwp_restricted_pmethods_wholesaler', true );
						$available_gateways = WC()->payment_gateways->payment_gateways();
					?>
					<select name="wwp_restricted_pmethods_wholesaler[]" id="wwp_restricted_pmethods_wholesaler" class="regular-text select2 wc-enhanced-select" multiple>
					<?php
					if ( ! empty( $available_gateways ) ) {
						foreach ( $available_gateways as $key => $method ) {
							$selected = '';
							if ( ! empty( $value ) && in_array( $key, $value, true ) ) {
								$selected = 'selected="selected"';
							}
							echo '<option value="' . esc_attr( $key ) . '" ' . esc_attr( $selected ) . '>' . esc_attr( $method->title ) . '</option>';
						}
					}
					?>
					</select>
					<p><?php esc_html_e( 'Select payment methods to restrict for wholesale users.', 'woo-wholesale-pricing' ); ?></p>
				</td>
			</tr>

			<tr class="form-field term-shipping-wrap">
				<th><label for="wwp_restricted_smethods_wholesaler">
					<?php esc_html_e( 'Disable Shipping Methods', 'woo-wholesale-pricing' ); ?></label>
				</th>
				<td>
					<?php
						$value            = get_term_meta( $term_id, 'wwp_restricted_smethods_wholesaler', true );
						$shipping_methods = WC()->shipping->get_shipping_methods();
					?>
					<select name="wwp_restricted_smethods_wholesaler[]" id="wwp_restricted_smethods_wholesaler" class="regular-text select2 wc-enhanced-select" multiple>
					<?php
					if ( ! empty( $shipping_methods ) ) {
						foreach ( $shipping_methods as $key => $method ) {
							$selected = '';
							if ( ! empty( $value ) && in_array( $key, $value, true ) ) {
								$selected = 'selected="selected"';
							}
							echo '<option value="' . esc_attr( $key ) . '" ' . esc_attr( $selected ) . '>' . esc_attr( $method->method_title ) . '</option>';
						}
					}
					?>
					</select>
					<p><?php esc_html_e( 'Select shipping methods to restrict for wholesale users.', 'woo-wholesale-pricing' ); ?></p>
				</td>
			</tr>

			<?php
		}

		public function wwp_save_new_field( $term_id ) {
			if ( ! isset( $_POST['wwp_wholesale_user_roles'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wwp_wholesale_user_roles'] ) ), 'wwp_wholesale_user_roles' ) ) {
				wp_die( esc_html__( 'Security check', 'woo-wholesale-pricing' ) );
			}

			$term = get_term( $term_id, 'wwp_wholesale_user_roles' );
			if ( ! $term || is_wp_error( $term ) || 'wwp_wholesaler' !== $term->slug ) {
				return;
			}

			$payment_methods = isset( $_POST['wwp_restricted_pmethods_wholesaler'] )
				? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['wwp_restricted_pmethods_wholesaler'] ) )
				: array();
			$shipping_methods = isset( $_POST['wwp_restricted_smethods_wholesaler'] )
				? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['wwp_restricted_smethods_wholesaler'] ) )
				: array();
			update_term_meta( $term_id, 'wwp_restricted_pmethods_wholesaler', array_values( $payment_methods ) );
			update_term_meta( $term_id, 'wwp_restricted_smethods_wholesaler', array_values( $shipping_methods ) );
		}

		public function admin_enqueue_scripts_user_roles() {
			$screen = get_current_screen();
			if ( $screen && 'edit-wwp_wholesale_user_roles' === $screen->id ) {
				wp_enqueue_style( 'wwp-bootstrap-select2', WWP_PLUGIN_URL . 'assets/css/bootstrap.select2.min.css', array(), WWPL_VERSION );
				wp_enqueue_script( 'wc-enhanced-select' );
				wp_register_style( 'wwp-user-roles-screen', false, array(), WWPL_VERSION );
				wp_enqueue_style( 'wwp-user-roles-screen' );
				wp_add_inline_style(
					'wwp-user-roles-screen',
					'#col-left{display:none;}#col-right{float:none;width:100%;}'
				);
			}
		}

		public function wp_update_term_data_wholesale_user_roles( $data, $term_id, $taxonomy ) {
			if ( 'wwp_wholesale_user_roles' !== $taxonomy ) {
				return $data;
			}
			$term = get_term( $term_id, $taxonomy );
			if ( $term && ! is_wp_error( $term ) && 'wwp_wholesaler' === $term->slug ) {
				$data['name'] = 'Wholesaler - Wholesaler Role';
				$data['slug'] = 'wwp_wholesaler';
			}

			return $data;
		}
	}
	new WWP_Wholesale_User_Roles();
}
