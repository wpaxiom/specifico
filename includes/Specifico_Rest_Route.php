<?php
/**
 * Specifico Settings Rest Route
 *
 * @package specifico
 * @author WpAxiom <info@wpaxiom.com>
 * @version 1.0.0
 * @since 1.0.0
 */

namespace WpAxiom\Specifico;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Settings Rest Route Class
 */
class Specifico_Rest_Route {

	/**
	 * Initialize Settings Rest Route
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'create_rest_routes' ));
	}

	/**
	 * Init Rest Route
	 */
	public function create_rest_routes(): void {
		/**
		 * Specifications
		 */
		register_rest_route( 'specifico/v1', '/specification/select', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_selected_specification' ],
			'permission_callback' => [ $this, 'can_manage_products' ],
		] );

		register_rest_route( 'specifico/v1', '/specification', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_specifications' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );
		register_rest_route( 'specifico/v1', '/specification', [
			'methods'             => 'POST',
			'callback'            => [ $this, 'save_specification' ],
			'permission_callback' => [ $this, 'save_permission_settings' ],
		] );

		register_rest_route('specifico/v1', '/specification/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_specification' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );		register_rest_route('specifico/v1', '/specification/(?P<id>\d+)', [
			'methods'             => 'DELETE',
			'callback'            => [ $this, 'delete_specification' ],
			'permission_callback' => [ $this, 'delete_permission_settings' ],
		] );
		register_rest_route('specifico/v1', '/specification/(?P<id>\d+)', [
			'methods'             => 'PUT',
			'callback'            => [ $this, 'update_specification' ],
			'permission_callback' => [ $this, 'update_permission_settings' ],
		] );
		register_rest_route('specifico/v1', '/specification/(?P<id>\d+)/preview', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_specification_preview' ],
			'permission_callback' => [ $this, 'can_manage_products' ],
		] );
		
		/**
		 * Groups
		 */

