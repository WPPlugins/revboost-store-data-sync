<?php
/**
 * Class Column Model
 *
 * Defines and maps WordPress & WooCommerce data columns for Google Sheets synchronization.
 * Supports: Products, Orders, Users, Posts & Pages, and Visitor Tracking.
 * Contains explicit editable/read-only definitions for REST API sync.
 *
 * @package RevBoostStoreDataSync
 * @since   1.0.0
 */

namespace Revsheet;

defined( 'ABSPATH' ) || die( 'No script kiddies please!' );

if ( ! class_exists( '\Revsheet\Column' ) ) {

	/**
	 * Class Column
	 */
	class Column {

		/**
		 * Get all standard WooCommerce Product sync columns.
		 *
		 * @return array
		 */
		public static function get_product_columns() {
			$columns = [
				'id' => [
					'label'    => __( 'ID', 'revboost-store-data-sync' ),
					'field'    => 'id',
					'type'     => 'core',
					'weight'   => 1,
					'editable' => false,
					'required' => true,
				],
				'parent_id' => [
					'label'    => __( 'Parent ID', 'revboost-store-data-sync' ),
					'field'    => 'parent_id',
					'type'     => 'core',
					'weight'   => 2,
					'editable' => false,
					'required' => true,
				],
				'product_type' => [
					'label'    => __( 'Type', 'revboost-store-data-sync' ),
					'field'    => 'product_type',
					'type'     => 'core',
					'weight'   => 3,
					'editable' => false,
					'required' => true,
				],
				'title' => [
					'label'    => __( 'Product Name', 'revboost-store-data-sync' ),
					'field'    => 'name',
					'type'     => 'core',
					'weight'   => 4,
					'editable' => true,
				],
				'regular_price' => [
					'label'    => __( 'Regular Price', 'revboost-store-data-sync' ),
					'field'    => 'regular_price',
					'type'     => 'pricing',
					'weight'   => 5,
					'editable' => true,
				],
				'sale_price' => [
					'label'    => __( 'Sale Price', 'revboost-store-data-sync' ),
					'field'    => 'sale_price',
					'type'     => 'pricing',
					'weight'   => 6,
					'editable' => true,
				],
				'stock' => [
					'label'    => __( 'Stock', 'revboost-store-data-sync' ),
					'field'    => 'stock',
					'type'     => 'inventory',
					'weight'   => 7,
					'editable' => true,
				],
				'sku' => [
					'label'    => __( 'SKU', 'revboost-store-data-sync' ),
					'field'    => 'sku',
					'type'     => 'inventory',
					'weight'   => 8,
					'editable' => true,
				],
				'post_status' => [
					'label'    => __( 'Status', 'revboost-store-data-sync' ),
					'field'    => 'post_status',
					'type'     => 'core',
					'weight'   => 9,
					'editable' => true,
				],
				'description' => [
					'label'    => __( 'Description', 'revboost-store-data-sync' ),
					'field'    => 'description',
					'type'     => 'content',
					'weight'   => 10,
					'editable' => true,
				],
				'short_description' => [
					'label'    => __( 'Short Description', 'revboost-store-data-sync' ),
					'field'    => 'short_description',
					'type'     => 'content',
					'weight'   => 11,
					'editable' => true,
				],
				'categories' => [
					'label'    => __( 'Category', 'revboost-store-data-sync' ),
					'field'    => 'categories',
					'type'     => 'taxonomy',
					'weight'   => 12,
					'editable' => true,
				],
				'tags' => [
					'label'    => __( 'Tags', 'revboost-store-data-sync' ),
					'field'    => 'tags',
					'type'     => 'taxonomy',
					'weight'   => 13,
					'editable' => true,
				],
				'image_url' => [
					'label'    => __( 'Image URL', 'revboost-store-data-sync' ),
					'field'    => 'image_url',
					'type'     => 'media',
					'weight'   => 14,
					'editable' => true,
				],
			];

			return apply_filters( 'revsheet_product_columns', $columns );
		}

		/**
		 * Get all standard WooCommerce Order sync columns.
		 *
		 * @return array
		 */
		public static function get_order_columns() {
			$columns = [
				'order_id' => [
					'label'    => __( 'Order ID', 'revboost-store-data-sync' ),
					'field'    => 'order_id',
					'type'     => 'core',
					'weight'   => 1,
					'editable' => false,
					'required' => true,
				],
				'status' => [
					'label'    => __( 'Status', 'revboost-store-data-sync' ),
					'field'    => 'status',
					'type'     => 'core',
					'weight'   => 2,
					'editable' => true,
				],
				'date_created' => [
					'label'    => __( 'Date', 'revboost-store-data-sync' ),
					'field'    => 'date_created',
					'type'     => 'core',
					'weight'   => 3,
					'editable' => false,
				],
				'order_items' => [
					'label'    => __( 'Order Items', 'revboost-store-data-sync' ),
					'field'    => 'order_items',
					'type'     => 'items',
					'weight'   => 4,
					'editable' => false,
				],
				'customer_name' => [
					'label'    => __( 'Customer Name', 'revboost-store-data-sync' ),
					'field'    => 'customer_name',
					'type'     => 'customer',
					'weight'   => 5,
					'editable' => false,
				],
				'billing_email' => [
					'label'    => __( 'Billing Email', 'revboost-store-data-sync' ),
					'field'    => 'billing_email',
					'type'     => 'customer',
					'weight'   => 6,
					'editable' => false,
				],
				'billing_phone' => [
					'label'    => __( 'Billing Phone', 'revboost-store-data-sync' ),
					'field'    => 'billing_phone',
					'type'     => 'customer',
					'weight'   => 7,
					'editable' => true,
				],
				'whatsapp_link' => [
					'label'    => __( 'WhatsApp Chat (Clickable Link)', 'revboost-store-data-sync' ),
					'field'    => 'whatsapp_link',
					'type'     => 'customer',
					'weight'   => 7.5,
					'editable' => false,
				],
				'order_total' => [
					'label'    => __( 'Order Total', 'revboost-store-data-sync' ),
					'field'    => 'order_total',
					'type'     => 'pricing',
					'weight'   => 8,
					'editable' => false,
				],
				'currency' => [
					'label'    => __( 'Currency', 'revboost-store-data-sync' ),
					'field'    => 'currency',
					'type'     => 'pricing',
					'weight'   => 9,
					'editable' => false,
				],
				'payment_method' => [
					'label'    => __( 'Payment Method', 'revboost-store-data-sync' ),
					'field'    => 'payment_method',
					'type'     => 'payment',
					'weight'   => 10,
					'editable' => false,
				],
				'items_count' => [
					'label'    => __( 'Items Count', 'revboost-store-data-sync' ),
					'field'    => 'items_count',
					'type'     => 'items',
					'weight'   => 11,
					'editable' => false,
				],
				'item_names' => [
					'label'    => __( 'Product Names', 'revboost-store-data-sync' ),
					'field'    => 'item_names',
					'type'     => 'items',
					'weight'   => 12,
					'editable' => false,
				],
				'item_skus' => [
					'label'    => __( 'Item SKUs', 'revboost-store-data-sync' ),
					'field'    => 'item_skus',
					'type'     => 'items',
					'weight'   => 13,
					'editable' => false,
				],
				'item_quantities' => [
					'label'    => __( 'Quantities', 'revboost-store-data-sync' ),
					'field'    => 'item_quantities',
					'type'     => 'items',
					'weight'   => 14,
					'editable' => false,
				],
				'shipping_method' => [
					'label'    => __( 'Shipping Method', 'revboost-store-data-sync' ),
					'field'    => 'shipping_method',
					'type'     => 'shipping',
					'weight'   => 15,
					'editable' => false,
				],
				'shipping_address' => [
					'label'    => __( 'Shipping Address', 'revboost-store-data-sync' ),
					'field'    => 'shipping_address',
					'type'     => 'shipping',
					'weight'   => 16,
					'editable' => false,
				],
				'customer_note' => [
					'label'    => __( 'Customer Note', 'revboost-store-data-sync' ),
					'field'    => 'customer_note',
					'type'     => 'content',
					'weight'   => 17,
					'editable' => false,
				],
			];

			return apply_filters( 'revsheet_order_columns', $columns );
		}

		/**
		 * Retrieve all distinct WooCommerce Order Item Meta keys from database.
		 *
		 * @return array
		 */
		public static function get_order_itemmeta_keys() {
			global $wpdb;
			if ( ! function_exists( 'wc_get_orders' ) ) {
				return [];
			}

			$table = esc_sql( $wpdb->prefix . 'woocommerce_order_itemmeta' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
			if ( $found !== $table ) {
				return [];
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$sql = "SELECT DISTINCT meta_key FROM {$table} WHERE meta_key NOT LIKE '\\_line_tax_data%' ORDER BY meta_key ASC LIMIT 100";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$results = $wpdb->get_col( $sql );

			return is_array( $results ) ? array_values( array_filter( $results ) ) : [];
		}


		/**
		 * Get all standard WordPress User sync columns.
		 *
		 * @return array
		 */
		public static function get_user_columns() {
			$columns = [
				'user_id' => [
					'label'    => __( 'ID', 'revboost-store-data-sync' ),
					'field'    => 'ID',
					'type'     => 'core',
					'weight'   => 1,
					'editable' => false,
					'required' => true,
				],
				'user_login' => [
					'label'    => __( 'Username', 'revboost-store-data-sync' ),
					'field'    => 'user_login',
					'type'     => 'core',
					'weight'   => 2,
					'editable' => false,
				],
				'user_email' => [
					'label'    => __( 'Email', 'revboost-store-data-sync' ),
					'field'    => 'user_email',
					'type'     => 'core',
					'weight'   => 3,
					'editable' => true,
				],
				'display_name' => [
					'label'    => __( 'Full Name', 'revboost-store-data-sync' ),
					'field'    => 'display_name',
					'type'     => 'core',
					'weight'   => 4,
					'editable' => true,
				],
				'role' => [
					'label'    => __( 'Role', 'revboost-store-data-sync' ),
					'field'    => 'role',
					'type'     => 'core',
					'weight'   => 5,
					'editable' => false,
				],
				'registered_date' => [
					'label'    => __( 'Registered Date', 'revboost-store-data-sync' ),
					'field'    => 'user_registered',
					'type'     => 'core',
					'weight'   => 6,
					'editable' => false,
				],
				'billing_phone' => [
					'label'    => __( 'Billing Phone', 'revboost-store-data-sync' ),
					'field'    => 'billing_phone',
					'type'     => 'customer',
					'weight'   => 7,
					'editable' => true,
				],
				'whatsapp_link' => [
					'label'    => __( 'WhatsApp Chat', 'revboost-store-data-sync' ),
					'field'    => 'whatsapp_link',
					'type'     => 'customer',
					'weight'   => 8,
					'editable' => false,
				],
			];

			return apply_filters( 'revsheet_user_columns', $columns );
		}

		/**
		 * Get all standard WordPress Posts & Pages sync columns.
		 *
		 * @return array
		 */
		public static function get_post_columns() {
			$columns = [
				'post_id' => [
					'label'    => __( 'ID', 'revboost-store-data-sync' ),
					'field'    => 'ID',
					'type'     => 'core',
					'weight'   => 1,
					'editable' => false,
					'required' => true,
				],
				'post_title' => [
					'label'    => __( 'Title', 'revboost-store-data-sync' ),
					'field'    => 'post_title',
					'type'     => 'core',
					'weight'   => 2,
					'editable' => true,
				],
				'post_content' => [
					'label'    => __( 'Post Content', 'revboost-store-data-sync' ),
					'field'    => 'post_content',
					'type'     => 'core',
					'weight'   => 3,
					'editable' => true,
				],
				'post_status' => [
					'label'    => __( 'Status', 'revboost-store-data-sync' ),
					'field'    => 'post_status',
					'type'     => 'core',
					'weight'   => 4,
					'editable' => true,
				],
				'categories' => [
					'label'    => __( 'Categories', 'revboost-store-data-sync' ),
					'field'    => 'categories',
					'type'     => 'taxonomy',
					'weight'   => 5,
					'editable' => true,
				],
				'tags' => [
					'label'    => __( 'Tags', 'revboost-store-data-sync' ),
					'field'    => 'tags',
					'type'     => 'taxonomy',
					'weight'   => 6,
					'editable' => true,
				],
			];

			return apply_filters( 'revsheet_post_columns', $columns );
		}

		/**
		 * Get all Live Website Visitor Tracking sync columns.
		 *
		 * @return array
		 */
		public static function get_visitor_columns() {
			$columns = [
				'ip_address' => [
					'label'    => __( 'Visitor IP Address (Anonymized)', 'revboost-store-data-sync' ),
					'field'    => 'ip_address',
					'type'     => 'tracking',
					'weight'   => 1,
					'editable' => false,
				],
				'visited_url' => [
					'label'    => __( 'Visited Page URL', 'revboost-store-data-sync' ),
					'field'    => 'visited_url',
					'type'     => 'tracking',
					'weight'   => 2,
					'editable' => false,
				],
				'page_title' => [
					'label'    => __( 'Page Title', 'revboost-store-data-sync' ),
					'field'    => 'page_title',
					'type'     => 'tracking',
					'weight'   => 3,
					'editable' => false,
				],
				'page_views' => [
					'label'    => __( 'Page Views (Unique Visits)', 'revboost-store-data-sync' ),
					'field'    => 'page_views',
					'type'     => 'tracking',
					'weight'   => 4,
					'editable' => false,
				],
				'referrer' => [
					'label'    => __( 'Traffic Source', 'revboost-store-data-sync' ),
					'field'    => 'referrer',
					'type'     => 'tracking',
					'weight'   => 5,
					'editable' => false,
				],
				'device_type' => [
					'label'    => __( 'Device', 'revboost-store-data-sync' ),
					'field'    => 'device_type',
					'type'     => 'tracking',
					'weight'   => 6,
					'editable' => false,
				],
				'browser' => [
					'label'    => __( 'Browser', 'revboost-store-data-sync' ),
					'field'    => 'browser',
					'type'     => 'tracking',
					'weight'   => 7,
					'editable' => false,
				],
				'timestamp' => [
					'label'    => __( 'Time Visited', 'revboost-store-data-sync' ),
					'field'    => 'timestamp',
					'type'     => 'tracking',
					'weight'   => 8,
					'editable' => false,
				],
			];

			return apply_filters( 'revsheet_visitor_columns', $columns );
		}

		/**
		 * Get all standard Abandoned Cart / Checkout Draft sync columns.
		 * Only clean, real checkout order fields (Name, Phone, WhatsApp, Email, Products, Total, Address, Time).
		 *
		 * @return array
		 */
		public static function get_abandoned_cart_columns() {
			$columns = [
				'id' => [
					'label'    => __( 'Lead ID', 'revboost-store-data-sync' ),
					'field'    => 'id',
					'type'     => 'core',
					'weight'   => 0,
					'editable' => false,
					'required' => true,
				],
				'user_id' => [
					'label'    => __( 'User ID', 'revboost-store-data-sync' ),
					'field'    => 'user_id',
					'type'     => 'customer',
					'weight'   => 1,
					'editable' => false,
				],
				'customer_name' => [
					'label'    => __( 'Customer Name', 'revboost-store-data-sync' ),
					'field'    => 'customer_name',
					'type'     => 'customer',
					'weight'   => 1,
					'editable' => false,
					'required' => true,
				],
				'billing_phone' => [
					'label'    => __( 'Phone Number', 'revboost-store-data-sync' ),
					'field'    => 'billing_phone',
					'type'     => 'customer',
					'weight'   => 2,
					'editable' => false,
				],
				'whatsapp_link' => [
					'label'    => __( 'WhatsApp Chat (Clickable)', 'revboost-store-data-sync' ),
					'field'    => 'whatsapp_link',
					'type'     => 'customer',
					'weight'   => 3,
					'editable' => false,
				],
				'billing_email' => [
					'label'    => __( 'Email Address', 'revboost-store-data-sync' ),
					'field'    => 'billing_email',
					'type'     => 'customer',
					'weight'   => 4,
					'editable' => false,
				],
				'cart_items' => [
					'label'    => __( 'Cart Products & Qty', 'revboost-store-data-sync' ),
					'field'    => 'cart_items',
					'type'     => 'items',
					'weight'   => 5,
					'editable' => false,
				],
				'cart_total' => [
					'label'    => __( 'Cart Total', 'revboost-store-data-sync' ),
					'field'    => 'cart_total',
					'type'     => 'pricing',
					'weight'   => 6,
					'editable' => false,
				],
				'address' => [
					'label'    => __( 'Delivery Address', 'revboost-store-data-sync' ),
					'field'    => 'address',
					'type'     => 'shipping',
					'weight'   => 7,
					'editable' => false,
				],
				'city' => [
					'label'    => __( 'City', 'revboost-store-data-sync' ),
					'field'    => 'city',
					'type'     => 'shipping',
					'weight'   => 8,
					'editable' => false,
				],
				'status' => [
					'label'    => __( 'Follow-up Status', 'revboost-store-data-sync' ),
					'field'    => 'status',
					'type'     => 'core',
					'weight'   => 9,
					'editable' => true,
				],
				'date_created' => [
					'label'    => __( 'Time Captured', 'revboost-store-data-sync' ),
					'field'    => 'date_created',
					'type'     => 'core',
					'weight'   => 10,
					'editable' => false,
				],
			];
			return apply_filters( 'revsheet_abandoned_cart_columns', $columns );
		}

		/**
		 * Get all standard Stock Requests (Back-in-Stock Alert) columns.
		 *
		 * @return array
		 */
		public static function get_stock_request_columns() {
			$columns = [
				'request_id' => [
					'label'    => __( 'Log ID', 'revboost-store-data-sync' ),
					'field'    => 'request_id',
					'type'     => 'core',
					'weight'   => 0,
					'editable' => false,
					'required' => true,
				],
				'product_title' => [
					'label'    => __( 'Product Name', 'revboost-store-data-sync' ),
					'field'    => 'product_title',
					'type'     => 'core',
					'weight'   => 1,
					'editable' => false,
					'required' => true,
				],
				'phone' => [
					'label'    => __( 'Phone Number', 'revboost-store-data-sync' ),
					'field'    => 'phone',
					'type'     => 'customer',
					'weight'   => 2,
					'editable' => false,
				],
				'whatsapp_link' => [
					'label'    => __( 'WhatsApp Restock Button (Clickable)', 'revboost-store-data-sync' ),
					'field'    => 'whatsapp_link',
					'type'     => 'customer',
					'weight'   => 3,
					'editable' => false,
				],
				'product_id' => [
					'label'    => __( 'Product ID', 'revboost-store-data-sync' ),
					'field'    => 'product_id',
					'type'     => 'core',
					'weight'   => 4,
					'editable' => false,
				],
				'product_sku' => [
					'label'    => __( 'SKU', 'revboost-store-data-sync' ),
					'field'    => 'product_sku',
					'type'     => 'core',
					'weight'   => 5,
					'editable' => false,
				],
				'product_url' => [
					'label'    => __( 'Product URL', 'revboost-store-data-sync' ),
					'field'    => 'product_url',
					'type'     => 'core',
					'weight'   => 6,
					'editable' => false,
				],
				'status' => [
					'label'    => __( 'Stock Status', 'revboost-store-data-sync' ),
					'field'    => 'status',
					'type'     => 'core',
					'weight'   => 7,
					'editable' => true,
				],
				'date_created' => [
					'label'    => __( 'Request Date', 'revboost-store-data-sync' ),
					'field'    => 'date_created',
					'type'     => 'core',
					'weight'   => 8,
					'editable' => false,
				],
			];
			return apply_filters( 'revsheet_stock_request_columns', $columns );
		}

		/**
		 * Master getter for any source type.
		 *
		 * @param string $source 'product', 'order', 'user', 'post', 'visitor', or 'abandoned_cart'.
		 * @return array
		 */
		public static function get_columns( $source = 'product' ) {
			switch ( $source ) {
				case 'order':
					return self::get_order_columns();
				case 'user':
					return self::get_user_columns();
				case 'visitor':
					return self::get_visitor_columns();
				case 'abandoned_cart':
				case 'checkout_draft':
					return self::get_abandoned_cart_columns();
				case 'stock_request':
				case 'stock_alert':
					return self::get_stock_request_columns();
				case 'post':
				case 'page':
					return self::get_post_columns();
				case 'product':
				default:
					return self::get_product_columns();
			}
		}

		/**
		 * Get header column labels array for a given source.
		 *
		 * @param string $source 'product', 'order', 'user', 'post', or 'visitor'.
		 * @return array List of string labels.
		 */
		public static function get_column_names( $source = 'product' ) {
			$columns = self::get_columns( $source );
			return array_column( array_values( $columns ), 'label' );
		}

		/**
		 * Check whether a field / column is editable for a given source.
		 *
		 * @param string $source Data source: 'product', 'order', 'user', 'post', 'visitor'.
		 * @param string $field_key Field key or label.
		 * @return bool
		 */
		public static function is_field_editable( $source, $field_key ) {
			if ( 'visitor' === $source ) {
				return false;
			}

			// Any Order Item Meta column is strictly Read-Only
			if ( 'order' === $source ) {
				$raw_key = (string) $field_key;
				if ( false !== stripos( $raw_key, '[item meta' ) || false !== stripos( $raw_key, 'itemmeta' ) || 0 === strpos( $raw_key, 'itemmeta_' ) ) {
					return false;
				}
			}

			$clean = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], (string) $field_key ) ) );
			$clean = trim( $clean, '_' );

			// Strictly read-only system / primary keys
			$strict_readonly = [
				'id', 'order_id', 'product_id', 'post_id', 'user_id', 'request_id', 'log_id', 'order_number', 'order_#', 'orderid',
				'parent_id', 'parent', 'parent_product_id',
				'product_type', 'type',
			];
			if ( in_array( $clean, $strict_readonly, true ) ) {
				return false;
			}

			if ( 'stock_request' === $source ) {
				return in_array( $clean, [ 'status', 'stock_status', 'request_status' ], true );
			}

			if ( 'order' === $source ) {
				$readonly_order = [ 'order_items', 'items', 'line_items', 'items_summary', 'order_total', 'total', 'amount', 'date_created', 'date' ];
				if ( in_array( $clean, $readonly_order, true ) ) {
					return false;
				}
			}

			if ( 'user' === $source ) {
				$readonly_user = [ 'registered_date', 'user_registered', 'role' ];
				if ( in_array( $clean, $readonly_user, true ) ) {
					return false;
				}
			}

			// Categories & Tags are always editable for product and post
			$tax_keys = [
				'categories', 'category', 'product_cat', 'product_categories', 'post_categories',
				'tags', 'tag', 'product_tag', 'product_tags', 'post_tags'
			];
			if ( in_array( $clean, $tax_keys, true ) ) {
				return true;
			}

			$columns = self::get_columns( $source );

			// Normalize common aliases to schema keys
			$aliases = [
				'stock_qty'       => 'stock',
				'stock_quantity'  => 'stock',
				'stock_status'    => 'stock',
				'post_status'     => 'post_status',
				'product_status'  => 'post_status',
				'order_status'    => 'status',
				'image'           => 'image_url',
				'image_url'       => ( 'post' === $source ? 'featured_image' : 'image_url' ),
			];

			if ( isset( $aliases[ $clean ] ) ) {
				$clean = $aliases[ $clean ];
			}

			foreach ( $columns as $key => $col ) {
				$norm_key   = strtolower( trim( (string) $key ) );
				$norm_field = strtolower( trim( (string) ( $col['field'] ?? '' ) ) );
				$norm_label = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], (string) ( $col['label'] ?? '' ) ) ) );
				$norm_label = trim( $norm_label, '_' );

				if ( $clean === $norm_key || $clean === $norm_field || $clean === $norm_label ) {
					return ! empty( $col['editable'] );
				}
			}

			// Allow custom meta fields to be editable by default!
			return (bool) apply_filters( 'revsheet_is_custom_field_editable', true, $source, $field_key );
		}

		/**
		 * Check whether a field / column is part of the standard core schema or internal row data.
		 *
		 * @param string $source Data source: 'product', 'order', 'user', 'post', 'visitor'.
		 * @param string $field_key Field key or label.
		 * @return bool True if standard core schema column, false if dynamic meta field.
		 */
		public static function is_core_column( $source, $field_key ) {
			$clean = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$', '#' ], [ '_', '_', '_', '', '', '', '' ], (string) $field_key ) ) );
			$clean = trim( $clean, '_' );

			if ( '' === $clean ) {
				return true;
			}

			// Internal sheet synchronization properties
			$internal_keys = [
				'row', 'rownumber', 'index_number', 'revsheet_extra_data_info',
				'extra_data_info', 'mode', 'action', '_row', '_rownumber'
			];
			if ( in_array( $clean, $internal_keys, true ) ) {
				return true;
			}

			// Normalized aliases mapped to schema keys
			$aliases = [
				'id'                      => 'id',
				'order_id'                => 'order_id',
				'order_number'            => 'order_id',
				'order_#'                 => 'order_id',
				'orderid'                 => 'order_id',
				'order_status'            => 'status',
				'product_id'              => 'id',
				'productid'               => 'id',
				'post_id'                 => 'post_id',
				'postid'                  => 'post_id',
				'user_id'                 => 'user_id',
				'userid'                  => 'user_id',
				'username'                => 'user_login',
				'user_name'               => 'user_login',
				'email'                   => 'billing_email',
				'user_email'              => 'user_email',
				'total_amount'            => 'order_total',
				'total'                   => 'order_total',
				'amount'                  => 'order_total',
				'items'                   => 'order_items',
				'line_items'              => 'order_items',
				'items_summary'           => 'items_count',
				'payment_gateway'         => 'payment_method',
				'payment_method_title'    => 'payment_method',
				'customer'                => 'customer_name',
				'customer_email'          => 'billing_email',
				'show_billing_email'      => 'billing_email',
				'customer_phone'          => 'billing_phone',
				'show_billing_phone'      => 'billing_phone',
				'billing_first_name'      => 'customer_name',
				'billing_last_name'       => 'customer_name',
				'show_billing_first_name' => 'customer_name',
				'show_billing_last_name'  => 'customer_name',
				'shipping_address_1'      => 'shipping_address',
				'show_shipping_address_1' => 'shipping_address',
				'stock'                   => 'stock_quantity',
				'stock_qty'               => 'stock_quantity',
				'product_name'            => 'title',
				'name'                    => 'title',
				'post_title'              => 'title',
				'image'                   => 'image_url',
				'category'                => 'categories',
				'tag'                     => 'tags',
				'date'                    => 'date_created',
				'author'                  => 'post_author',
				'slug'                    => 'post_name',
				'content'                 => 'post_content',
				'excerpt'                 => 'post_excerpt',
				'live_url'                => 'permalink',
			];

			if ( 'order' === $source && 'id' === $clean ) {
				$clean = 'order_id';
			} elseif ( 'post' === $source && 'id' === $clean ) {
				$clean = 'post_id';
			} elseif ( 'user' === $source && 'id' === $clean ) {
				$clean = 'user_id';
			} elseif ( isset( $aliases[ $clean ] ) ) {
				$clean = $aliases[ $clean ];
			}

			// Core schema definition check from Column::get_columns
			$columns = self::get_columns( $source );
			foreach ( $columns as $key => $col ) {
				$norm_key   = strtolower( trim( (string) $key ) );
				$norm_field = strtolower( trim( (string) ( $col['field'] ?? '' ) ) );
				$norm_label = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$', '#' ], [ '_', '_', '_', '', '', '', '' ], (string) ( $col['label'] ?? '' ) ) ) );
				$norm_label = trim( $norm_label, '_' );

				if ( $clean === $norm_key || $clean === $norm_field || $clean === $norm_label ) {
					return true;
				}
			}

			// Built-in standard object attributes that belong to core objects rather than meta
			$standard_core_fields = [
				'product' => [
					'id', 'sku', '_sku', 'title', 'name', 'regular_price', 'sale_price',
					'stock_quantity', 'stock', '_stock', 'stock_status', '_stock_status',
					'status', 'post_status', 'product_status', 'publication_status',
					'type', 'product_type', 'parent_id', 'parent', 'parent_product_id',
					'categories', 'tags', 'image_url', 'image', 'date_modified', 'date_created',
					'weight', '_weight', 'length', '_length', 'width', '_width', 'height', '_height',
					'description', 'short_description', 'post_content', 'post_excerpt',
					'permalink', 'live_url', 'manage_stock', 'backorders', 'tax_status', 'tax_class'
				],
				'order'   => [
					'order_id', 'id', 'status', 'order_status', 'date_created', 'date',
					'customer_name', 'billing_first_name', 'billing_last_name',
					'billing_email', 'billing_phone', 'shipping_address', 'shipping_address_1',
					'customer_note', 'payment_method', 'currency', 'order_total', 'total',
					'items_count', 'order_items', 'item_names', 'item_skus', 'item_quantities', 'shipping_method'
				],
				'post'    => [
					'id', 'post_id', 'title', 'post_title', 'status', 'post_status',
					'content', 'post_content', 'excerpt', 'post_excerpt',
					'slug', 'post_name', 'author', 'post_author', 'date', 'post_date',
					'post_type', 'categories', 'tags', 'permalink', 'live_url'
				],
				'user'    => [
					'id', 'user_id', 'username', 'user_login', 'email', 'user_email',
					'user_pass', 'display_name', 'first_name', 'last_name', 'role',
					'registered_date', 'user_registered', 'orders_count', 'total_spent'
				],
			];

			if ( ! empty( $standard_core_fields[ $source ] ) && in_array( $clean, $standard_core_fields[ $source ], true ) ) {
				return true;
			}

			return false;
		}

		/**
		 * Get list of non-editable column keys and labels for a source.
		 *
		 * @param string $source
		 * @return array
		 */
		public static function get_readonly_fields( $source ) {
			$columns  = self::get_columns( $source );
			$readonly = [];
			foreach ( $columns as $key => $col ) {
				if ( empty( $col['editable'] ) ) {
					$readonly[] = strtolower( (string) $key );
					if ( ! empty( $col['field'] ) ) {
						$readonly[] = strtolower( (string) $col['field'] );
					}
					if ( ! empty( $col['label'] ) ) {
						$norm_label = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], (string) $col['label'] ) ) );
						$readonly[] = trim( $norm_label, '_' );
					}
				}
			}

			if ( 'order' === $source ) {
				$itemmeta_keys = self::get_order_itemmeta_keys();
				foreach ( $itemmeta_keys as $im_key ) {
					$readonly[] = strtolower( 'itemmeta_' . sanitize_key( $im_key ) );
					$readonly[] = strtolower( trim( $im_key, '_' ) );
					$readonly[] = strtolower( $im_key );
					$readonly[] = strtolower( trim( $im_key, '_' ) . '_item_meta' );
				}
			}

			return array_unique( $readonly );
		}

		/**
		 * Retrieve associative map of all product field keys and values.
		 * Used for dynamic column header alignment in Google Sheets.
		 *
		 * @param \WC_Product|int $product
		 * @return array
		 */
		public static function get_product_field_map( $product ) {
			if ( is_numeric( $product ) ) {
				$product = wc_get_product( $product );
			}

			if ( ! is_a( $product, 'WC_Product' ) ) {
				return [];
			}

			$p_id      = $product->get_id();
			$parent_id = method_exists( $product, 'get_parent_id' ) ? (int) $product->get_parent_id() : 0;

			// Merged Stock: numeric quantity when managing_stock is enabled, otherwise stock_status
			$stock_qty = $product->get_stock_quantity();
			if ( $product->managing_stock() && null !== $stock_qty && '' !== $stock_qty ) {
				$merged_stock = (string) $stock_qty;
			} else {
				$merged_stock = (string) $product->get_stock_status();
			}

			// Featured Image
			$img_id    = $product->get_image_id();
			$image_url = $img_id ? (string) wp_get_attachment_url( $img_id ) : '';

			// Categories & Tags
			$categories = '';
			$tags       = '';
			$target_id  = ( 'variation' === $product->get_type() && $parent_id > 0 ) ? $parent_id : $p_id;

			$cat_terms  = wp_get_post_terms( $target_id, 'product_cat', [ 'fields' => 'names' ] );
			if ( ! is_wp_error( $cat_terms ) && is_array( $cat_terms ) ) {
				$categories = implode( ', ', $cat_terms );
			}

			$tag_terms  = wp_get_post_terms( $target_id, 'product_tag', [ 'fields' => 'names' ] );
			if ( ! is_wp_error( $tag_terms ) && is_array( $tag_terms ) ) {
				$tags = implode( ', ', $tag_terms );
			}

			$date_mod = $product->get_date_modified() ? $product->get_date_modified()->date( 'Y-m-d H:i:s' ) : '';
			$date_cre = $product->get_date_created() ? $product->get_date_created()->date( 'Y-m-d H:i:s' ) : '';

			return [
				// ID
				'ID'                 => (string) $p_id,
				'id'                 => (string) $p_id,
				'product_id'         => (string) $p_id,
				'parent_id'          => $parent_id > 0 ? (string) $parent_id : '',
				'parent'             => $parent_id > 0 ? (string) $parent_id : '',
				'parent_product_id'  => $parent_id > 0 ? (string) $parent_id : '',
				// Type
				'type'               => (string) $product->get_type(),
				'product_type'       => (string) $product->get_type(),
				// Title & Name
				'name'               => (string) $product->get_name(),
				'title'              => (string) $product->get_name(),
				'product_name'       => (string) $product->get_name(),
				'product_title'      => (string) $product->get_name(),
				// Pricing
				'regular_price'      => (string) $product->get_regular_price(),
				'regular_price_$'    => (string) $product->get_regular_price(),
				'sale_price'         => (string) $product->get_sale_price(),
				'sale_price_$'       => (string) $product->get_sale_price(),
				'price'              => (string) $product->get_price(),
				// Inventory
				'stock'              => $merged_stock,
				'stock_quantity'     => $merged_stock,
				'stock_qty'          => $merged_stock,
				'stock_status'       => (string) $product->get_stock_status(),
				'manage_stock'       => $product->managing_stock() ? 'yes' : 'no',
				// SKU & Status
				'sku'                => (string) $product->get_sku(),
				'SKU'                => (string) $product->get_sku(),
				'status'             => (string) $product->get_status(),
				'post_status'        => (string) $product->get_status(),
				'product_status'     => (string) $product->get_status(),
				// Content
				'description'        => (string) $product->get_description(),
				'product_description'=> (string) $product->get_description(),
				'post_content'       => (string) $product->get_description(),
				'short_description'  => (string) $product->get_short_description(),
				'product_short_description' => (string) $product->get_short_description(),
				'post_excerpt'       => (string) $product->get_short_description(),
				// Taxonomies
				'category'           => $categories,
				'categories'         => $categories,
				'tags'               => $tags,
				'tag'                => $tags,
				// Media & Link
				'image'              => $image_url,
				'image_url'          => $image_url,
				'featured_image'     => $image_url,
				'permalink'          => (string) get_permalink( $p_id ),
				'url'                => (string) get_permalink( $p_id ),
				// Dates
				'date'               => $date_cre,
				'date_created'       => $date_cre,
				'date_modified'      => $date_mod,
				'last_updated'       => $date_mod,
				// Physical
				'weight'             => (string) $product->get_weight(),
				'length'             => (string) $product->get_length(),
				'width'              => (string) $product->get_width(),
				'height'             => (string) $product->get_height(),
			];
		}

		/**
		 * Extract a data row for a WooCommerce Product using WordPress/WooCommerce native functions.
		 * Supports core product properties, pricing, inventory, taxonomies, and custom metadata/attributes.
		 *
		 * @param \WC_Product|int $product
		 * @param array           $headers
		 * @return array
		 */
		public static function extract_product_row_data( $product, $headers = [] ) {
			if ( is_numeric( $product ) ) {
				$product = wc_get_product( $product );
			}

			if ( ! is_a( $product, 'WC_Product' ) ) {
				return [];
			}

			if ( empty( $headers ) ) {
				$headers = self::get_column_names( 'product' );
			}
			if ( function_exists( 'revsheet_dedupe_headers' ) ) {
				$headers = revsheet_dedupe_headers( $headers );
			}

			$product_data = self::get_product_field_map( $product );
			$p_id         = $product->get_id();
			$parent_id    = method_exists( $product, 'get_parent_id' ) ? (int) $product->get_parent_id() : 0;

			$row = [];
			foreach ( $headers as $h ) {
				$clean_h = trim( (string) $h );
				$norm    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], $clean_h ) ) );
				$norm    = trim( $norm, '_' );

				if ( isset( $product_data[ $clean_h ] ) ) {
					$row[] = $product_data[ $clean_h ];
				} elseif ( isset( $product_data[ $norm ] ) ) {
					$row[] = $product_data[ $norm ];
				} else {
					$extra_val = apply_filters( 'revsheet_extract_product_field_value', null, $product, $clean_h, $norm, $p_id, $parent_id );
					if ( null !== $extra_val ) {
						$row[] = is_scalar( $extra_val ) ? (string) $extra_val : '';
					} else {
						$meta_val = apply_filters( 'revsheet_extract_custom_meta_value', '', $product, $clean_h, $norm, 'product' );
						$row[]    = is_scalar( $meta_val ) ? (string) $meta_val : '';
					}
				}
			}

			return $row;
		}

		/**
		 * Generate a formatted, clickable WhatsApp chat link or formula for an order.
		 * Formatted as =HYPERLINK("https://wa.me/...", "💬 Chat on WhatsApp") so Google Sheets renders a live clickable button.
		 *
		 * @param string         $raw_phone Raw customer billing phone number.
		 * @param \WC_Order|null $order     WooCommerce order instance.
		 * @return array {
		 *     @type string $formula Google Sheets =HYPERLINK() formula.
		 *     @type string $url     Direct https://wa.me/... link.
		 * }
		 */
		public static function generate_order_whatsapp_link( $raw_phone, $order = null ) {
			if ( empty( $raw_phone ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			// Strip non-numeric characters except leading +
			$clean = preg_replace( '/[^0-9]/', '', (string) $raw_phone );
			if ( empty( $clean ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			// Country code resolution
			$country = $order && method_exists( $order, 'get_billing_country' ) ? strtoupper( (string) $order->get_billing_country() ) : '';
			if ( empty( $country ) && function_exists( 'wc_get_base_location' ) ) {
				$base_loc = wc_get_base_location();
				$country  = $base_loc['country'] ?? '';
			}

			// Prepend or fix country code if phone starts with local '0'
			if ( strpos( $clean, '0' ) === 0 ) {
				if ( 'BD' === $country || ( strlen( $clean ) === 11 && strpos( $clean, '01' ) === 0 ) ) {
					// Bangladesh: 01XXXXXXXXX -> 8801XXXXXXXXX
					$clean = '88' . $clean;
				} elseif ( 'GB' === $country || 'UK' === $country ) {
					// United Kingdom: 07XXXXXXXXX -> 447XXXXXXXXX
					$clean = '44' . substr( $clean, 1 );
				} elseif ( 'PK' === $country ) {
					// Pakistan: 03XXXXXXXXX -> 923XXXXXXXXX
					$clean = '92' . substr( $clean, 1 );
				} elseif ( 'IN' === $country ) {
					// India: 0XXXXXXXXXX -> 91XXXXXXXXXX
					$clean = '91' . substr( $clean, 1 );
				} elseif ( 'AU' === $country ) {
					// Australia: 04XXXXXXXX -> 614XXXXXXXX
					$clean = '61' . substr( $clean, 1 );
				}
			} elseif ( ( 'US' === $country || 'CA' === $country ) && strlen( $clean ) === 10 ) {
				// US/Canada: 10 digits -> prepend 1
				$clean = '1' . $clean;
			}

			// Format friendly message
			$wa_msg = '';
			if ( $order && is_a( $order, 'WC_Order' ) ) {
				$order_num  = (string) ( $order->get_order_number() ?: $order->get_id() );
				$site_name  = get_bloginfo( 'name' );
				$first_name = $order->get_billing_first_name();
				if ( empty( $first_name ) ) {
					$full_name  = trim( (string) $order->get_formatted_billing_full_name() );
					$first_name = $full_name ? explode( ' ', $full_name )[0] : __( 'Customer', 'revboost-store-data-sync' );
				}
				$order_total = $order->get_total();
				$currency    = $order->get_currency();

				$wa_msg = sprintf(
					/* translators: 1: Customer First Name, 2: Order Number, 3: Site Name, 4: Order Total, 5: Currency */
					__( 'Hi %1$s, thank you for your Order #%2$s on %3$s! Total: %4$s %5$s. How can we assist you with your order?', 'revboost-store-data-sync' ),
					$first_name,
					$order_num,
					$site_name,
					$order_total,
					$currency
				);
			} else {
				$site_name = get_bloginfo( 'name' );
				$wa_msg    = sprintf(
					/* translators: %s: Site Name */
					__( 'Hello! Contacting you from %s regarding your order.', 'revboost-store-data-sync' ),
					$site_name
				);
			}

			$wa_msg  = apply_filters( 'revsheet_order_whatsapp_message', $wa_msg, $order, $clean );
			$wa_url  = 'https://wa.me/' . $clean . ( ! empty( $wa_msg ) ? '?text=' . rawurlencode( $wa_msg ) : '' );
			$formula = '=HYPERLINK("' . $wa_url . '", "💬 Chat on WhatsApp")';

			return [
				'formula' => $formula,
				'url'     => $wa_url,
			];
		}

		/**
		 * Retrieve associative map of all order field keys and values.
		 * Used for dynamic column header alignment in Google Sheets.
		 *
		 * @param \WC_Order|int $order
		 * @return array
		 */
		public static function get_order_field_map( $order ) {
			if ( is_numeric( $order ) ) {
				$order = wc_get_order( $order );
			}

			if ( ! is_a( $order, 'WC_Order' ) ) {
				return [];
			}

			$order_items     = $order->get_items();
			$order_items_arr = [];
			$item_names      = [];
			$item_skus       = [];
			$item_qtys       = [];

			foreach ( $order_items as $item ) {
				$order_items_arr[] = $item->get_name() . ' x ' . $item->get_quantity();
				$item_names[]      = $item->get_name();
				$item_qtys[]       = (string) $item->get_quantity();
				$prod              = $item->get_product();
				if ( $prod && $prod->get_sku() ) {
					$item_skus[] = $prod->get_sku();
				}
			}

			$order_id   = $order->get_id();
			$order_num  = (string) ( $order->get_order_number() ?: $order_id );
			$date_cre   = $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i:s' ) : '';
			$date_mod   = $order->get_date_modified() ? $order->get_date_modified()->date( 'Y-m-d H:i:s' ) : '';

			$billing_first = $order->get_billing_first_name();
			$billing_last  = $order->get_billing_last_name();
			$cust_name     = trim( $billing_first . ' ' . $billing_last );
			if ( empty( $cust_name ) ) {
				$cust_name = trim( (string) $order->get_formatted_billing_full_name() );
			}

			// Discounts and Coupons (Native coupons + Flat discount fee items)
			$fee_discount = 0.0;
			$fee_coupons  = [];
			if ( method_exists( $order, 'get_fees' ) ) {
				foreach ( $order->get_fees() as $fee ) {
					$fee_amt = (float) $fee->get_total();
					if ( $fee_amt < 0 ) {
						$fee_discount += abs( $fee_amt );
						$fee_name = $fee->get_name();
						if ( stripos( $fee_name, 'coupon:' ) !== false ) {
							$fee_coupons[] = trim( str_ireplace( 'coupon:', '', $fee_name ) );
						}
					}
				}
			}
			$native_discount = method_exists( $order, 'get_discount_total' ) ? (float) $order->get_discount_total() : 0.0;
			$total_discount  = $native_discount + $fee_discount;
			$native_coupons  = method_exists( $order, 'get_coupon_codes' ) ? (array) $order->get_coupon_codes() : [];
			$all_coupons     = array_unique( array_filter( array_merge( $native_coupons, $fee_coupons ) ) );
			$coupons_str     = implode( ', ', $all_coupons );
			$wa_data         = self::generate_order_whatsapp_link( $order->get_billing_phone(), $order );

			return [
				'ID'                 => (string) $order_id,
				'id'                 => (string) $order_id,
				'order_id'           => $order_num,
				'order_number'       => $order_num,
				'status'             => (string) $order->get_status(),
				'order_status'       => (string) $order->get_status(),
				'date'               => $date_cre,
				'date_created'       => $date_cre,
				'date_modified'      => $date_mod,
				'order_items'        => implode( ', ', $order_items_arr ),
				'items'              => implode( ', ', $order_items_arr ),
				'items_count'        => (string) $order->get_item_count(),
				'item_names'         => implode( ', ', $item_names ),
				'product_names'      => implode( ', ', $item_names ),
				'item_skus'          => implode( ', ', $item_skus ),
				'item_quantities'    => implode( ', ', $item_qtys ),
				'quantities'         => implode( ', ', $item_qtys ),
				'customer_name'      => $cust_name,
				'billing_first_name' => (string) $billing_first,
				'billing_last_name'  => (string) $billing_last,
				'billing_email'      => (string) $order->get_billing_email(),
				'email'              => (string) $order->get_billing_email(),
				'billing_phone'      => (string) $order->get_billing_phone(),
				'phone'              => (string) $order->get_billing_phone(),
				'whatsapp_chat'      => $wa_data['formula'],
				'whatsapp_link'      => $wa_data['formula'],
				'whatsapp_button'    => $wa_data['formula'],
				'whatsapp_url'       => $wa_data['url'],
				'whatsapp'           => $wa_data['formula'],
				'order_total'        => (string) $order->get_total(),
				'total'              => (string) $order->get_total(),
				'order_total_$'      => (string) $order->get_total(),
				'currency'           => (string) $order->get_currency(),
				'payment_method'     => (string) ( $order->get_payment_method_title() ?: $order->get_payment_method() ),
				'shipping_method'    => (string) $order->get_shipping_method(),
				'shipping_address'   => trim( (string) $order->get_formatted_shipping_address() ),
				'customer_note'      => (string) $order->get_customer_note(),
				'discount'           => (string) $total_discount,
				'discount_total'     => (string) $total_discount,
				'discount_amount'    => (string) $total_discount,
				'coupon'             => $coupons_str,
				'coupon_code'        => $coupons_str,
				'coupons'            => $coupons_str,
			];
		}

		/**
		 * Extract a data row for a WooCommerce Order using WordPress/WooCommerce native functions.
		 * Supports core order properties, line items summary, and line item meta (itemmeta).
		 *
		 * @param \WC_Order $order
		 * @param array     $headers
		 * @return array
		 */
		public static function extract_order_row_data( $order, $headers = [] ) {
			if ( ! is_a( $order, 'WC_Order' ) ) {
				return [];
			}

			if ( empty( $headers ) ) {
				$headers = self::get_column_names( 'order' );
			}
			if ( function_exists( 'revsheet_dedupe_headers' ) ) {
				$headers = revsheet_dedupe_headers( $headers );
			}

			$order_data = self::get_order_field_map( $order );

			$row = [];
			foreach ( $headers as $h ) {
				$clean_h = trim( (string) $h );
				$norm    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], $clean_h ) ) );
				$norm    = trim( $norm, '_' );

				if ( isset( $order_data[ $clean_h ] ) ) {
					$row[] = $order_data[ $clean_h ];
				} elseif ( isset( $order_data[ $norm ] ) ) {
					$row[] = $order_data[ $norm ];
				} else {
					$extra_val = apply_filters( 'revsheet_extract_order_field_value', null, $order, $clean_h, $norm );
					if ( null !== $extra_val ) {
						$row[] = is_scalar( $extra_val ) ? (string) $extra_val : '';
					} else {
						$meta_val = apply_filters( 'revsheet_extract_custom_meta_value', '', $order, $clean_h, $norm, 'order' );
						$row[]    = is_scalar( $meta_val ) ? (string) $meta_val : '';
					}
				}
			}

			return $row;
		}

		/**
		 * Retrieve associative map of all post/page field keys and values.
		 * Used for dynamic column header alignment in Google Sheets.
		 *
		 * @param \WP_Post|int $post
		 * @return array
		 */
		public static function get_post_field_map( $post ) {
			if ( is_numeric( $post ) ) {
				$post = get_post( $post );
			}

			if ( ! is_a( $post, 'WP_Post' ) ) {
				return [];
			}

			$post_id     = $post->ID;
			$author_name = get_the_author_meta( 'display_name', $post->post_author );
			$thumb_id    = get_post_thumbnail_id( $post_id );
			$thumb_url   = $thumb_id ? wp_get_attachment_url( $thumb_id ) : '';
			$post_cats   = wp_strip_all_tags( get_the_category_list( ', ', '', $post_id ) );
			$post_tags   = wp_strip_all_tags( get_the_tag_list( '', ', ', '', $post_id ) );

			return [
				'ID'                 => (string) $post_id,
				'id'                 => (string) $post_id,
				'post_id'            => (string) $post_id,
				'title'              => (string) $post->post_title,
				'post_title'         => (string) $post->post_title,
				'status'             => (string) $post->post_status,
				'post_status'        => (string) $post->post_status,
				'author'             => (string) $author_name,
				'post_author'        => (string) $author_name,
				'post_type'          => (string) $post->post_type,
				'category'           => (string) $post_cats,
				'categories'         => (string) $post_cats,
				'tag'                => (string) $post_tags,
				'tags'               => (string) $post_tags,
				'date'               => (string) $post->post_date,
				'post_date'          => (string) $post->post_date,
				'date_published'     => (string) $post->post_date,
				'modified'           => (string) $post->post_modified,
				'post_modified'      => (string) $post->post_modified,
				'permalink'          => (string) get_permalink( $post_id ),
				'live_url'           => (string) get_permalink( $post_id ),
				'url'                => (string) get_permalink( $post_id ),
				'post_excerpt'       => (string) $post->post_excerpt,
				'excerpt'            => (string) $post->post_excerpt,
				'short_description'  => (string) $post->post_excerpt,
				'post_content'       => (string) $post->post_content,
				'content'            => (string) $post->post_content,
				'description'        => (string) $post->post_content,
				'body'               => (string) $post->post_content,
				'post_tags'          => (string) $post_tags,
				'_thumbnail_id'      => (string) $thumb_id,
				'featured_image_url' => (string) $thumb_url,
				'featured_image'     => (string) $thumb_url,
				'image_url'          => (string) $thumb_url,
				'image'              => (string) $thumb_url,
				'comment_count'      => (string) $post->comment_count,
				'comments'           => (string) $post->comment_count,
				'post_name'          => (string) $post->post_name,
				'slug'               => (string) $post->post_name,
			];
		}

		/**
		 * Extract a data row for a WordPress Post/Page using native WordPress functions.
		 * Supports core properties, taxonomies, and custom post meta keys directly as headers.
		 *
		 * @param \WP_Post|int $post
		 * @param array        $headers
		 * @return array
		 */
		public static function extract_post_row_data( $post, $headers = [] ) {
			if ( is_numeric( $post ) ) {
				$post = get_post( $post );
			}

			if ( ! is_a( $post, 'WP_Post' ) ) {
				return [];
			}

			if ( empty( $headers ) ) {
				$headers = self::get_column_names( 'post' );
			}
			if ( function_exists( 'revsheet_dedupe_headers' ) ) {
				$headers = revsheet_dedupe_headers( $headers );
			}

			$post_data = self::get_post_field_map( $post );

			$row = [];
			foreach ( $headers as $h ) {
				$clean_h = trim( (string) $h );
				$norm    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], $clean_h ) ) );
				$norm    = trim( $norm, '_' );

				if ( isset( $post_data[ $clean_h ] ) ) {
					$row[] = $post_data[ $clean_h ];
				} elseif ( isset( $post_data[ $norm ] ) ) {
					$row[] = $post_data[ $norm ];
				} else {
					$extra_val = apply_filters( 'revsheet_extract_custom_meta_value', '', $post, $clean_h, $norm, 'post' );
					$row[]     = is_scalar( $extra_val ) ? (string) $extra_val : '';
				}
			}

			return $row;
		}

		/**
		 * Retrieve associative map of all user field keys and values.
		 * Used for dynamic column header alignment in Google Sheets.
		 *
		 * @param \WP_User|int $user
		 * @return array
		 */
		public static function get_user_field_map( $user ) {
			if ( is_numeric( $user ) ) {
				$user = get_user_by( 'id', $user );
			}

			if ( ! is_a( $user, 'WP_User' ) ) {
				return [];
			}

			$user_id   = $user->ID;
			$role_name = ! empty( $user->roles ) ? reset( $user->roles ) : '';

			$orders_count = function_exists( 'wc_get_customer_order_count' ) ? (string) wc_get_customer_order_count( $user_id ) : '';
			$total_spent  = function_exists( 'wc_get_customer_total_spent' ) ? (string) wc_get_customer_total_spent( $user_id ) : '';
			$raw_phone    = (string) get_user_meta( $user_id, 'billing_phone', true );
			if ( '' === trim( $raw_phone ) ) {
				$raw_phone = (string) get_user_meta( $user_id, 'phone', true );
			}
			if ( '' === trim( $raw_phone ) && function_exists( 'wc_get_orders' ) ) {
				$recent_orders = wc_get_orders( [
					'customer_id' => $user_id,
					'limit'       => 1,
					'orderby'     => 'date',
					'order'       => 'DESC',
				] );
				if ( ! empty( $recent_orders ) && is_a( $recent_orders[0], 'WC_Order' ) ) {
					$raw_phone = (string) $recent_orders[0]->get_billing_phone();
				}
			}
			$wa_data = self::generate_user_whatsapp_link( $raw_phone, $user );

			return [
				'ID'                => (string) $user_id,
				'id'                => (string) $user_id,
				'user_id'           => (string) $user_id,
				'username'          => (string) $user->user_login,
				'user_login'        => (string) $user->user_login,
				'email'             => (string) $user->user_email,
				'user_email'        => (string) $user->user_email,
				'display_name'      => (string) $user->display_name,
				'full_name'         => (string) $user->display_name,
				'first_name'        => (string) get_user_meta( $user_id, 'first_name', true ),
				'last_name'         => (string) get_user_meta( $user_id, 'last_name', true ),
				'role'              => (string) $role_name,
				'user_role'         => (string) $role_name,
				'registered_date'   => (string) $user->user_registered,
				'user_registered'   => (string) $user->user_registered,
				'date'              => (string) $user->user_registered,
				'nickname'          => (string) get_user_meta( $user_id, 'nickname', true ),
				'description'       => (string) get_user_meta( $user_id, 'description', true ),
				'bio'               => (string) get_user_meta( $user_id, 'description', true ),
				'user_url'          => (string) $user->user_url,
				'website'           => (string) $user->user_url,
				'locale'            => (string) get_user_meta( $user_id, 'locale', true ),
				'orders_count'      => $orders_count,
				'total_orders'      => $orders_count,
				'total_spent'       => $total_spent,
				'total_spent_$'     => $total_spent,
				'billing_phone'     => $raw_phone,
				'phone'             => $raw_phone,
				'whatsapp_chat'     => $wa_data['formula'],
				'whatsapp_link'     => $wa_data['formula'],
				'whatsapp_button'   => $wa_data['formula'],
				'whatsapp_url'      => $wa_data['url'],
				'whatsapp'          => $wa_data['formula'],
				'billing_address_1' => (string) get_user_meta( $user_id, 'billing_address_1', true ),
				'address'           => (string) get_user_meta( $user_id, 'billing_address_1', true ),
				'billing_city'      => (string) get_user_meta( $user_id, 'billing_city', true ),
				'city'              => (string) get_user_meta( $user_id, 'billing_city', true ),
				'billing_state'     => (string) get_user_meta( $user_id, 'billing_state', true ),
				'state'             => (string) get_user_meta( $user_id, 'billing_state', true ),
				'billing_postcode'  => (string) get_user_meta( $user_id, 'billing_postcode', true ),
				'postcode'          => (string) get_user_meta( $user_id, 'billing_postcode', true ),
				'billing_country'   => (string) get_user_meta( $user_id, 'billing_country', true ),
				'country'           => (string) get_user_meta( $user_id, 'billing_country', true ),
			];
		}

		/**
		 * Generate a formatted, clickable WhatsApp chat link or formula for a WordPress user.
		 *
		 * @param string        $raw_phone Raw user phone number.
		 * @param \WP_User|null $user      WordPress user object.
		 * @return array{formula: string, url: string}
		 */
		public static function generate_user_whatsapp_link( $raw_phone, $user = null ) {
			if ( empty( $raw_phone ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			$clean = preg_replace( '/[^0-9]/', '', (string) $raw_phone );
			if ( empty( $clean ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			$country = ( $user && is_a( $user, 'WP_User' ) ) ? strtoupper( (string) get_user_meta( $user->ID, 'billing_country', true ) ) : '';
			if ( 0 === strpos( $clean, '0' ) ) {
				if ( 'BD' === $country || 11 === strlen( $clean ) ) {
					$clean = '880' . substr( $clean, 1 );
				} elseif ( 'GB' === $country || 'UK' === $country ) {
					$clean = '44' . substr( $clean, 1 );
				} elseif ( 'IN' === $country ) {
					$clean = '91' . substr( $clean, 1 );
				} elseif ( 'AU' === $country ) {
					$clean = '61' . substr( $clean, 1 );
				}
			} elseif ( ( 'US' === $country || 'CA' === $country ) && 10 === strlen( $clean ) ) {
				$clean = '1' . $clean;
			}

			$site_name  = get_bloginfo( 'name' );
			$first_name = ( $user && is_a( $user, 'WP_User' ) ) ? trim( (string) get_user_meta( $user->ID, 'first_name', true ) ) : '';
			if ( '' === $first_name && $user && is_a( $user, 'WP_User' ) ) {
				$first_name = $user->display_name ?: __( 'Customer', 'revboost-store-data-sync' );
			}

			$wa_msg = sprintf(
				/* translators: 1: User First Name, 2: Site Name */
				__( 'Hi %1$s, contacting you from %2$s! How can we assist you today?', 'revboost-store-data-sync' ),
				$first_name,
				$site_name
			);

			$wa_msg  = apply_filters( 'revsheet_user_whatsapp_message', $wa_msg, $user, $clean );
			$wa_url  = 'https://wa.me/' . $clean . ( ! empty( $wa_msg ) ? '?text=' . rawurlencode( $wa_msg ) : '' );
			$formula = '=HYPERLINK("' . $wa_url . '", "💬 Chat on WhatsApp")';

			return [
				'formula' => $formula,
				'url'     => $wa_url,
			];
		}

		/**
		 * Extract a data row for a WordPress User using native WordPress functions.
		 * Supports core properties, WooCommerce customer fields, and custom user meta keys directly as headers.
		 *
		 * @param \WP_User|int $user
		 * @param array        $headers
		 * @return array
		 */
		public static function extract_user_row_data( $user, $headers = [] ) {
			if ( is_numeric( $user ) ) {
				$user = get_user_by( 'id', $user );
			}

			if ( ! is_a( $user, 'WP_User' ) ) {
				return [];
			}

			if ( empty( $headers ) ) {
				$headers = self::get_column_names( 'user' );
			}
			if ( function_exists( 'revsheet_dedupe_headers' ) ) {
				$headers = revsheet_dedupe_headers( $headers );
			}

			$user_data = self::get_user_field_map( $user );

			$row = [];
			foreach ( $headers as $h ) {
				$clean_h = trim( (string) $h );
				$norm    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], $clean_h ) ) );
				$norm    = trim( $norm, '_' );

				if ( isset( $user_data[ $clean_h ] ) ) {
					$row[] = $user_data[ $clean_h ];
				} elseif ( isset( $user_data[ $norm ] ) ) {
					$row[] = $user_data[ $norm ];
				} else {
					$extra_val = apply_filters( 'revsheet_extract_custom_meta_value', '', $user, $clean_h, $norm, 'user' );
					$row[]     = is_scalar( $extra_val ) ? (string) $extra_val : '';
				}
			}

			return $row;
		}

		/**
		 * Extract a data row for a Website Visitor tracking event.
		 *
		 * @param array $visitor_data Raw visitor tracking data.
		 * @param array $headers      Selected sheet column headers.
		 * @return array
		 */
		public static function extract_visitor_row_data( $visitor_data, $headers = [] ) {
			if ( empty( $headers ) ) {
				$headers = self::get_column_names( 'visitor' );
			}

			$clean_map = [
				'ip_address'            => isset( $visitor_data['ip_address'] ) ? (string) $visitor_data['ip_address'] : '',
				'ip'                    => isset( $visitor_data['ip_address'] ) ? (string) $visitor_data['ip_address'] : '',
				'visitor_ip'            => isset( $visitor_data['ip_address'] ) ? (string) $visitor_data['ip_address'] : '',
				'device'                => isset( $visitor_data['device_type'] ) ? (string) $visitor_data['device_type'] : ( isset( $visitor_data['device'] ) ? (string) $visitor_data['device'] : 'Desktop' ),
				'device_type'           => isset( $visitor_data['device_type'] ) ? (string) $visitor_data['device_type'] : ( isset( $visitor_data['device'] ) ? (string) $visitor_data['device'] : 'Desktop' ),
				'browser'               => isset( $visitor_data['browser'] ) ? (string) $visitor_data['browser'] : '',
				'web_browser'           => isset( $visitor_data['browser'] ) ? (string) $visitor_data['browser'] : '',
				'visited_url'           => isset( $visitor_data['visited_url'] ) ? (string) $visitor_data['visited_url'] : '',
				'visited_page'          => isset( $visitor_data['visited_url'] ) ? (string) $visitor_data['visited_url'] : '',
				'page_url_visited'      => isset( $visitor_data['visited_url'] ) ? (string) $visitor_data['visited_url'] : '',
				'page_url'              => isset( $visitor_data['visited_url'] ) ? (string) $visitor_data['visited_url'] : '',
				'url'                   => isset( $visitor_data['visited_url'] ) ? (string) $visitor_data['visited_url'] : '',
				'page_title'            => isset( $visitor_data['page_title'] ) ? (string) $visitor_data['page_title'] : '',
				'title'                 => isset( $visitor_data['page_title'] ) ? (string) $visitor_data['page_title'] : '',
				'referrer'              => isset( $visitor_data['referrer'] ) ? (string) $visitor_data['referrer'] : 'Direct',
				'traffic_source'        => isset( $visitor_data['referrer'] ) ? (string) $visitor_data['referrer'] : 'Direct',
				'referral_source'       => isset( $visitor_data['referrer'] ) ? (string) $visitor_data['referrer'] : 'Direct',
				'source'                => isset( $visitor_data['referrer'] ) ? (string) $visitor_data['referrer'] : 'Direct',
				'timestamp'             => isset( $visitor_data['timestamp'] ) ? (string) $visitor_data['timestamp'] : current_time( 'mysql' ),
				'time_visited'          => isset( $visitor_data['timestamp'] ) ? (string) $visitor_data['timestamp'] : current_time( 'mysql' ),
				'visit_timestamp'       => isset( $visitor_data['timestamp'] ) ? (string) $visitor_data['timestamp'] : current_time( 'mysql' ),
				'date'                  => isset( $visitor_data['timestamp'] ) ? (string) $visitor_data['timestamp'] : current_time( 'mysql' ),
				'time'                  => isset( $visitor_data['timestamp'] ) ? (string) $visitor_data['timestamp'] : current_time( 'mysql' ),
				'page_views'            => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'page_visit_count'      => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'page_count'            => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'total_visits'          => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'unique_visits'         => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'total_page_views'      => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'page_views_count'      => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'views_count'           => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '=COUNTIF(B:B, INDIRECT("B" & ROW()))',
				'views'                 => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '1',
				'visit_count'           => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '1',
				'total_visitors'        => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '1',
				'visitors_count'        => isset( $visitor_data['page_views'] ) ? (string) $visitor_data['page_views'] : '1',
			];

			$row = [];
			foreach ( $headers as $h ) {
				$clean_h = trim( (string) $h );
				$norm    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], $clean_h ) ) );
				$norm    = trim( $norm, '_' );

				if ( isset( $clean_map[ $norm ] ) ) {
					$row[] = $clean_map[ $norm ];
				} elseif ( isset( $clean_map[ $clean_h ] ) ) {
					$row[] = $clean_map[ $clean_h ];
				} elseif ( isset( $visitor_data[ $norm ] ) ) {
					$row[] = (string) $visitor_data[ $norm ];
				} elseif ( isset( $visitor_data[ $clean_h ] ) ) {
					$row[] = (string) $visitor_data[ $clean_h ];
				} else {
					$row[] = '';
				}
			}

			return $row;
		}

		/**
		 * Generate a formatted, clickable WhatsApp chat link or formula for an abandoned checkout lead.
		 * Formatted as =HYPERLINK("https://wa.me/...", "💬 Chat on WhatsApp") so Google Sheets renders a live clickable button.
		 *
		 * @param string $raw_phone Raw customer billing phone number.
		 * @param array  $lead      Abandoned lead data.
		 * @return array {
		 *     @type string $formula Google Sheets =HYPERLINK() formula.
		 *     @type string $url     Direct https://wa.me/... link.
		 * }
		 */
		public static function generate_abandoned_cart_whatsapp_link( $raw_phone, $lead = [] ) {
			if ( empty( $raw_phone ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			// Strip non-numeric characters except leading +
			$clean = preg_replace( '/[^0-9]/', '', (string) $raw_phone );
			if ( empty( $clean ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			$country = '';
			if ( function_exists( 'wc_get_base_location' ) ) {
				$base_loc = wc_get_base_location();
				$country  = $base_loc['country'] ?? '';
			}

			// Fix local country code
			if ( strpos( $clean, '0' ) === 0 ) {
				if ( 'BD' === $country || ( strlen( $clean ) === 11 && strpos( $clean, '01' ) === 0 ) ) {
					$clean = '88' . $clean;
				} elseif ( 'GB' === $country || 'UK' === $country ) {
					$clean = '44' . substr( $clean, 1 );
				} elseif ( 'PK' === $country ) {
					$clean = '92' . substr( $clean, 1 );
				} elseif ( 'IN' === $country ) {
					$clean = '91' . substr( $clean, 1 );
				} elseif ( 'AU' === $country ) {
					$clean = '61' . substr( $clean, 1 );
				}
			} elseif ( ( 'US' === $country || 'CA' === $country ) && strlen( $clean ) === 10 ) {
				$clean = '1' . $clean;
			}

			$cust_name  = ! empty( $lead['customer_name'] ) ? trim( $lead['customer_name'] ) : __( 'Customer', 'revboost-store-data-sync' );
			$first_name = $cust_name ? explode( ' ', $cust_name )[0] : __( 'Customer', 'revboost-store-data-sync' );
			$site_name  = get_bloginfo( 'name' );
			$cart_total = ! empty( $lead['cart_total'] ) ? $lead['cart_total'] : '';
			$cart_items = ! empty( $lead['cart_items'] ) ? $lead['cart_items'] : '';

			$wa_msg = sprintf(
				/* translators: 1: Customer First Name, 2: Site Name, 3: Cart Total */
				__( 'Hi %1$s, we noticed you left some items in your cart on %2$s (Total: %3$s). Would you like any assistance completing your order?', 'revboost-store-data-sync' ),
				$first_name,
				$site_name,
				$cart_total
			);

			$wa_msg  = apply_filters( 'revsheet_abandoned_cart_whatsapp_message', $wa_msg, $lead, $clean );
			$wa_url  = 'https://wa.me/' . $clean . ( ! empty( $wa_msg ) ? '?text=' . rawurlencode( $wa_msg ) : '' );
			$formula = '=HYPERLINK("' . $wa_url . '", "💬 Chat on WhatsApp")';

			return [
				'formula' => $formula,
				'url'     => $wa_url,
			];
		}

		/**
		 * Retrieve associative map of all abandoned cart lead field keys and values.
		 *
		 * @param array|object $lead
		 * @return array
		 */
		public static function get_abandoned_cart_field_map( $lead ) {
			$lead_arr = is_object( $lead ) ? (array) $lead : (array) $lead;
			$lead_id  = $lead_arr['id'] ?? 0;
			$phone    = $lead_arr['phone'] ?? ( $lead_arr['billing_phone'] ?? '' );
			$email    = $lead_arr['email'] ?? ( $lead_arr['billing_email'] ?? '' );
			$wa_data  = self::generate_abandoned_cart_whatsapp_link( $phone, $lead_arr );

			$lead_code = ! empty( $lead_id ) ? '#DRAFT-' . $lead_id : ( ! empty( $lead_arr['session_id'] ) ? substr( $lead_arr['session_id'], 0, 10 ) : 'DRAFT' );
			$wp_uid    = ! empty( $lead_arr['user_id'] ) ? intval( $lead_arr['user_id'] ) : 0;
			if ( ! $wp_uid && ! empty( $email ) && function_exists( 'get_user_by' ) ) {
				$wp_user = get_user_by( 'email', $email );
				if ( $wp_user && ! empty( $wp_user->ID ) ) {
					$wp_uid = intval( $wp_user->ID );
				}
			}
			$user_id_str = $wp_uid > 0 ? (string) $wp_uid : 'Guest';

			return [
				'id'               => (string) $lead_id,
				'lead_id'          => (string) $lead_id,
				'draft_id'         => $lead_code,
				'user_id'          => $user_id_str,
				'wp_user_id'       => $user_id_str,
				'customer_name'    => (string) ( $lead_arr['customer_name'] ?? '' ),
				'billing_phone'    => (string) $phone,
				'phone'            => (string) $phone,
				'phone_number'     => (string) $phone,
				'whatsapp_chat'    => $wa_data['formula'],
				'whatsapp_link'    => $wa_data['formula'],
				'whatsapp_button'  => $wa_data['formula'],
				'whatsapp_url'     => $wa_data['url'],
				'whatsapp'         => $wa_data['formula'],
				'billing_email'    => (string) $email,
				'email'            => (string) $email,
				'email_address'    => (string) $email,
				'cart_items'       => (string) ( $lead_arr['cart_items'] ?? '' ),
				'items'            => (string) ( $lead_arr['cart_items'] ?? '' ),
				'cart_total'       => (string) ( $lead_arr['cart_total'] ?? '0.00' ),
				'total'            => (string) ( $lead_arr['cart_total'] ?? '0.00' ),
				'items_count'      => (string) ( $lead_arr['items_count'] ?? 1 ),
				'city'             => (string) ( $lead_arr['city'] ?? '' ),
				'address'          => (string) ( $lead_arr['address'] ?? '' ),
				'shipping_address' => (string) ( $lead_arr['address'] ?? '' ),
				'status'           => (string) ( $lead_arr['status'] ?? 'abandoned' ),
				'follow_up_status' => (string) ( $lead_arr['status'] ?? 'abandoned' ),
				'contact_status'   => (string) ( $lead_arr['status'] ?? 'abandoned' ),
				'date'             => (string) ( $lead_arr['created_at'] ?? current_time( 'mysql' ) ),
				'date_created'     => (string) ( $lead_arr['created_at'] ?? current_time( 'mysql' ) ),
				'date_time'        => (string) ( $lead_arr['created_at'] ?? current_time( 'mysql' ) ),
				'date_and_time'    => (string) ( $lead_arr['created_at'] ?? current_time( 'mysql' ) ),
				'date_&_time'      => (string) ( $lead_arr['created_at'] ?? current_time( 'mysql' ) ),
				'created_at'       => (string) ( $lead_arr['created_at'] ?? current_time( 'mysql' ) ),
				'updated_at'       => (string) ( $lead_arr['updated_at'] ?? current_time( 'mysql' ) ),
			];
		}

		/**
		 * Extract row data for Abandoned Cart Lead.
		 *
		 * @param array|object $lead
		 * @param array        $headers
		 * @return array
		 */
		public static function extract_abandoned_cart_row_data( $lead, $headers = [] ) {
			if ( empty( $headers ) ) {
				$headers = self::get_column_names( 'abandoned_cart' );
			}
			$field_map = self::get_abandoned_cart_field_map( $lead );
			$row       = [];

			foreach ( $headers as $h ) {
				$clean_h = trim( (string) $h );
				$norm    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], $clean_h ) ) );
				$norm    = trim( $norm, '_' );

				if ( isset( $field_map[ $clean_h ] ) ) {
					$row[] = $field_map[ $clean_h ];
				} elseif ( isset( $field_map[ $norm ] ) ) {
					$row[] = $field_map[ $norm ];
				} else {
					$row[] = '';
				}
			}

			return $row;
		}

		/**
		 * Generate a clickable Google Sheets HYPERLINK formula for Stock Request WhatsApp Restock Notification.
		 *
		 * @param string       $raw_phone Raw phone number string.
		 * @param array|object $req       Stock request details.
		 * @return array {
		 *     @type string $formula Excel/Sheets HYPERLINK formula.
		 *     @type string $url     Raw wa.me URL.
		 * }
		 */
		public static function generate_stock_request_whatsapp_link( $raw_phone, $req = [] ) {
			if ( empty( $raw_phone ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			$clean = preg_replace( '/[^0-9]/', '', (string) $raw_phone );
			if ( empty( $clean ) ) {
				return [
					'formula' => '',
					'url'     => '',
				];
			}

			// Format phone with international code (e.g. BD 01XXXXXXXXX -> 8801XXXXXXXXX)
			if ( 0 === strpos( $clean, '01' ) && 11 === strlen( $clean ) ) {
				$clean = '88' . $clean;
			}

			$req_arr    = is_object( $req ) ? (array) $req : (array) $req;
			$prod_title = ! empty( $req_arr['product_title'] ) ? $req_arr['product_title'] : 'Product';
			$prod_url   = ! empty( $req_arr['product_url'] ) ? $req_arr['product_url'] : '';

			$msg_text = sprintf(
				/* translators: 1: product name, 2: product url */
				__( 'Hello! Good news — the product "%1$s" you requested is now back in stock! Order yours here: %2$s', 'revboost-store-data-sync' ),
				$prod_title,
				$prod_url
			);

			$encoded_msg = rawurlencode( $msg_text );
			$wa_url      = "https://wa.me/{$clean}?text={$encoded_msg}";
			$btn_label   = '💬 Notify on WhatsApp';
			$formula     = '=HYPERLINK("' . $wa_url . '", "' . $btn_label . '")';

			return [
				'formula' => $formula,
				'url'     => $wa_url,
			];
		}

		/**
		 * Field mapping for Stock Request items.
		 *
		 * @param array|object $req
		 * @return array
		 */
		public static function get_stock_request_field_map( $req ) {
			$req_arr = is_object( $req ) ? (array) $req : (array) $req;
			$phone   = $req_arr['phone'] ?? '';
			$wa_data = self::generate_stock_request_whatsapp_link( $phone, $req_arr );

			return [
				'id'                         => (string) ( $req_arr['id'] ?? '' ),
				'request_id'                 => (string) ( $req_arr['id'] ?? '' ),
				'log_id'                     => (string) ( $req_arr['id'] ?? '' ),
				'product_id'      => (string) ( $req_arr['product_id'] ?? '' ),
				'product_title'   => (string) ( $req_arr['product_title'] ?? '' ),
				'title'           => (string) ( $req_arr['product_title'] ?? '' ),
				'product_name'    => (string) ( $req_arr['product_title'] ?? '' ),
				'sku'             => (string) ( $req_arr['product_sku'] ?? '' ),
				'product_sku'     => (string) ( $req_arr['product_sku'] ?? '' ),
				'product_url'                => (string) ( $req_arr['product_url'] ?? '' ),
				'product_link'               => (string) ( $req_arr['product_url'] ?? '' ),
				'url'                        => (string) ( $req_arr['product_url'] ?? '' ),
				'phone'                      => (string) $phone,
				'phone_number'               => (string) $phone,
				'whatsapp_link'              => $wa_data['formula'],
				'whatsapp_notify'            => $wa_data['formula'],
				'whatsapp_notification_link' => $wa_data['formula'],
				'whatsapp_chat'              => $wa_data['formula'],
				'whatsapp_button'            => $wa_data['formula'],
				'whatsapp_url'               => $wa_data['url'],
				'whatsapp'                   => $wa_data['formula'],
				'status'                     => (string) ( $req_arr['status'] ?? 'pending' ),
				'stock_status'               => (string) ( $req_arr['status'] ?? 'pending' ),
				'date'                       => (string) ( $req_arr['created_at'] ?? current_time( 'mysql' ) ),
				'date_created'               => (string) ( $req_arr['created_at'] ?? current_time( 'mysql' ) ),
				'request_date'               => (string) ( $req_arr['created_at'] ?? current_time( 'mysql' ) ),
				'created_at'                 => (string) ( $req_arr['created_at'] ?? current_time( 'mysql' ) ),
			];
		}

		/**
		 * Extract row data for Stock Request Item.
		 *
		 * @param array|object $req
		 * @param array        $headers
		 * @return array
		 */
		public static function extract_stock_request_row_data( $req, $headers = [] ) {
			if ( empty( $headers ) ) {
				$headers = self::get_column_names( 'stock_request' );
			}
			$field_map = self::get_stock_request_field_map( $req );
			$row       = [];

			foreach ( $headers as $h ) {
				$clean_h = trim( (string) $h );
				$norm    = strtolower( trim( str_replace( [ ' ', '-', '/', '(', ')', '$' ], [ '_', '_', '_', '', '', '' ], $clean_h ) ) );
				$norm    = trim( $norm, '_' );

				if ( isset( $field_map[ $clean_h ] ) ) {
					$row[] = $field_map[ $clean_h ];
				} elseif ( isset( $field_map[ $norm ] ) ) {
					$row[] = $field_map[ $norm ];
				} else {
					$row[] = '';
				}
			}

			return $row;
		}

		/**
		 * Get list of all supported data sources.
		 *
		 * @return array
		 */
		public static function get_available_sources() {
			return [
				'product'        => __( 'WooCommerce Products', 'revboost-store-data-sync' ),
				'order'          => __( 'WooCommerce Orders', 'revboost-store-data-sync' ),
				'user'           => __( 'WordPress Users', 'revboost-store-data-sync' ),
				'post'           => __( 'Posts & Pages', 'revboost-store-data-sync' ),
				'visitor'        => __( 'Live Visitor Tracking', 'revboost-store-data-sync' ),
				'abandoned_cart' => __( 'Abandoned Cart & Checkout Drafts', 'revboost-store-data-sync' ),
				'stock_request'  => __( 'Stock Requests (Back-in-Stock Alert)', 'revboost-store-data-sync' ),
			];
		}
	}

	class_alias( '\Revsheet\Column', '\Revsheet\SyncSchema' );
	class_alias( '\Revsheet\Column', '\RevBoostSheetSync\Column' );
	class_alias( '\Revsheet\Column', '\RevBoostSheetSync\SyncSchema' );
}
