<?php
/**
 * Plugin Name: KO – Clear Divi Cache (Admin Bar)
 * Description: Adds an admin-bar menu to clear Divi Static CSS generation and clear browser Local Storage. Visible to Administrators only.
 * Version: 1.1.3
 * Author: KO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KO_Clear_Divi_Cache_Admin_Bar {

	const AJAX_ACTION  = 'ko_misc_clear_static_css';
	const NONCE_ACTION = 'ko_misc_clear_static_css';

	public function __construct() {
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_items' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'handle_ajax' ) );
	}

	private function is_administrator() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$user = wp_get_current_user();
		return in_array( 'administrator', (array) $user->roles, true );
	}

	public function add_admin_bar_items( $admin_bar ) {

		if ( ! is_admin_bar_showing() || ! $this->is_administrator() ) {
			return;
		}

		$admin_bar->add_menu( array(
			'id'    => 'ko_misc_csc',
			'title' => '<span class="ab-icon"></span><span class="ab-label">Clear Divi Cache</span>',
			'href'  => '#',
		) );

		$admin_bar->add_menu( array(
			'id'     => 'ko_misc_clear_static_css',
			'parent' => 'ko_misc_csc',
			'title'  => 'Clear Static CSS File Generation',
			'href'   => '#',
		) );

		$admin_bar->add_menu( array(
			'id'     => 'ko_misc_csc_clear_local_storage',
			'parent' => 'ko_misc_csc',
			'title'  => 'Clear Local Storage',
			'href'   => '#',
		) );
	}

	public function enqueue_scripts() {

		if ( ! is_admin_bar_showing() || ! $this->is_administrator() ) {
			return;
		}

		wp_register_script( 'ko-clear-divi-cache-admin-bar', '', array( 'jquery' ), '1.1.3', true );
		wp_enqueue_script( 'ko-clear-divi-cache-admin-bar' );

		wp_localize_script( 'ko-clear-divi-cache-admin-bar', 'KO_CDCAB', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
			'isAdmin' => is_admin() ? 1 : 0,
			'action'  => self::AJAX_ACTION,
		) );

		$inline_js = <<<'JS'
jQuery(function($){
	'use strict';

	function showMessage(text){
		var toast = $('<div class="ko-cdcab-toast"><div class="ko-cdcab-toast-inner">' + text + '</div></div>');

		toast.css({
			position: 'fixed',
			top: '50%',
			left: '50%',
			transform: 'translate(-50%, -50%)',
			zIndex: 999999,
			padding: '20px 30px',
			background: '#46b450',
			color: '#ffffff',
			borderRadius: '8px',
			boxShadow: '0 10px 30px rgba(0,0,0,0.25)',
			fontFamily: 'Arial, sans-serif',
			fontSize: '16px',
			textAlign: 'center',
			minWidth: '280px'
		});

		$('body').append(toast);

		setTimeout(function () {
			toast.fadeOut(300, function(){ toast.remove(); });
		}, 3500);
	}

	$('#wp-admin-bar-ko_misc_clear_static_css > a').on('click', function(e){
		e.preventDefault();

		$.ajax({
			type: 'post',
			dataType: 'json',
			url: KO_CDCAB.ajaxUrl,
			data: {
				action: KO_CDCAB.action,
				_wpnonce: KO_CDCAB.nonce
			}
		}).done(function(response){
			if (response && response.success) {
				showMessage(response.data || 'Done.');
			} else if (response && response.data) {
				showMessage(response.data);
			}
		}).fail(function(){
			showMessage('Request failed.');
		});
	});

	$('#wp-admin-bar-ko_misc_csc_clear_local_storage > a').on('click', function(e){
		e.preventDefault();
		try {
			window.localStorage.clear();
		} catch (err) {}
		showMessage('The local storage has been cleared!');
	});
});
JS;

		wp_add_inline_script( 'ko-clear-divi-cache-admin-bar', $inline_js );
	}

	public function handle_ajax() {

		check_ajax_referer( self::NONCE_ACTION );

		if ( ! $this->is_administrator() ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		if ( class_exists( 'ET_Core_PageResource' ) && method_exists( 'ET_Core_PageResource', 'remove_static_resources' ) ) {
			ET_Core_PageResource::remove_static_resources( 'all', 'all' );
			wp_send_json_success( 'The static CSS file generation has been cleared!', 200 );
		}

		wp_send_json_error( 'Divi not detected.', 400 );
	}
}

new KO_Clear_Divi_Cache_Admin_Bar();
