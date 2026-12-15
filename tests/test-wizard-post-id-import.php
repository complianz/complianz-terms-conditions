<?php
/**
 * Regression test: rendering the wizard with a GET post_id must not import post meta into the settings.
 *
 * @package Complianz_Terms_Conditions
 */

/**
 * @group wizard-post-id-import
 */
class Test_Wizard_Post_Id_Import extends WP_UnitTestCase {

	/**
	 * The T&C wizard options key.
	 *
	 * @var string
	 */
	private $options_key = 'complianz_tc_options_terms-conditions';

	/**
	 * Component slots as the bootstrap left them, restored after each test.
	 *
	 * @var array
	 */
	private $saved_components = array();

	public function set_up() {
		parent::set_up();
		$this->saved_components = array( COMPLIANZ_TC::$field, COMPLIANZ_TC::$wizard );
	}

	/**
	 * Admin components are not loaded in tests (is_admin() is false); load and wire them.
	 *
	 * @return cmplz_tc_wizard
	 */
	private function wizard() {
		if ( ! class_exists( 'cmplz_tc_field' ) ) {
			require_once dirname( __DIR__ ) . '/class-field.php';
		}
		if ( ! class_exists( 'cmplz_tc_wizard' ) ) {
			require_once dirname( __DIR__ ) . '/class-wizard.php';
		}
		COMPLIANZ_TC::$field  = cmplz_tc_field::this() ? cmplz_tc_field::this() : new cmplz_tc_field();
		COMPLIANZ_TC::$wizard = cmplz_tc_wizard::this() ? cmplz_tc_wizard::this() : new cmplz_tc_wizard();
		return COMPLIANZ_TC::$wizard;
	}

	public function tear_down() {
		unset( $_GET['post_id'] );
		list( COMPLIANZ_TC::$field, COMPLIANZ_TC::$wizard ) = $this->saved_components;
		parent::tear_down();
	}

	public function test_initialize_with_post_id_does_not_change_options() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );

		$draft = self::factory()->post->create( array( 'post_status' => 'draft' ) );
		update_post_meta( $draft, 'organisation_name', 'Attacker Ltd' );
		update_post_meta( $draft, 'withdrawal_notification_email', 'attacker@example.com' );

		update_option( $this->options_key, array( 'organisation_name' => 'Original Ltd' ) );
		$before = get_option( $this->options_key );

		$_GET['post_id'] = (string) $draft;
		$this->wizard()->initialize( 'terms-conditions' );

		$this->assertSame( $before, get_option( $this->options_key ) );
	}
}
