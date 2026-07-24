<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
/**
 * Class To handle Wholesale Customer Requests
 */
if ( ! class_exists( 'WWP_Easy_Wholesale_Requests' ) ) {

	class WWP_Easy_Wholesale_Requests {

		public function __construct() {
			add_action( 'init', array( $this, 'register_requests_post_type' ) );
			add_action( 'init', array( $this, 'update_user_status' ) );
			add_filter( 'manage_wwp_requests_posts_columns', array( $this, 'register_wwp_requests_columns' ) );
			add_action( 'manage_wwp_requests_posts_custom_column', array( $this, 'custom_columns_wwp_requests' ), 15, 2 );
			add_action( 'admin_menu', array( $this, 'register_menu_for_requests' ) , 11);
			add_action( 'add_meta_boxes', array( $this, 'register_add_meta_box_requests' ) );
			add_action( 'save_post_wwp_requests', array( $this, 'save_requests_meta' ) );
			add_action( 'edit_user_profile_update', array( $this, 'wwp_edit_user_profile' ) );
			add_action( 'transition_post_status', array( $this, 'wwp_handle_post_restore' ), 10, 3 );
			add_action( 'wp_trash_post', array( $this, 'wwp_handle_post_trashed' ), 10, 1 );
			add_action( 'before_delete_post', array( $this, 'wwp_user_status_on_post_delete' ) );
		}

		public function wwp_user_status_on_post_delete( $post_id ) {
			$post = get_post( $post_id );

			if ( $post && 'wwp_requests' === $post->post_type ) {
				// Get the user ID associated with the post
				$user_id = get_post_meta( $post_id, '_user_id', true );

				if ( $user_id ) {
					// Delete the post meta
					delete_post_meta( $post_id, '_user_status' );

					// Delete the user meta
					delete_user_meta( $user_id, '_user_status' );
				}
			}
		}
	
		public function wwp_handle_post_trashed( $post_id ) {
			$post = get_post( $post_id );

			if ( $post &&'wwp_requests' === $post->post_type  ) {

				// Get the user ID associated with the post
				$user_id = get_post_meta( $post_id, '_user_id', true );

				if ( $user_id ) {
					// Get the user's current role
					$user = get_user_by( 'ID', $user_id );
					update_post_meta( $post_id, '_user_status', 'waiting' );
					update_user_meta( $user_id, '_user_status', 'waiting' );
					if ( $user ) {
						$user_roles = $user->roles; // Array of roles the user currently has

						// Get all terms in the 'wholesale_user_roles' taxonomy
						$allterms = get_terms( array(
							'taxonomy'   => 'wholesale_user_roles',  // Your custom taxonomy
							'hide_empty' => false,                    // Get all terms (including empty ones)
						) );

						$default_role = get_option( 'default_role' );
						foreach ( $allterms as $term ) {
							if ( in_array(  $term->slug, $user_roles ) ) {
								$user->set_role( $default_role );
							}
						}
					}
				}
			}
		}

		public function wwp_handle_post_restore( $new_status, $old_status, $post ) {

			if ( $post && 'trash' === $old_status && 'wwp_requests' === $post->post_type ) {
				
				if ( 'draft' == $new_status  ) {
					wp_update_post( array(
						'ID' => $post->ID,
						'post_status' => 'publish',
					) );
				}

				$user_id = get_post_meta( $post->ID, '_user_id', true );

				if ( $user_id ) {
					update_post_meta( $post->ID, '_user_status', 'waiting' );
					update_user_meta( $user_id, '_user_status', 'waiting' );
				}

				// Set user's role to WordPress default role
				$default_role = get_option( 'default_role' );
				$user = get_user_by( 'ID', $user_id );

				if ( $user && ! in_array( $default_role, $user->roles ) ) {
					$user->set_role( $default_role );
				}
			}
		}

		/**
		 * Delete user meta key and post
		 * 
		 */
		public function wwp_edit_user_profile( $user_id ) {
			
			$user = get_userdata( $user_id );
			
			if ( ! $user ) {
				return;
			}
			$old_roles = $user->roles;
			
			// New role (jo form ke through aaya hoga)
			if ( isset( $_REQUEST['role'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$new_role = sanitize_text_field( wp_unslash( $_REQUEST['role'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				
				if ( ! in_array( $new_role, $old_roles ) ) {
					$args = array(
						'post_type'   => 'wwp_requests', 
						'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
							array( 
								'key' => '_user_id',
								'value' => $user_id, 
							), 
						), 
					);
					$post = get_posts( $args );
					if ( is_array( $post ) ) {
						foreach ( $post as $key => $value ) {
							wp_delete_post( $value->ID );
						}
					}
					delete_user_meta( $user_id, '_user_status' );
				}
			}
		}
		
		public function register_requests_post_type() {
			$labels = array(
				'name'               => esc_html_x( 'Requests', 'Post Type Name', 'woo-wholesale-pricing' ),
				'singular_name'      => esc_html_x( 'Request', 'Post Type Singular Name', 'woo-wholesale-pricing' ),
				'menu_name'          => esc_html__( 'Request', 'woo-wholesale-pricing' ),
				'name_admin_bar'     => esc_html__( 'Request', 'woo-wholesale-pricing' ),
				'add_new'            => esc_html__( 'Add New Request', 'woo-wholesale-pricing' ),
				'add_new_item'       => esc_html__( 'Add New Request', 'woo-wholesale-pricing' ),
				'new_item'           => esc_html__( 'New Request', 'woo-wholesale-pricing' ),
				'edit_item'          => esc_html__( 'Edit Request', 'woo-wholesale-pricing' ),
				'view_item'          => esc_html__( 'View Request', 'woo-wholesale-pricing' ),
				'all_items'          => esc_html__( 'Requests List', 'woo-wholesale-pricing' ),
				'search_items'       => esc_html__( 'Search Request', 'woo-wholesale-pricing' ),
				'not_found'          => esc_html__( 'No Request found.', 'woo-wholesale-pricing' ),
				'not_found_in_trash' => esc_html__( 'No Request found in Trash.', 'woo-wholesale-pricing' ),
			);
			// Wholesale requests are administered exclusively by users who can manage_options; no other role may read or edit them.
			// Note: only the primitive/plural capabilities are remapped here. The edit_post/read_post/delete_post
			// meta capabilities are intentionally left at their defaults, because WordPress records any custom
			// meta-capability value in a global registry (see _post_type_meta_capabilities()); pointing them at
			// manage_options would make every unrelated current_user_can( 'manage_options' ) call on the whole
			// site be evaluated as a per-post capability check and incorrectly fail.
			$args   = array(
				'labels'          => $labels,
				'description'     => esc_html__( 'Description.', 'woo-wholesale-pricing' ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'menu_position'   => 3,
				'query_var'       => true,
				'rewrite'         => false,
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'edit_posts'             => 'manage_options',
					'edit_others_posts'      => 'manage_options',
					'edit_private_posts'     => 'manage_options',
					'edit_published_posts'   => 'manage_options',
					'publish_posts'          => 'manage_options',
					'read_private_posts'     => 'manage_options',
					'delete_posts'           => 'manage_options',
					'delete_others_posts'    => 'manage_options',
					'delete_private_posts'   => 'manage_options',
					'delete_published_posts' => 'manage_options',
				),
				'has_archive'     => true,
				'hierarchical'    => false,
				'supports'        => array( 'thumbnail', 'title' ),
			);
			register_post_type( 'wwp_requests', $args );
		}
		public function register_menu_for_requests() {
			
			$args = array(
				'posts_per_page' => -1,
				'post_type'      => 'wwp_requests',
				'post_status'    => 'publish',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_user_status',
						'value'   => 'waiting',
						'compare' => 'EXISTS',
					),
				),
				'fields'         => 'ids',
			);

			$posts_query = new WP_Query( $args );
			$the_count   = $posts_query->post_count;
			if ( 0 !== $the_count ) {
				$the_count = '<span class="awaiting-mod">' . $the_count . '</span>';
			} else {
				$the_count = '';
			}
			add_submenu_page( 
				'wwp_wholesale',
				esc_html__( 'Wholesale User Requests', 'woo-wholesale-pricing' ),
				/*
				* Translators: %d: number of count.
				*/
				sprintf( __( 'Requests %d', 'woo-wholesale-pricing' ), $the_count ),
				'manage_options',
				'edit.php?post_type=wwp_requests'
			);
		}
		public function register_wwp_requests_columns( $columns ) {
			unset( $columns['author'] );
			unset( $columns['date'] );
			$columns['user_email']  = esc_html__( 'User Email', 'woo-wholesale-pricing' );
			$columns['user_status'] = esc_html__( 'User Status', 'woo-wholesale-pricing' );
			$columns['date']        = esc_html__( 'Date', 'woo-wholesale-pricing' );
			$columns['action']      = esc_html__( 'Action', 'woo-wholesale-pricing' );
			return $columns;
		}
		public function custom_columns_wwp_requests( $column, $post_id ) {
			$post = get_post( $post_id );
			switch ( $column ) {
				case 'user_status':
					$status = get_post_meta( $post_id, '_user_status', true );
					if ( 'active' === $status ) {
						echo '<p class="approved">' . esc_html__( 'Approved', 'woo-wholesale-pricing' ) . '</p>';
					} elseif ( 'waiting' === $status ) {
						echo '<p class="waiting">' . esc_html__( 'Waiting', 'woo-wholesale-pricing' ) . '</p>';
					} elseif ( 'rejected' === $status ) {
						echo '<p class="rejected">' . esc_html__( 'Rejected', 'woo-wholesale-pricing' ) . '</p>';
					}
					break;

				case 'user_email':
					$user_id = get_post_meta( $post_id, '_user_id', true );
					if ( ! empty( $user_id ) ) {
						$user_info = get_userdata( $user_id );
						if ( $user_info ) {
							echo esc_html( $user_info->user_email );
						}
					}
					break;

				case 'action':
					if ( $post && 'publish' == $post->post_status ) {
						$user_id = get_post_meta( $post_id, '_user_id', true );
						if ( ! empty( $user_id ) ) {
							$status = get_post_meta( $post_id, '_user_status', true );
							$nonce  = wp_create_nonce( 'request_user_role_nonce' );
							?>
							<form action="">
								<a href="edit.php?post_type=wwp_requests&post_id=<?php echo esc_attr( $post_id ); ?>&user_status=active&_wpnonce=<?php echo esc_attr( $nonce ); ?>">Approve</a> | 
								<a href="edit.php?post_type=wwp_requests&post_id=<?php echo esc_attr( $post_id ); ?>&user_status=rejected&_wpnonce=<?php echo esc_attr( $nonce ); ?>">Reject</a>
							</form> 
							<?php
						}
					}
					break;
			}
		}
		public function register_add_meta_box_requests() {
			add_meta_box(
				'wholesale-pricing-pro-user-status',
				esc_html__( 'Wholesale User Request Confirmation', 'woo-wholesale-pricing' ),
				array( $this, 'wholesale_user_confirmation' ),
				'wwp_requests',
				'normal',
				'high'
			);
		}
		public function wholesale_user_confirmation() {
			global $post;
			$settings      = get_option( 'wwp_wholesale_pricing_options', true );
			$status        = get_post_meta( $post->ID, '_user_status', true );
			$user_id       = get_post_meta( $post->ID, '_user_id', true );
			$rejected_note = get_user_meta( $user_id, 'rejected_note', true );
			wp_nonce_field( 'request_user_role_nonce', 'request_user_role_nonce' );
			?>
			<div class="wholesale_user_confirmation">
			<?php
			if ( ! empty( $user_id ) ) {
				$user_info = get_userdata( $user_id );
				if ( $user_info ) {
					?>
					<div class="user_info">
						<table class="form-table">
							<tbody>
							<?php
							$wp_roles = wp_roles();
							if ( ! empty( $user_info->roles[0] ) ) {
								$wp_roles_user_info = $wp_roles->role_names[ $user_info->roles[0] ];
							}
							echo '<tr class=""><td><strong>' . esc_html__( 'Wholesale roles to be assign: ', 'woo-wholesale-pricing' ) . '</strong></td><td>' . esc_html( 'wwp_wholesaler' ) . '</td></tr>';
							echo '<tr><td><strong>' . esc_html__( 'User ID: ', 'woo-wholesale-pricing' ) . '</strong></td><td>' . esc_html( $user_info->ID ) . '</td></tr>';
							echo '<tr><td><strong>' . esc_html__( 'User Email: ', 'woo-wholesale-pricing' ) . '</strong></td><td>' . esc_html( $user_info->user_email ) . '</td></tr>';
							echo '<tr><td><strong>' . esc_html__( 'Name: ', 'woo-wholesale-pricing' ) . '</strong></td><td>' . esc_html( $user_info->display_name ) . '</td></tr>';
							echo '<tr><td><strong>' . esc_html__( 'Username: ', 'woo-wholesale-pricing' ) . '</strong></td><td>' . esc_html( $user_info->user_login ) . '</td></tr>';
							echo '<tr><td><strong>' . esc_html__( 'Current user role: ', 'woo-wholesale-pricing' ) . '</strong></td><td>' . esc_html( $wp_roles_user_info ) . '</td></tr>';
							echo '<tr><td><a style="font-size:12px" href="' . esc_url( admin_url( "user-edit.php?user_id=$user_id" ) ) . '" >' . esc_html__( 'View Customer details', 'woo-wholesale-pricing' ) . '</a></td></tr>';
							?>
							</tbody>
						</table>
					</div>
					<?php
				} else {
					echo esc_html__( 'User does not exist', 'woo-wholesale-pricing' );
				}
			} else {
				echo esc_html__( 'User does not exist', 'woo-wholesale-pricing' );
			}
			?>
				<table>
					<tbody>
						<tr>
							<td>
								<strong><?php esc_html_e( 'Request status', 'woo-wholesale-pricing' ); ?></strong>
							</td>
							<td>
								<div class="wwp-request-wrapper">
									<input class="inp-cbx" style="display: none" id="active" type="radio" name="user_status" value="active" <?php echo ( 'active' === $status ) ? 'checked' : ''; ?> >
									<label class="cbx" for="active">
										<span>
											<svg width="12px" height="9px" viewbox="0 0 12 9">
												<polyline points="1 5 4 8 11 1"></polyline>
											</svg>
										</span>
										<span><?php esc_html_e( 'Approve', 'woo-wholesale-pricing' ); ?></span>
									</label>

									<input class="inp-cbx" style="display: none" id="rejected" type="radio" name="user_status" value="rejected" <?php echo ( 'rejected' === $status ) ? 'checked' : ''; ?> >
									<label class="cbx" for="rejected">
										<span>
											<svg width="12px" height="9px" viewbox="0 0 12 9">
												<polyline points="1 5 4 8 11 1"></polyline>
											</svg>
										</span>
										<span><?php esc_html_e( 'Reject', 'woo-wholesale-pricing' ); ?></span>
									</label>
								</div>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
			<div id="rejected_note" style="padding-bottom: 11px;padding-top: 11px;">
				<textarea name="rejected_note" class="widefat-100" rows="4" cols="120"  placeholder="Reject Note"><?php echo esc_html( $rejected_note ); ?></textarea>
			</div>
			<input name="save" type="submit" class="wwp-button-primary" id="publish" value="<?php esc_html_e( 'Update', 'woo-wholesale-pricing' ); ?>">
			<style type="">
				.post-type-wwp_requests .page-title-action {
					display: none;
				}
			</style>
			<?php
		}
		public function save_requests_meta( $post_id ) {
			// Autosave
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return;
			}
			// AJAX
			if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
				return;
			}
			// Only administrators may approve/reject wholesale requests and assign wholesale roles.
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			if ( ! isset( $_POST['request_user_role_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['request_user_role_nonce'] ) ), 'request_user_role_nonce' ) ) {
				return;
			}

			if ( isset( $_POST['user_status'] ) ) {
				$status = sanitize_text_field( wp_unslash( $_POST['user_status'] ) );

				$term_list = wp_get_post_terms( $post_id, 'wholesale_user_roles', array( 'fields' => 'all' ) );

				$allterms = get_terms( array(
					'taxonomy'   => 'wholesale_user_roles',
					'hide_empty' => false,
				) );

				// Only role slugs registered in the wholesale_user_roles taxonomy may be assigned to a user.
				$allowed_wholesale_roles = wp_list_pluck( $allterms, 'slug' );
				if ( empty( $allowed_wholesale_roles ) ) {
					$allowed_wholesale_roles = array( 'wwp_wholesaler' );
				}

				if ( isset( $_POST['user_role_set'] ) ) {
					$user_role_set = sanitize_text_field( wp_unslash( $_POST['user_role_set'] ) );
					if ( ! in_array( $user_role_set, $allowed_wholesale_roles, true ) ) {
						$user_role_set = 'wwp_wholesaler';
					}
				} else {
					$user_role_set = 'wwp_wholesaler';
				}
				if ( isset( $_POST['rejected_note'] ) ) {
					$rejected_note = sanitize_text_field( wp_unslash( $_POST['rejected_note'] ) );
					update_post_meta( $post_id, '_user_status', $status );
				}

				$user_id = get_post_meta( $post_id, '_user_id', true );
				update_user_meta( $user_id, '_user_status', $status );
				update_user_meta( $user_id, 'rejected_note', $rejected_note );
				
				$u = new WP_User( $user_id );
				if ( 'active' === $status ) {

						$wp_roles = new WP_Roles();
						$names    = $wp_roles->get_names();

					foreach ( $names as $key => $value ) {
						$u->remove_role( $key );
					}
					$u->add_role( $user_role_set );

					foreach ( $term_list as $term_remove ) {

						wp_remove_object_terms( $post_id, $term_remove->slug, 'wholesale_user_roles', true );
					}

					wp_set_object_terms( $post_id, $user_role_set, 'wholesale_user_roles', true );

					if ( 'sent' !== get_post_meta( $post_id, '_approval_notification', true ) ) {
						/**
						 * Hook
						 * 
						 * @since 1.0.0
						 */ 
						do_action( 'wwp_wholesale_user_request_approved', $user_id );
						update_post_meta( $post_id, '_approval_notification', 'sent' );
					}
				} elseif ( 'rejected' === $status ) {
						 
						$u->remove_role( 'wwp_wholesaler' );
						 
						$u->add_role( get_option( 'default_role' ) );
						/**
						 * Hook
						 * 
						 * @since 1.0.0
						 */ 
						do_action( 'wwp_wholesale_user_rejection_notification', $user_id );
				}
			}
		}

		public function update_user_status() {
			// Autosave
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return;
			}
			// AJAX
			if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
				return;
			}
			// Only administrators may approve/reject wholesale requests and assign wholesale roles.
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'request_user_role_nonce' ) ) {
				return;
			}
			$settings = get_option( 'wwp_wholesale_pricing_options', true );
			if ( isset( $_GET['post_id'] ) ) {
				$post_id = sanitize_text_field( wp_unslash( $_GET['post_id'] ) );
			}
			if ( isset( $_GET['user_status'] ) && isset( $_GET['post_type'] ) && 'wwp_requests' === sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) ) {
				$status = sanitize_text_field( wp_unslash( $_GET['user_status'] ) );

				$user_role_set = 'wwp_wholesaler';

				if ( isset( $settings['default_multipe_wholesale_roles'] ) && 'multiple' === $settings['wholesale_role'] ) {
					$user_role_set = $settings['default_multipe_wholesale_roles'];
				}

				$term_list = wp_get_post_terms( $post_id, 'wholesale_user_roles', array( 'fields' => 'all' ) );

				$allterms = get_terms( array(
					'taxonomy'   => 'wholesale_user_roles',
					'hide_empty' => false,
				) );

				$user_id = get_post_meta( $post_id, '_user_id', true );
				update_user_meta( $user_id, '_user_status', $status );
				update_post_meta( $post_id, '_user_status', $status );
				$u = new WP_User( $user_id );

				if ( 'active' === $status ) {

					$wp_roles = new WP_Roles();
					$names    = $wp_roles->get_names();

					foreach ( $names as $key => $value ) {
						$u->remove_role( $key );
					}
					$u->add_role( $user_role_set );
							
					wp_remove_object_terms( $post_id, 'wwp_wholesaler', 'wholesale_user_roles', true );
	
					wp_set_object_terms( $post_id, $user_role_set, 'wholesale_user_roles', true );

					if ( 'sent' !== get_post_meta( $post_id, '_approval_notification', true ) ) {
						/**
						 * Hook
						 * 
						 * @since 1.0.0
						 */ 
						do_action( 'wwp_wholesale_user_request_approved', $user_id );
						update_post_meta( $post_id, '_approval_notification', 'sent' );
					}
				} elseif ( 'rejected' === $status ) {
					foreach ( $allterms as $key => $value ) {
						$u->remove_role( 'wwp_wholesaler' );
					}
						$u->add_role( get_option( 'default_role' ) );
						/**
						 * Hook
						 * 
						 * @since 1.0.0
						 */
						do_action( 'wwp_wholesale_user_rejection_notification', $user_id );
				}
			}
		}
	}
	new WWP_Easy_Wholesale_Requests();
}