		register_rest_route( 'specifico/v1', '/groups/select', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_selected_groups' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );

		register_rest_route( 'specifico/v1', '/groups', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_groups' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );

		register_rest_route( 'specifico/v1', '/groups', [
			'methods'             => 'POST',
			'callback'            => [ $this, 'save_groups' ],
			'permission_callback' => [ $this, 'save_permission_settings' ],
		] );

		register_rest_route('specifico/v1', '/groups/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_group' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );

		register_rest_route('specifico/v1', '/groups/(?P<id>\d+)', [
			'methods'             => 'DELETE',
			'callback'            => [ $this, 'delete_group' ],
			'permission_callback' => [ $this, 'delete_permission_settings' ],
		] );

		register_rest_route('specifico/v1', '/groups/(?P<id>\d+)', [
			'methods'             => 'PUT',
			'callback'            => [ $this, 'update_group' ],
			'permission_callback' => [ $this, 'update_permission_settings' ],
		] );

		/* Mapping */
		register_rest_route( 'specifico/v1', '/mapping', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_mapping' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );

		register_rest_route( 'specifico/v1', '/mapping', [
			'methods'             => 'PUT',
			'callback'            => [ $this, 'update_mapping' ],
			'permission_callback' => [ $this, 'update_permission_settings' ],
		] );

		register_rest_route( 'specifico/v1', '/categories', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_product_categories' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );

		register_rest_route( 'specifico/v1', '/tags', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_product_tags' ],
			'permission_callback' => [ $this, 'get_permission_settings' ],
		] );


		/**
		 * Product Option
		 */

		register_rest_route( 'specifico/v1', '/option/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_product_option' ],
			'permission_callback' => [ $this, 'can_edit_product_meta' ],
		] );

		register_rest_route( 'specifico/v1', '/option/group/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_product_option_group' ],
			'permission_callback' => [ $this, 'can_edit_product_meta' ],
		] );

		register_rest_route( 'specifico/v1', '/option/group/(?P<id>\d+)', [
			'methods'             => 'DELETE',
			'callback'            => [ $this, 'delete_product_option_group' ],
			'permission_callback' => [ $this, 'can_edit_product_meta' ],
		] );

		register_rest_route( 'specifico/v1', '/option/variations/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_product_variation_options' ],
			'permission_callback' => [ $this, 'can_edit_product_meta' ],
		] );

		/**
		 * Attributes
		 */

		register_rest_route( 'specifico/v1', '/attribute/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_product_attribute' ],
			'permission_callback' => [ $this, 'can_manage_products' ],
		] );

		register_rest_route( 'specifico/v1', '/attribute/default/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_product_default_attribute' ],
			'permission_callback' => [ $this, 'can_edit_product_meta' ],
		] );

		/**
		 * settings
		 */
		register_rest_route( 'specifico/v1', '/settings', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_settings' ),
			'permission_callback' => array( $this, 'get_permission_settings' ),
		) );
		register_rest_route( 'specifico/v1', '/settings', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'save_settings' ),
			'permission_callback' => array( $this, 'save_permission_settings' ),
		) );

		/**
		 * Product comparison (public, powers the frontend compare drawer).
		 */
		register_rest_route( 'specifico/v1', '/compare', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_comparison' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'ids' => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		) );

		/**
		 * Import / Export
		 */
		register_rest_route( 'specifico/v1', '/export', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'export_data' ),
			'permission_callback' => array( $this, 'get_permission_settings' ),
		) );
		register_rest_route( 'specifico/v1', '/import', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'import_data' ),
			'permission_callback' => array( $this, 'save_permission_settings' ),
		) );
		register_rest_route( 'specifico/v1', '/import/prepare', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'prepare_import_data' ),
			'permission_callback' => array( $this, 'save_permission_settings' ),
		) );
		register_rest_route( 'specifico/v1', '/import/step', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'step_import_data' ),
			'permission_callback' => array( $this, 'save_permission_settings' ),
		) );
	}

	/**
	 * Permission check for reading Specifico data.
	 *
	 * All REST routes serve the authenticated React admin (the storefront table
	 * is server-rendered in Frontend\Tab, not via REST), and several endpoints
	 * expose internal plugin configuration, so reads require admin access too.
	 */
	public function get_permission_settings(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Permission check for creating Specifico data.
	 */
	public function save_permission_settings(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Permission check for updating Specifico data.
	 */
	public function update_permission_settings(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Permission check for deleting Specifico data.
	 */
	public function delete_permission_settings(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Permission check for product-scoped routes whose {id} is a product.
	 *
	 * These power the "Specification Settings" metabox on the WooCommerce
	 * product editor, so the check is object-specific: the user must be able to
	 * edit that exact product. This intentionally allows Shop Managers (who can
	 * edit products) without requiring full `manage_options` access.
	 */
	public function can_edit_product_meta( $request ): bool {
		return current_user_can( 'edit_post', (int) $request['id'] );
	}

	/**
	 * Permission check for product-area routes that read shared specification
	 * data (the {id}, when present, is a spec table, not a product). Available
	 * to any role that can edit products, e.g. the metabox and Mapping screen.
	 */
	public function can_manage_products(): bool {
		return current_user_can( 'edit_products' );
	}

	/**
	 * Get Selected Specification tables
	 */
	public function get_selected_specification() {
		$args = [
			'post_type'   => 'specifico-table',
			'numberposts' => -1,
		];

		$specifications = get_posts( $args );

		$data_arr = [];

		$index = 0;
		foreach ( $specifications as $specification ) {
			$data_arr[ $index ]['value'] = $specification->ID;
			$data_arr[ $index ]['label'] = $specification->post_title;
			$index++;
		}

		return rest_ensure_response( $data_arr ) ;
	}

	/**
	 * Save Route Settings for specification table
	 */
	public function save_specification( $res ) {

		//return rest_ensure_response($res);
		$data = $res->get_json_params();
		$args = array(
			'post_title'  => $data['title'],
			'post_author' => get_current_user_id(),
			'post_status' => 'publish',
			'post_type'   => 'specifico-table',
		);

		if ( $data['meta'] ) {
			foreach ( $data['meta'] as $meta_key => $values ) {
				$args['meta_input'][ $meta_key ] = $values;
			}
		}

		$post_id = wp_insert_post( $args, true );

		$posts = get_posts(
			[
				'numberposts' => -1,
				'post_type'   => 'specifico-table',
				'fields'      => 'ids',
			]
		);

		update_option( '_specifico_tables', count($posts), true );

		return rest_ensure_response( $post_id );
	}

	/**
	 * Get single specification
	 */
	public function get_specification( $res ) {
		$post = get_post( $res['id'] );

		if ( $post ) {
			$data = [];
			$data['id'] = $post->ID;
			$data['name'] = $post->post_title;
			$data['status'] = get_post_meta($post->ID, '_specifico_status', true) ? 1 : 0;

			$groups = get_post_meta($post->ID, '_specifico_groups', true);

			if ( $groups ) {
				$data['groups'] = $groups;
			}

			return rest_ensure_response( $data );
		}
	}

	/**
	 * Render-ready preview data for a specification table (block editor preview).
	 *
	 * Mirrors the frontend "specific-table" render path so the Gutenberg block
	 * shows the same table (groups, style, sub-headings) as the storefront.
	 *
	 * @param WP_REST_Request $res Request object.
	 * @return WP_REST_Response
	 */
	public function get_specification_preview( $res ) {
		$table_id = (int) $res['id'];

		$groups = \WpAxiom\Specifico\Mapping_Resolver::get_table_groups( $table_id );
		$groups = \WpAxiom\Specifico\Multilingual::translate_groups( $groups );
		$groups = apply_filters( 'specifico_table_groups', $groups, 0 );

		$style    = \WpAxiom\Specifico\Settings::table_style();
		$show_sub = \WpAxiom\Specifico\Settings::show_group_headings();

		return rest_ensure_response( [
			'id'        => $table_id,
			'groups'    => $groups,
			'style'     => $style,
			'style_vars' => \WpAxiom\Specifico\Frontend\Custom_Style::inline_vars( $style ),
			'show_sub'  => $show_sub,
		] );
	}

	/**
	 * Get Route Settings for specification table
	 */
	public function get_specifications( $request ) {
		$per_page = isset( $request['per_page'] ) ? max( 1, (int) $request['per_page'] ) : 10;
		$page     = isset( $request['page'] ) ? max( 1, (int) $request['page'] ) : 1;
		$search   = isset( $request['search'] ) ? sanitize_text_field( $request['search'] ) : '';

		$args = [
			'post_type'      => 'specifico-table',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_key'       => '_specifico_status', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin-only listing of specification tables.
		];

		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$query = new \WP_Query( $args );

		$data_arr = [];

		$index = 0;
		foreach ( $query->posts as $spec ) {
			$data_arr[ $index ]['id'] = $spec->ID;
			$data_arr[ $index ]['name'] = $spec->post_title;
			$data_arr[ $index ]['status'] = (int) get_post_meta($spec->ID, '_specifico_status', true);
			$groups_arr = [];
			$groups = get_post_meta( $spec->ID, '_specifico_groups', true );

			if ( $groups ) {
				foreach ( $groups as $group ) {
					$groups_arr[] = $group['label'];
				}
			}

			$data_arr[ $index ]['groups'] = $groups_arr;
			$index++;
		}

		return rest_ensure_response(
			[
				'rows'  => $data_arr,
				'total' => (int) $query->found_posts,
			]
		);
	}

	/**
	 * Update Route settings for specification table
	 */
	public function update_specification( $res ) {
		$data = $res->get_json_params();
		$args = array(
			'ID'          => $res['id'],
			'post_title'  => $data['title'],
			'post_author' => get_current_user_id(),
			'post_status' => 'publish',
			'post_type'   => 'specifico-table',
		);

		if ( $data['meta'] ) {
			foreach ( $data['meta'] as $meta_key => $values ) {
				$args['meta_input'][ $meta_key ] = $values;
			}
		}

		// Group order before the save, so product values can follow their groups.
		$old_groups = get_post_meta( (int) $res['id'], '_specifico_groups', true );

		$post_id = wp_update_post( $args, true );

		if ( ! is_wp_error( $post_id ) && isset( $args['meta_input']['_specifico_groups'] ) ) {
			$this->remap_table_groups( (int) $res['id'], $old_groups, $args['meta_input']['_specifico_groups'] );
		}

		return rest_ensure_response( $post_id );
	}

	/**
	 * Delete specification
	 */
	public function delete_specification( $res ) {
		$deleted_post = wp_delete_post( $res['id'], true);

		// Recount the actual published tables rather than decrementing, so the
		// cached count can't drift out of sync with reality (mirrors groups).
		$posts = get_posts(
			[
				'numberposts' => -1,
				'post_type'   => 'specifico-table',
				'fields'      => 'ids',
			]
		);
		update_option( '_specifico_tables', count( $posts ), true );

		return rest_ensure_response( $deleted_post ) ;
	}

	/**
	 * Get all available groups for specification table
	 */
	public function get_selected_groups() {
		$args = [
			'post_type'   => 'specifico-groups',
			'numberposts' => -1,
		];

		$groups = get_posts( $args );

		$data_arr = [];

		$index = 0;
		foreach ( $groups as $group ) {
			$data_arr[ $index ]['value'] = $group->ID;
			$data_arr[ $index ]['label'] = $group->post_title;
			$index++;
		}

		return rest_ensure_response( $data_arr ) ;
	}

	/**
	 * Get Route Settings for Groups table
	 */
	public function get_groups( $request ) {
		$per_page = isset( $request['per_page'] ) ? max( 1, (int) $request['per_page'] ) : 10;
		$page     = isset( $request['page'] ) ? max( 1, (int) $request['page'] ) : 1;
		$search   = isset( $request['search'] ) ? sanitize_text_field( $request['search'] ) : '';

		$args = [
			'post_type'      => 'specifico-groups',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		];

		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$query = new \WP_Query( $args );

		$data_arr = [];

		$index = 0;
		foreach ( $query->posts as $group ) {
			$data_arr[ $index ]['id'] = $group->ID;
			$data_arr[ $index ]['name'] = $group->post_title;
			$data_arr[ $index ]['slug'] = $group->post_name;
			$index++;
		}

		return rest_ensure_response(
			[
				'rows'  => $data_arr,
				'total' => (int) $query->found_posts,
			]
		);
	}

	/**
	 * Recount published group posts and store the total in the
	 * `_specifico_groups` option used by the admin menu.
	 */
	private function refresh_groups_count(): void {
		$posts = get_posts(
			[
				'numberposts' => -1,
				'post_type'   => 'specifico-groups',
				'fields'      => 'ids',
			]
		);

		update_option( '_specifico_groups', count( $posts ), true );
	}

	/**
	 * Get Route Settings for single Group
	 */
	public function get_group( $res ) {
		$post = get_post( $res['id'] );

		if ( $post ) {
			$attr       = get_post_meta( $post->ID, '_specifico_attr', true );
			$clean_attr = $this->sanitize_group_attributes( $attr, $post->ID );

			// Lazily backfill stable row IDs for groups created before 1.0.8.
			if ( $clean_attr !== $attr ) {
				update_post_meta( $post->ID, '_specifico_attr', $clean_attr );
			}

			$data = [];
			$data['id'] = $post->ID;
			$data['name'] = $post->post_title;
			$data['slug'] = $post->post_name;
			$data['attr'] = $clean_attr;

			return rest_ensure_response( $data );
		}
	}

	/**
	 * Save Route Settings for Groups table
	 */
	public function save_groups( $res ) {

		//return rest_ensure_response($res);
		$data = $res->get_json_params();
		$args = array(
			'post_title'  => $data['title'],
			'post_author' => get_current_user_id(),
			'post_status' => 'publish',
			'post_type'   => 'specifico-groups',
		);

		if ( ! empty( $data['meta'] ) ) {
			foreach ( $data['meta'] as $meta_key => $values ) {
				$args['meta_input'][ $meta_key ] = '_specifico_attr' === $meta_key
					? $this->sanitize_group_attributes( $values )
					: $values;
			}
		}

		$post_id = wp_insert_post( $args, true );

		$this->refresh_groups_count();

		return rest_ensure_response( $post_id );
	}

	/**
	 * Update Route Settings for group table
	 */
	public function update_group( $res ) {

		$group_id = (int) $res['id'];
		$data     = $res->get_json_params();
		$args     = array(
			'ID'          => $group_id,
			'post_title'  => $data['title'],
			'post_author' => get_current_user_id(),
			'post_status' => 'publish',
			'post_type'   => 'specifico-groups',
		);

		// Row order before the save, so product values can follow their rows.
		$old_ids = array_column( $this->sanitize_group_attributes( get_post_meta( $group_id, '_specifico_attr', true ), $group_id ), 'id' );

		if ( ! empty( $data['meta'] ) ) {
			foreach ( $data['meta'] as $meta_key => $values ) {
				// Rows loaded for editing carry their IDs (get_group backfills
				// them), so a row without one is new and gets a fresh ID.
				$args['meta_input'][ $meta_key ] = '_specifico_attr' === $meta_key
					? $this->sanitize_group_attributes( $values )
					: $values;
			}
		}

		$post_id = wp_update_post( $args, true );

		if ( ! is_wp_error( $post_id ) && isset( $args['meta_input']['_specifico_attr'] ) ) {
			$this->remap_group_rows( $group_id, $old_ids, array_column( $args['meta_input']['_specifico_attr'], 'id' ) );
		}

		return rest_ensure_response( $post_id );
	}

	/**
	 * Keep product values on their rows when a group's rows move.
	 *
	 * Products that inherit a table store their own values by position,
	 * `_specifico_inherit_values[ group index ][ row index ]`. When rows of a
	 * group are reordered or removed, every product whose table uses that group
	 * has its values moved to the rows' new positions, and values of removed
	 * rows are dropped. Appending rows changes no positions and touches nothing.
	 *
	 * @param int   $group_id Group post ID.
	 * @param array $old_ids  Row IDs in their order before the save.
	 * @param array $new_ids  Row IDs in their order after the save.
	 * @return int Number of products updated.
	 */
	private function remap_group_rows( $group_id, array $old_ids, array $new_ids ) {
		$map = self::position_map( $old_ids, $new_ids );
		if ( null === $map ) {
			return 0;
		}

		// Where this group sits in each table that uses it.
		$positions = [];
		$table_ids = get_posts( [
			'post_type'      => 'specifico-table',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		] );

		foreach ( $table_ids as $table_id ) {
			foreach ( array_values( (array) get_post_meta( $table_id, '_specifico_groups', true ) ) as $gi => $group ) {
				if ( is_array( $group ) && (int) ( $group['value'] ?? 0 ) === (int) $group_id ) {
					$positions[ (int) $table_id ][] = $gi;
				}
			}
		}

		return $this->rewrite_inherit_values(
			array_keys( $positions ),
			static function ( array $values, $table_id ) use ( $positions, $map ) {
				foreach ( $positions[ $table_id ] as $gi ) {
					if ( isset( $values[ $gi ] ) && is_array( $values[ $gi ] ) ) {
						$values[ $gi ] = self::move_keys( $values[ $gi ], $map );
					}
				}
				return $values;
			}
		);
	}

	/**
	 * Keep product values on their groups when a table's groups move.
	 *
	 * Same as remap_group_rows(), one level up: values are stored under the
	 * group's position in the table, so reordering or removing groups moves or
	 * drops them. A group used twice is matched occurrence by occurrence.
	 *
	 * @param int   $table_id   Table post ID.
	 * @param mixed $old_groups Table `_specifico_groups` before the save.
	 * @param mixed $new_groups Table `_specifico_groups` after the save.
	 * @return int Number of products updated.
	 */
	private function remap_table_groups( $table_id, $old_groups, $new_groups ) {
		$map = self::position_map( self::group_occurrences( $old_groups ), self::group_occurrences( $new_groups ) );
		if ( null === $map ) {
			return 0;
		}

		return $this->rewrite_inherit_values(
			[ $table_id ],
			static function ( array $values ) use ( $map ) {
				return self::move_keys( $values, $map );
			}
		);
	}

	/**
	 * Label each group in a table list by ID and occurrence ("12#0", "12#1").
	 *
	 * @param mixed $groups Table `_specifico_groups`: [ { value, label }, ... ].
	 * @return string[]
	 */
	private static function group_occurrences( $groups ) {
		$seen = [];
		$out  = [];

		foreach ( array_values( (array) $groups ) as $group ) {
			$id     = is_array( $group ) ? (int) ( $group['value'] ?? 0 ) : 0;
			$n      = $seen[ $id ] ?? 0;
			$out[]  = $id . '#' . $n;
			$seen[ $id ] = $n + 1;
		}

		return $out;
	}

	/**
	 * Map each old position to its new one by identity.
	 *
	 * @param array $old_ids Identities in their old order.
	 * @param array $new_ids Identities in their new order.
	 * @return array|null [ old index => new index or null when removed ], or
	 *                    null when no position changes.
	 */
	private static function position_map( array $old_ids, array $new_ids ) {
		$new_index = array_flip( array_map( 'strval', array_values( $new_ids ) ) );
		$map       = [];
		$moved     = false;

		foreach ( array_values( $old_ids ) as $old => $id ) {
			$map[ $old ] = $new_index[ (string) $id ] ?? null;
			$moved       = $moved || $map[ $old ] !== $old;
		}

		return $moved ? $map : null;
	}

	/**
	 * Re-key a position-keyed list with a position map, dropping removed entries.
	 *
	 * @param array $list [ position => value ].
	 * @param array $map  From position_map().
	 * @return array
	 */
	private static function move_keys( array $list, array $map ) {
		$out = [];

		foreach ( $list as $position => $value ) {
			$to = $map[ (int) $position ] ?? null;
			if ( null !== $to ) {
				$out[ $to ] = $value;
			}
		}
		ksort( $out );

		return $out;
	}

	/**
	 * Rewrite the saved values of every product that inherits one of the given tables.
	 *
	 * @param int[]    $table_ids Table post IDs.
	 * @param callable $rewrite   Receives the product's `_specifico_inherit_values`
	 *                            and the table ID, returns the new values.
	 * @return int Number of products updated.
	 */
	private function rewrite_inherit_values( array $table_ids, callable $rewrite ) {
		$table_ids = array_map( 'intval', $table_ids );
		if ( ! $table_ids ) {
			return 0;
		}

		$product_ids = get_posts( [
			'post_type'      => 'product',
			'post_status'    => array_keys( get_post_stati() ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_specifico_inherit_values', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs only when saved rows or groups move.
			'lang'           => '', // Polylang: every language.
		] );

		$updated = 0;

		foreach ( $product_ids as $product_id ) {
			$values = get_post_meta( $product_id, '_specifico_inherit_values', true );
			if ( ! is_array( $values ) || ! $values ) {
				continue;
			}

			$match = Mapping_Resolver::resolve( $product_id );
			if ( ! $match || ! in_array( (int) $match['table_id'], $table_ids, true ) ) {
				continue;
			}

			$new = array_filter( $rewrite( $values, (int) $match['table_id'] ) );
			if ( $new === $values ) {
				continue;
			}

			if ( $new ) {
				update_post_meta( $product_id, '_specifico_inherit_values', $new );
			} else {
				delete_post_meta( $product_id, '_specifico_inherit_values' );
			}
			++$updated;
		}

		return $updated;
	}

	/**
	 * Sanitize group attributes and ensure every row has a persistent ID.
	 *
	 * @param mixed $attributes Submitted or stored attribute rows.
	 * @param int   $group_id   Existing group ID, used for deterministic legacy IDs.
	 * @return array
	 */
	private function sanitize_group_attributes( $attributes, $group_id = 0 ) {
		$clean = [];
		$seen  = [];

		foreach ( (array) $attributes as $index => $attribute ) {
			if ( ! is_array( $attribute ) ) {
				continue;
			}

			$row_id = ! empty( $attribute['id'] )
				? sanitize_key( (string) $attribute['id'] )
				: ( $group_id
					? 'group-' . (int) $group_id . '-row-' . (int) $index
					: sanitize_key( wp_generate_uuid4() ) );

			// Row IDs must stay unique: product values and variation values
			// are matched to rows by them.
			if ( '' === $row_id || isset( $seen[ $row_id ] ) ) {
				$row_id = sanitize_key( wp_generate_uuid4() );
			}
			$seen[ $row_id ] = true;

			$row = [
				'id'             => $row_id,
				'attributeName'  => sanitize_text_field( $attribute['attributeName'] ?? '' ),
				'attributeValue' => wp_kses_post( $attribute['attributeValue'] ?? '' ),
				'attributeType'  => sanitize_key( $attribute['attributeType'] ?? 'text' ),
				'defaultValue'   => wp_kses_post( $attribute['defaultValue'] ?? '' ),
			];

			// Optional value source ("acf:field_abc123", "wc_attr:pa_color").
			// The typed value stays as the fallback for products where the
			// source is empty.
			$source = Value_Source::sanitize_row( $attribute );
			if ( '' !== $source ) {
				$row['source'] = $source;
			}

			$clean[] = $row;
		}

		return $clean;
	}

	/**
	 * delete Route Settings for single group
	 */
	public function delete_group( $res ) {
		$deleted_post = wp_delete_post( $res['id'], true);

		$this->refresh_groups_count();

		return rest_ensure_response( $deleted_post ) ;
	}

	/**
	 * Get mapping settings
	 */
	public function get_mapping() {
		$data = get_option( '_specifico_mapping' );
		if ( $data ) {
			return rest_ensure_response( $data );
		} else {
			return false;
		}
	}

	/**
	 * Update mapping settings
	 */
	public function update_mapping( $res ) {
		$data = $res->get_json_params();
		update_option( '_specifico_mapping', $data, true );
		return rest_ensure_response( 'mapping updated' );
	}

	/**
	 * Get Product Categories
	 */
	public function get_product_categories() {
		$args = [
			'taxonomy' => 'product_cat',
		];

		$terms = get_terms( $args );

		$categories = [];

		foreach ( $terms as $term ) {
			$categories[] = [
				'label' => $term->name,
				'value' => $term->term_id,
			];
		}

		return rest_ensure_response( $categories );
	}

	/**
	 * Get Product Categories
	 */
	public function get_product_tags() {
		$args = [
			'taxonomy' => 'product_tag',
		];

		$terms = get_terms( $args );

		$tags = [];

		if ( $terms ) {
			foreach ( $terms as $term ) {
				$tags[] = [
					'label' => $term->name,
					'value' => $term->term_id,
				];
			}
		}

		return rest_ensure_response( $tags );
	}

	public function get_product_option( $res ) {
		$product_id = (int) $res['id'];

		$override = get_post_meta( $product_id, '_specifico_override', true );
		$groups   = get_post_meta( $product_id, '_specifico_groups', true );
		$groups   = is_array( $groups ) ? $this->ensure_product_group_row_keys( $groups ) : [];

		if ( 'custom' === $override && $groups !== get_post_meta( $product_id, '_specifico_groups', true ) ) {
			update_post_meta( $product_id, '_specifico_groups', $groups );
		}

		$inherit_values = get_post_meta( $product_id, '_specifico_inherit_values', true );

		$data = [
			'id'             => $product_id,
			'spec'           => 'yes' === get_post_meta( $product_id, '_specifico_spec', true ) ? 1 : 0,
			'override'       => 'custom' === $override ? 'custom' : '',
			// Sourced rows carry the product's current source value for placeholders.
			'groups'         => Value_Source::annotate( $groups, $product_id ),
			'inherit_values' => is_array( $inherit_values ) ? $inherit_values : [],
		];

		// Resolve what the mapping would show for this product, regardless of
		// override mode. The metabox always shows the inherited preview so the
		// merchant sees what they'd get if they unchecked Custom.
		$match = Mapping_Resolver::resolve( $product_id );

		if ( $match && $data['inherit_values'] ) {
			$data['inherit_values'] = Value_Source::drop_stale_overrides(
				Mapping_Resolver::get_table_groups( $match['table_id'] ),
				$data['inherit_values']
			);
		}

		$data['inherited'] = $match
			? [
				'table_id'    => $match['table_id'],
				'table_name'  => $match['table_name'],
				'match_type'  => $match['match_type'],
				'match_value' => $match['match_value'],
				// The baseline the metabox compares edits against, so it holds
				// this product's source values where a row reads one, as plain
				// text because that is what the inputs hold.
				'groups'      => Value_Source::plain_sourced( Value_Source::apply( Mapping_Resolver::get_table_groups( $match['table_id'] ), $product_id ) ),
			]
			: null;

		return rest_ensure_response( $data );
	}

	/**
	 * Backfill stable keys on custom per-product rows created before 1.0.8.
	 *
	 * @param array $groups Product override groups.
	 * @return array
	 */
	private function ensure_product_group_row_keys( $groups ) {
		foreach ( $groups as $gi => $group ) {
			foreach ( (array) ( $group['inputGroups'] ?? [] ) as $ri => $row ) {
				if ( ! isset( $groups[ $gi ]['inputGroups'][ $ri ][0] ) ) {
					continue;
				}

				if ( empty( $groups[ $gi ]['inputGroups'][ $ri ][0]['key'] ) ) {
					$groups[ $gi ]['inputGroups'][ $ri ][0]['key'] = sanitize_key( 'row-' . wp_generate_uuid4() );
				}
			}
		}

		return $groups;
	}

	public function get_product_option_group( $res ) {
		$post_id = $res['id'];

		if ( $post_id && get_post_meta( $post_id, '_specifico_groups', true ) ) {
			$data = true;
		} else {
			$data = false;
		}

		return rest_ensure_response( $data );
	}

	public function delete_product_option_group( $res ) {
		$post_id = $res['id'];

		if ( $post_id ) {
			delete_post_meta( $post_id, '_specifico_groups' );
			delete_post_meta( $post_id, '_specifico_table' );
			update_post_meta( $post_id, '_specifico_spec', 0 );
			update_post_meta( $post_id, '_specifico_type', array(
				'label' => 'Default',
				'value' => 'default',
			) );
		}

		return rest_ensure_response( 'Group deleted successfully' );
	}

	/**
	 * Variations of a product plus the specification values stored for each.
	 *
	 * Powers the per-variation editor in the product metabox: every variation
	 * comes back with a human label, and `_specifico_var_values` is returned
	 * normalized as (`[variation][stable_row_key] => value`). A row missing from that map
	 * inherits the product's own value.
	 *
	 * @param \WP_REST_Request $res Request ({id} = parent product ID).
	 * @return \WP_REST_Response
	 */
	public function get_product_variation_options( $res ) {
		$product_id = (int) $res['id'];
		$payload    = [
			'variations' => [],
			'values'     => [],
		];

		if ( ! $product_id || ! function_exists( 'wc_get_product' ) ) {
			return rest_ensure_response( $payload );
		}

		$product = wc_get_product( $product_id );

		if ( ! $product instanceof \WC_Product || ! $product->is_type( 'variable' ) ) {
			return rest_ensure_response( $payload );
		}

		if ( 'custom' === get_post_meta( $product_id, '_specifico_override', true ) ) {
			$custom_groups = get_post_meta( $product_id, '_specifico_groups', true );
			if ( is_array( $custom_groups ) ) {
				$keyed_groups = $this->ensure_product_group_row_keys( $custom_groups );
				if ( $keyed_groups !== $custom_groups ) {
					update_post_meta( $product_id, '_specifico_groups', $keyed_groups );
				}
			}
		}

		$default_id = Mapping_Resolver::default_variation_id( $product_id );
		$sources    = $this->product_wc_sources( $product_id );

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}

			$label = function_exists( 'wc_get_formatted_variation' )
				? wc_get_formatted_variation( $variation, true, false )
				: '';

			$payload['variations'][] = [
				'id'         => (int) $variation_id,
				'label'      => '' !== $label ? $label : $variation->get_name(),
				'attributes' => $variation->get_attributes(),
				'default'    => (int) $variation_id === (int) $default_id,
				// What linked rows show for this variation: [ source => text ].
				'sourced'    => (object) array_filter(
					array_map(
						static function ( $source ) use ( $variation ) {
							return Value_Source::plain( Value_Source::variation_value( $source, $variation ) );
						},
						array_combine( $sources, $sources )
					),
					'strlen'
				),
			];
		}

		$values = get_post_meta( $product_id, '_specifico_var_values', true );

		// A translated product carries the source product's variation IDs
		// until its own values are saved; show them under this product's IDs.
		if ( is_array( $values ) ) {
			foreach ( $payload['variations'] as $variation ) {
				$source_id = \WpAxiom\Specifico\Multilingual::default_language_post_id( $variation['id'] );
				if ( ! isset( $values[ $variation['id'] ] ) && isset( $values[ $source_id ] ) ) {
					$values[ $variation['id'] ] = $values[ $source_id ];
				}
			}
		}

		if ( is_array( $values ) ) {
			$groups = Mapping_Resolver::resolve_product_groups( $product_id );

			foreach ( $values as $variation_id => $stored_rows ) {
				if ( ! is_array( $stored_rows ) ) {
					continue;
				}

				foreach ( $groups as $gi => $group ) {
					if ( ! empty( $group['auto'] ) ) {
						continue;
					}

					foreach ( (array) ( $group['inputGroups'] ?? [] ) as $ri => $row ) {
						$row_key = Mapping_Resolver::row_key( $row, $gi, $ri );
						$value   = null;

						if ( array_key_exists( $row_key, $stored_rows ) && ! is_array( $stored_rows[ $row_key ] ) ) {
							$value = $stored_rows[ $row_key ];
						} elseif ( array_key_exists( 'position-' . $gi . '-' . $ri, $stored_rows ) && ! is_array( $stored_rows[ 'position-' . $gi . '-' . $ri ] ) ) {
							$value = $stored_rows[ 'position-' . $gi . '-' . $ri ];
						} elseif ( isset( $stored_rows[ $gi ] ) && is_array( $stored_rows[ $gi ] ) && array_key_exists( $ri, $stored_rows[ $gi ] ) ) {
							$value = $stored_rows[ $gi ][ $ri ];
						}

						if ( null !== $value && '' !== (string) $value ) {
							$payload['values'][ (int) $variation_id ][ $row_key ] = (string) $value;
						}
					}
				}
			}
		}

		return rest_ensure_response( $payload );
	}

	/**
	 * WooCommerce sources used by the tables a product can show: its mapped
	 * table and its own custom table.
	 *
	 * @param int $product_id Product ID.
	 * @return string[]
	 */
	private function product_wc_sources( $product_id ) {
		$custom  = get_post_meta( $product_id, '_specifico_groups', true );
		$groups  = array_merge( Mapping_Resolver::resolve_groups( $product_id ), is_array( $custom ) ? array_values( $custom ) : [] );
		$sources = [];

		foreach ( $groups as $group ) {
			foreach ( is_array( $group ) ? (array) ( $group['inputGroups'] ?? [] ) : [] as $row ) {
				$source = Value_Source::sanitize( $row[1]['source'] ?? '' );
				if ( Value_Source::is_wc( $source ) ) {
					$sources[ $source ] = $source;
				}
			}
		}

		return array_values( $sources );
	}

	public function get_product_attribute( $res ) {
		$data = Mapping_Resolver::get_table_groups( (int) $res['id'] );

		// Copying a table into a product's custom table: show that product's
		// current source values next to the copied rows.
		$product_id = isset( $res['product'] ) ? absint( $res['product'] ) : 0;
		if ( $product_id && current_user_can( 'edit_post', $product_id ) ) {
			$data = Value_Source::annotate( $data, $product_id );
		}

		return rest_ensure_response( $data );
	}

	public function get_product_default_attribute( $res ) {
		$product_id = (int) $res['id'];
		if ( ! $product_id ) {
			return rest_ensure_response( [] );
		}

		$groups = Mapping_Resolver::resolve_groups( $product_id );
		return rest_ensure_response( $groups );
	}

	/**
	 * Get Options Settings
	 */
	public function get_settings() {
		// With defaults filled in, so the screen shows what the storefront renders
		// before anything is saved.
		return rest_ensure_response( \WpAxiom\Specifico\Settings::get() );
	}

	/**
	 * Save Options Settings
	 */
	public function save_settings( $res ) {

		$data = $res->get_json_params();

		if ( is_array( $data ) ) {
			if ( isset( $data['tab_title'] ) ) {
				$data['tab_title'] = sanitize_text_field( $data['tab_title'] );
			}
			if ( isset( $data['wc_additional_info'] ) ) {
				$allowed                    = [ 'keep', 'remove', 'remove_if_specs' ];
				$data['wc_additional_info'] = in_array( $data['wc_additional_info'], $allowed, true ) ? $data['wc_additional_info'] : 'keep';
			}

			// AI agent tools (Abilities API + MCP). Off unless explicitly enabled.
			if ( isset( $data['ai_agents'] ) ) {
				$data['ai_agents'] = (bool) $data['ai_agents'];
			}

			// The Specifications product tab (off when a template block shows the table).
			if ( isset( $data['show_tab'] ) ) {
				$data['show_tab'] = (bool) $data['show_tab'];
			}

			// Variable products: automatic variation-attribute rows.
			if ( isset( $data['variable_attribute_rows'] ) ) {
				$data['variable_attribute_rows'] = (bool) $data['variable_attribute_rows'];
			}

			// Product comparison.
			foreach ( [ 'enable_comparison', 'compare_highlight', 'compare_on_single', 'compare_on_archive' ] as $bool_key ) {
				if ( isset( $data[ $bool_key ] ) ) {
					$data[ $bool_key ] = (bool) $data[ $bool_key ];
				}
			}
			if ( isset( $data['compare_max'] ) ) {
				$data['compare_max'] = max( 2, min( 4, (int) $data['compare_max'] ) );
			}
			if ( isset( $data['compare_page'] ) ) {
				$data['compare_page'] = absint( $data['compare_page'] );
			}
			$allowed_btn_styles = [ 'theme', 'solid', 'outline', 'pill', 'custom' ];
			if ( isset( $data['compare_btn_style'] ) ) {
				$data['compare_btn_style'] = in_array( $data['compare_btn_style'], $allowed_btn_styles, true ) ? $data['compare_btn_style'] : 'theme';
			}
			// Shop/archive-card compare button is styled independently of the single-page one.
			if ( isset( $data['compare_btn_style_archive'] ) ) {
				$data['compare_btn_style_archive'] = in_array( $data['compare_btn_style_archive'], $allowed_btn_styles, true ) ? $data['compare_btn_style_archive'] : 'theme';
			}

			// Custom table appearance: whitelist keys and sanitize each CSS value.
			if ( isset( $data['custom_styles'] ) && is_array( $data['custom_styles'] ) ) {
				$data['custom_styles'] = \WpAxiom\Specifico\Frontend\Custom_Style::sanitize_table( $data['custom_styles'] );
			}

			// Custom compare-button appearance (single page + shop/archive card).
			if ( isset( $data['compare_btn_styles'] ) && is_array( $data['compare_btn_styles'] ) ) {
				$data['compare_btn_styles'] = \WpAxiom\Specifico\Frontend\Custom_Style::sanitize_button( $data['compare_btn_styles'] );
			}
			if ( isset( $data['compare_btn_styles_archive'] ) && is_array( $data['compare_btn_styles_archive'] ) ) {
				$data['compare_btn_styles_archive'] = \WpAxiom\Specifico\Frontend\Custom_Style::sanitize_button( $data['compare_btn_styles_archive'] );
			}

			// Comparison-table style + custom appearance.
			if ( isset( $data['compare_table_style'] ) ) {
				$allowed                     = [ 'default', 'custom' ];
				$data['compare_table_style'] = in_array( $data['compare_table_style'], $allowed, true ) ? $data['compare_table_style'] : 'default';
			}
			if ( isset( $data['compare_table_styles'] ) && is_array( $data['compare_table_styles'] ) ) {
				$data['compare_table_styles'] = \WpAxiom\Specifico\Frontend\Custom_Style::sanitize_compare_table( $data['compare_table_styles'] );
			}
		}

		update_option('_specifico_settings', $data);
		return rest_ensure_response( 'settings updated successfully' );
	}

	/**
	 * Return the rendered comparison table for a set of product IDs.
	 *
	 * Public and read-only: it exposes the same specification data already
	 * printed in each product's Specifications tab, so no auth is required.
	 */
	public function get_comparison( $request ) {
		$ids = Frontend\Comparison::parse_ids( (string) $request->get_param( 'ids' ) );

		if ( count( $ids ) < 2 ) {
			return new \WP_Error( 'specifico_compare_min', __( 'Select at least two products to compare.', 'specifico' ), array( 'status' => 400 ) );
		}

		return rest_ensure_response( array( 'html' => Frontend\Comparison::get_html( $ids ) ) );
	}

	/**
	 * Export all Specifico data as a portable JSON envelope.
	 */
	public function export_data( $request ) {
		$include_products = '0' !== (string) $request->get_param( 'include_products' );

		return rest_ensure_response( Import_Export::build_export( $include_products ) );
	}

	/**
	 * Import an uploaded JSON file (Specifico or competitor format, auto-detected).
	 *
	 * `mode=detect` returns a dry-run summary (counts only, no writes); any other
	 * value applies the import.
	 */
	public function import_data( $request ) {
		$data = $this->read_uploaded_json( $request );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$dry_run = 'detect' === (string) $request->get_param( 'mode' );

		// Block concurrent (apply) imports; detection is read-only.
		if ( ! $dry_run ) {
			if ( get_transient( 'specifico_importing' ) ) {
				return new \WP_Error( 'specifico_busy', __( 'Another import is already in progress.', 'specifico' ), array( 'status' => 409 ) );
			}
			set_transient( 'specifico_importing', 1, 30 * MINUTE_IN_SECONDS );
		}

		$summary = Import_Export::import( $data, $dry_run );

		if ( ! $dry_run ) {
			delete_transient( 'specifico_importing' );
		}

		return rest_ensure_response( $summary );
	}

	/**
	 * Begin a chunked import: validate the upload, normalize it, and return a
	 * session id + totals. The actual writing happens in import_step().
	 */
	public function prepare_import_data( $request ) {
		$data = $this->read_uploaded_json( $request );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$result = Import_Export::prepare_import( $data );

		if ( isset( $result['error'] ) ) {
			return new \WP_Error( 'specifico_import_error', $result['error'], array( 'status' => 400 ) );
		}

		return rest_ensure_response( $result );
	}

	/**
	 * Process the next batch of a prepared import and return its progress.
	 */
	public function step_import_data( $request ) {
		$session = sanitize_text_field( (string) $request->get_param( 'session' ) );

		if ( '' === $session ) {
			return new \WP_Error( 'specifico_no_session', __( 'Missing import session.', 'specifico' ), array( 'status' => 400 ) );
		}

		return rest_ensure_response( Import_Export::step_import( $session ) );
	}

	/**
	 * Read and JSON-decode an uploaded file from a REST request.
	 *
	 * @return array|\WP_Error Decoded array, or an error response.
	 */
	private function read_uploaded_json( $request ) {
		$files = $request->get_file_params();
		$file  = $files['file'] ?? null;

		if ( empty( $file ) || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return new \WP_Error( 'specifico_no_file', __( 'No file was uploaded.', 'specifico' ), array( 'status' => 400 ) );
		}

		if ( (int) $file['size'] <= 0 || (int) $file['size'] > 20 * MB_IN_BYTES ) {
			return new \WP_Error( 'specifico_bad_size', __( 'The file is empty or too large.', 'specifico' ), array( 'status' => 400 ) );
		}

		$contents = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading an uploaded temp file.
		$data     = json_decode( $contents, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return new \WP_Error( 'specifico_bad_json', __( 'The file is not valid JSON.', 'specifico' ), array( 'status' => 400 ) );
		}

		return $data;
	}
}

// End of file Specifico_Rest_Route.php.
