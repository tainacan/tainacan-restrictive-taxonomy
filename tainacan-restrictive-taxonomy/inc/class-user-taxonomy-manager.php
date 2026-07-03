<?php

namespace Tainacan_Restrictive_Taxonomy;

// Prevent direct access to the file
defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Manages user taxonomy terms in user profiles
 * 
 * @since 0.0.1
 */
class User_Taxonomy_Manager {

    use Singleton;

    private $user_taxonomy_terms_meta_key = 'tainacan_restrictive_taxonomy_terms';

    protected function init() {
        // Logic to add taxonomy fields in the user profile
        add_action( 'show_user_profile', array($this, 'user_profile_taxonomy_fields') );
        add_action( 'edit_user_profile', array($this, 'user_profile_taxonomy_fields') );
        
        // Logic to save the taxonomy fields of the user profile
        add_action( 'personal_options_update', array($this, 'save_user_profile_taxonomy_fields') );
        add_action( 'edit_user_profile_update', array($this, 'save_user_profile_taxonomy_fields') );
    }

    /**
     * Displays taxonomy terms fields in the WordPress user profile
     * 
     * @since 0.0.1
     * @param \WP_User $user User object
     * @return void
     */
    public function user_profile_taxonomy_fields($user) {
        if ( ! $this->current_user_can_manage_user_taxonomy_terms( $user->ID ) ) {
            return;
        }

        $restrictive_taxonomy = Restrictive_Taxonomy::get_instance();
        $taxonomy_id = $restrictive_taxonomy->get_restrictive_taxonomy_id();
        
        if ( !$taxonomy_id )
            return;

        $taxonomy = \tainacan_taxonomies()->fetch($taxonomy_id);
        
        if ( !$taxonomy )
            return;

        $taxonomy_db_identifier = $taxonomy->get_db_identifier();
        $user_selected_terms = $this->get_user_taxonomy_terms($user->ID);

        ?>
        <h3><?php echo esc_html__( 'Restrict access by taxonomy', 'tainacan-restrictive-taxonomy' ); ?></h3>
        <table class="form-table">
            <tr>
                <th><label><?php echo esc_html($taxonomy->get_name()); ?></label></th>
                <td>
                    <?php 
                    // Use the pagination class to render the terms field
                    $pagination = Taxonomy_Terms_Pagination::get_instance();
                    $pagination->render_terms_field(
                        $taxonomy_db_identifier, 
                        $user_selected_terms, 
                        $this->user_taxonomy_terms_meta_key, 
                        $taxonomy_id
                    ); 
                    ?>
                    
                    <p class="description">
                        <?php echo esc_html__( 'Select the terms of the restrictive taxonomy to which this user will have access. If defined, the user will only be able to edit items that have these terms. If none is selected, the user will have access to all items.', 'tainacan-restrictive-taxonomy' ); ?>
                    </p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Saves the taxonomy terms fields of the user profile
     * 
     * @since 0.0.1
     * @param int $user_id User ID
     * @return bool|void
     */
    public function save_user_profile_taxonomy_fields( $user_id ) {
        if ( ! $this->current_user_can_manage_user_taxonomy_terms( $user_id ) ) {
            return false;
        }

        check_admin_referer( 'update-user_' . $user_id );

        $restrictive_taxonomy = Restrictive_Taxonomy::get_instance();
        $taxonomy_id          = $restrictive_taxonomy->get_restrictive_taxonomy_id();

        if ( ! $taxonomy_id ) {
            return;
        }

        $meta_key       = $this->user_taxonomy_terms_meta_key;
        $selected_terms = filter_input(
            INPUT_POST,
            $meta_key,
            FILTER_DEFAULT,
            FILTER_REQUIRE_ARRAY
        );

        if ( ! is_array( $selected_terms ) ) {
            update_user_meta( $user_id, $meta_key, array() );
            return;
        }

        $selected_terms = array_values( array_filter( array_map( 'absint', $selected_terms ) ) );

        update_user_meta( $user_id, $meta_key, $selected_terms );
    }

    /**
     * Whether the current user can manage restrictive taxonomy terms for a user.
     *
     * @since 0.0.4
     * @param int $user_id User ID
     * @return bool
     */
    private function current_user_can_manage_user_taxonomy_terms( $user_id ) {
        return current_user_can( 'manage_options' ) && current_user_can( 'edit_user', $user_id );
    }

    /**
     * Utility method to get the taxonomy terms assigned to a user
     * 
     * @since 0.0.1
     * @param int $user_id User ID
     * @return array Array of term IDs
     */
    public function get_user_taxonomy_terms($user_id) {
        $terms = get_user_meta($user_id, $this->user_taxonomy_terms_meta_key, true);
        return is_array($terms) ? $terms : array();
    }

    /**
     * Get the meta key used for storing user taxonomy terms
     * 
     * @since 0.0.1
     * @return string Meta key
     */
    public function get_meta_key() {
        return $this->user_taxonomy_terms_meta_key;
    }
}
