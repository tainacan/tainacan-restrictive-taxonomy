<?php

namespace Tainacan_Restrictive_Taxonomy;

// Prevent direct access to the file
defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Main class for Tainacan Restrictive Taxonomy functionality
 * 
 * This class orchestrates the different components using composition pattern.
 * 
 * @since 0.0.1
 */
class Restrictive_Taxonomy {

    use Singleton;

    private $settings;
    private $user_manager;

    protected function init() {
        // Initialize components
        $this->settings = Restrictive_Taxonomy_Settings::get_instance();
        $this->user_manager = User_Taxonomy_Manager::get_instance();
        Taxonomy_Terms_Pagination::get_instance();

        // Logic to restrict editing permissions for users depending on the item
        add_filter( 'user_has_cap', array($this, 'user_has_cap_filter'), 20, 4 );

        // Logic for presetting the taxonomy term based on user's meta
        add_action( 'tainacan-insert', array($this, 'insert_taxonomy_term_on_item'), 10, 1);

        // Logic to filter restricted items in the admin when the option is enabled
        if ( $this->settings->should_filter_admin_items() ) {
            add_filter( 'tainacan-fetch-args', array( $this, 'fetch_args' ), 10, 2 );
        }
    }

    /**
     * Utility method to access the option that stores the restrictive taxonomy ID
     * 
     * @since 0.0.1
     * @return string|false Taxonomy ID or false if not set
     */
    public function get_restrictive_taxonomy_id() {
        return $this->settings->get_restrictive_taxonomy_id();
    }

    /**
     * Utility method to get the database identifier of the restrictive taxonomy
     * 
     * @since 0.0.1
     * @return string|false Taxonomy database identifier or false if not set
     */
    public function get_restrictive_taxonomy_db_identifier() {
        return $this->settings->get_restrictive_taxonomy_db_identifier();
    }

    /**
     * Whether items in the admin should be filtered to only those the user can edit
     *
     * @since 0.0.3
     * @return bool
     */
    public function should_filter_admin_items() {
        return $this->settings->should_filter_admin_items();
    }

    /**
     * Utility method to get the taxonomy terms assigned to a user
     * 
     * @since 0.0.1
     * @param int $user_id User ID
     * @return array Array of term IDs
     */
    public function get_user_taxonomy_terms($user_id) {
        return $this->user_manager->get_user_taxonomy_terms($user_id);
    }

    /**
     * Uses the 'user_has_cap' filter to filter the permissions that a certain user will have,
     * based on what is being accessed ($entity_id) and the taxonomy terms
     * 
     * @since 0.0.1
     * @param array $allcaps All capabilities
     * @param array $caps Required capabilities
     * @param array $args Arguments passed to current_user_can()
     * @param \WP_User $user User object
     * @return array Modified capabilities
     */
    public function user_has_cap_filter( $allcaps, $caps, $args, $user ) {
        
        if ( is_array($args) && count($args) >= 3 ) {
            $entity_id = $args[2];
            $capability = $args[0]; // The capability being checked

            if ( is_numeric( $entity_id ) ) {
                
                   // Check if it's a Tainacan item capability
                   if ( strpos($capability, 'tnc_col_') === 0 ) {

                    // Get the restrictive taxonomy database identifier
                    $restrictive_taxonomy_db_identifier = $this->get_restrictive_taxonomy_db_identifier();
                    if ( !$restrictive_taxonomy_db_identifier )
                        return $allcaps;

                    // Gets the user's taxonomy terms
                    $user_taxonomy_terms = $this->get_user_taxonomy_terms($user->ID);
                    if ( empty($user_taxonomy_terms) )
                        return $allcaps;
                    
                    // Check if the post has any of the user's taxonomy terms using WordPress API
                    $has_matching_term = has_term($user_taxonomy_terms, $restrictive_taxonomy_db_identifier, $entity_id);
                    
                    if ( !$has_matching_term ) {

                        // Extract collection ID from capability (e.g., 'tnc_col_123_edit_items' -> '123')
                        $collection_id = preg_replace('/^tnc_col_(\d+)_.*$/', '$1', $capability);

                        //$allcaps['read'] = false; 
                        //$allcaps["tnc_col_{$collection_id}_edit_items"] = false; // This is causing the item to be not editable at all
                        $allcaps["tnc_col_{$collection_id}_edit_others_items"] = false;
                        $allcaps["tnc_col_{$collection_id}_edit_published_items"] = false;
                        $allcaps["tnc_col_{$collection_id}_read_private_items"] = false;
                        $allcaps["tnc_col_{$collection_id}_publish_items"] = false;
                        $allcaps["tnc_col_{$collection_id}_delete_items"] = false;
                        $allcaps["tnc_col_{$collection_id}_delete_others_items"] = false;
                        $allcaps["tnc_col_{$collection_id}_delete_published_items"] = false;
                    }
                }
            }
        }
        
        return $allcaps;
    }

