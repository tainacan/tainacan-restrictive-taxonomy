<?php

namespace Tainacan_Restrictive_Taxonomy;

// Prevent direct access to the file
defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Handles settings page registration and configuration
 * 
 * @since 0.0.1
 */
class Restrictive_Taxonomy_Settings {

    use Singleton;

    private $restrictive_taxonomy_id_field = 'tainacan_restrictive_taxonomy_id';
    private $filter_admin_items_field = 'tainacan_restrictive_taxonomy_filter_admin_items';

    protected function init() {
        // Logic to add the restrictive taxonomy option in Tainacan settings
        add_action( 'admin_init', array( $this, 'settings_init' ) );
    }

    /**
     * Function that uses the 'admin_init' action to register a new Tainacan 'option',
     * which stores the restrictive taxonomy ID. The 'create_tainacan_settings' function used is 
     * responsible for building the selectbox and registering the option which is a wrapper in the
     * WordPress options API. The options become available in the menu "Tainacan" 
     * -> "Others" -> "Settings" -> "Tainacan Restrictive Taxonomy" -> "Restrictive Taxonomy"
     * 
     * @since 0.0.1
     */
    public function settings_init() {

        add_settings_section(
            'tainacan_settings_restrictive_taxonomy', // ID
            __( 'Tainacan Restrictive Taxonomy', 'tainacan-restrictive-taxonomy' ), // Title
            array( $this, 'restrictive_taxonomy_section_description' ), // Callback
            'tainacan_settings'               		    // Page
        );

        $taxonomies = \tainacan_taxonomies()->fetch(array(), 'OBJECT');
        $taxonomies_options = '';

        $taxonomies_options .= '<option value="">' . __( 'Selecione uma taxonomia...', 'tainacan-restrictive-taxonomy' ) . '</option>';

        foreach( $taxonomies as $taxonomy ) {
            $taxonomies_options .= '<option value="' . esc_attr( $taxonomy->get_id() ) . '">' . esc_html( $taxonomy->get_name() ) . '</option>';
        }

        \Tainacan\Settings::get_instance()->create_tainacan_setting( array(
            'id' => $this->restrictive_taxonomy_id_field,
            'title' => __( 'Restrictive Taxonomy', 'tainacan-restrictive-taxonomy' ),
            'section' => 'tainacan_settings_restrictive_taxonomy',
            'type' => 'string',
            'input_type' => 'select',
            'input_inner_html' => $taxonomies_options,
            'description' => __( 'Select the taxonomy that will be used to restrict users access to items. Users with restrictive roles will only be able to edit items that have terms of the taxonomy that are also configured in their profile.', 'tainacan-restrictive-taxonomy' ),
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '',
        ) );

        \Tainacan\Settings::get_instance()->create_tainacan_setting( array(
            'id' => $this->filter_admin_items_field,
            'title' => __( 'Filter items in admin', 'tainacan-restrictive-taxonomy' ),
            'section' => 'tainacan_settings_restrictive_taxonomy',
            'type' => 'boolean',
            'input_type' => 'checkbox',
            'label' => __( 'Only show items the user can edit in the admin', 'tainacan-restrictive-taxonomy' ),
            'description' => __( 'When enabled, users will only see items that they are allowed to edit in the Tainacan admin. When disabled, all items are listed but editing restrictions still apply.', 'tainacan-restrictive-taxonomy' ),
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default' => true,
        ) );
    }

    /**
     * Brief description about the options section registered by the restrictive taxonomy plugin.
     * This description will appear in the menu "Tainacan" -> "Others" -> "Settings" ->
     * "Tainacan Restrictive Taxonomy"
     * 
     * @since 0.0.1
     */
    public function restrictive_taxonomy_section_description() {
    ?>
        <p class="settings-section-description">
            <?php echo esc_html__( 'Options from the "Tainacan Restrictive Taxonomy" plugin', 'tainacan-restrictive-taxonomy' ); ?>
        </p>
    <?php
    }

    /**
     * Utility method to access the option that stores the restrictive taxonomy ID
     * 
     * @since 0.0.1
     * @return string|false Taxonomy ID or false if not set
     */
    public function get_restrictive_taxonomy_id() {
        return get_option('tainacan_option_' . $this->restrictive_taxonomy_id_field);
    }

    /**
     * Utility method to get the database identifier of the restrictive taxonomy
     * 
     * @since 0.0.1
     * @return string|false Taxonomy database identifier or false if not set
     */
    public function get_restrictive_taxonomy_db_identifier() {
        $taxonomy_id = $this->get_restrictive_taxonomy_id();
        
        if ( !$taxonomy_id )
            return false;

        return \tainacan_taxonomies()->get_db_identifier_by_id($taxonomy_id);
    }

    /**
     * Get the field name used for storing the restrictive taxonomy ID
     * 
     * @since 0.0.1
     * @return string Field name
     */
    public function get_field_name() {
        return $this->restrictive_taxonomy_id_field;
    }

    /**
     * Whether items in the admin should be filtered to only those the user can edit
     *
     * @since 0.0.3
     * @return bool
     */
    public function should_filter_admin_items() {
        return (bool) get_option( 'tainacan_option_' . $this->filter_admin_items_field, true );
    }
}