    /**
     * Uses the 'tainacan-fetch-args' filter to filter the search arguments of the Tainacan REST API.
     * 
     * @since 0.0.1
     * @param array $args Query arguments
     * @param string $type Entity type being fetched
     * @return array Modified arguments
     */
    public function fetch_args($args, $type) {
        $user = \wp_get_current_user();

        if ( $type == 'items' )
            return $this->fetch_items_args($args, $user);
       // else if ( $type == 'metadata' )
            //return args = $this->fetch_metadata_args($args, $user);

        return $args;
    }

    /**
     * Uses the 'tainacan-fetch-args' filter (indirectly, called by 'fetch_args') to filter the arguments
     * for searching items in the Tainacan REST API based on user roles and restrictive taxonomy terms.
     * 
     * @since 0.0.1
     * @param array $args Query arguments
     * @param \WP_User $user Current user
     * @return array Modified arguments
     */
    public function fetch_items_args($args, $user) {
     
        $post_type = $args['post_type'];
        
        // If the user has a restrictive role and the post type is a collection item...
        if (
            isset($post_type) &&
            count($post_type) == 1 && 
            \strpos($post_type[0], 'tnc_col_' ) === 0
        ) {
            $current_collection_id = preg_replace('/[a-z_]+(\d+)[a-z_]+?$/', '$1', $post_type[0] );
            
            if ( !is_numeric($current_collection_id) )
                return $args;
            
            $restrictive_taxonomy_db_identifier = $this->get_restrictive_taxonomy_db_identifier();
            
            if ( !$restrictive_taxonomy_db_identifier )
                return $args;
            
            // Gets the user's taxonomy terms
            $user_taxonomy_terms = $this->get_user_taxonomy_terms($user->ID);
            
            // If the user has no terms configured, no restriction is applied
            if ( empty($user_taxonomy_terms) )
                return $args;
            
            // Adds tax_query to filter only items with the user's terms
            if ( !isset($args['tax_query']) )
                $args['tax_query'] = array();
            
            $args['tax_query'][] = [
                'taxonomy' => $restrictive_taxonomy_db_identifier,
                'terms' => $user_taxonomy_terms,
                'operator' => 'IN'
            ];
        }
        
        return $args;
    }

    /**
     * Uses the 'tainacan-fetch-args' filter to filter the search arguments of the Tainacan REST API.
     * 
     * @since 0.0.1
     * @param array $args Query arguments
     * @param \WP_User $user Current user
     * @return array Modified arguments
     */
    public function fetch_metadata_args($args, $user) {

        // Gets the user's taxonomy terms
        $user = \wp_get_current_user();
        $user_taxonomy_terms = $this->get_user_taxonomy_terms($user->ID);
        
        // If the user has no terms configured, no term is preset
        if ( empty($user_taxonomy_terms) )
            return $args;

        // Get the restrictive taxonomy ID and database identifier
        $restrictive_taxonomy_id = $this->get_restrictive_taxonomy_id();
        $restrictive_taxonomy_db_identifier = $this->get_restrictive_taxonomy_db_identifier();
        
        if ( !$restrictive_taxonomy_id || !$restrictive_taxonomy_db_identifier )
            return $args;

        // Search for metadata in the collection that uses the restrictive taxonomy
        $meta_query = $args['meta_query'] ?? [];
        $meta_query[] = [
            [
                'key' => '_option_taxonomy_id',
                'compare' => 'NOT EXISTS'
            ],
            [
                'key' => '_option_taxonomy_id',
                'value' => $restrictive_taxonomy_id,
                'compare' => '!='
            ],
            'relation' => 'OR'
        ];
        
        return array_merge($args, ['meta_query' => $meta_query]);
    }

    /**
     * Uses the 'tainacan-insert' action to preset the taxonomy term on the item
     *
     * @since 0.0.1
     * @param \Tainacan\Entities\Item $entity Item entity
     * @return void
     */
    public function insert_taxonomy_term_on_item($entity) {

        // If we're editing the item, we need to preset the taxonomy term
        if ( $entity instanceof \Tainacan\Entities\Item ) {
            $item = $entity;
            $collection_id = $item->get_collection_id();

            // Gets the user's taxonomy terms
            $user = \wp_get_current_user();
            $user_taxonomy_terms = $this->get_user_taxonomy_terms($user->ID);
            
            // If the user has no terms configured, no term is preset
            if ( empty($user_taxonomy_terms) )
                return;

            // Get the restrictive taxonomy ID and database identifier
            $restrictive_taxonomy_id = $this->get_restrictive_taxonomy_id();
            $restrictive_taxonomy_db_identifier = $this->get_restrictive_taxonomy_db_identifier();
            
            if ( !$restrictive_taxonomy_id || !$restrictive_taxonomy_db_identifier )
                return;

            // Check if the item already has terms from the restrictive taxonomy
            $existing_terms = wp_get_post_terms($item->get_id(), $restrictive_taxonomy_db_identifier, array('fields' => 'ids'));
            
            // If the item already has terms, don't override them
            if ( !empty($existing_terms) )
                return;

            // Use WordPress native function to set the terms
            $result = wp_set_post_terms($item->get_id(), $user_taxonomy_terms, $restrictive_taxonomy_db_identifier);
            
            if ( is_wp_error($result) ) 
                error_log('Failed to set restrictive taxonomy terms: ' . $result->get_error_message());
        }
    }
}
