<?php

namespace Tainacan_Restrictive_Taxonomy;

// Prevent direct access to the file
defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Handles taxonomy terms pagination with AJAX support
 * 
 * @since 0.0.1
 */
class Taxonomy_Terms_Pagination {

    use Singleton;

    private $terms_per_page = 20;
    private $pagination_threshold = 50;

    protected function init() {
        // AJAX endpoint for paginated terms
        add_action( 'wp_ajax_tainacan_restrictive_taxonomy_get_terms', array($this, 'ajax_get_terms') );
    }

    /**
     * Renders taxonomy terms with pagination support
     * 
     * @since 0.0.1
     * @param string $taxonomy_db_identifier Taxonomy database identifier
     * @param array $user_selected_terms Array of selected term IDs
     * @param string $meta_key Meta key for form inputs
     * @param int $taxonomy_id Taxonomy ID for AJAX calls
     * @return void
     */
    public function render_terms_field($taxonomy_db_identifier, $user_selected_terms, $meta_key, $taxonomy_id) {
        // Get total term count for pagination decision
        $total_terms = wp_count_terms(array(
            'taxonomy' => $taxonomy_db_identifier,
            'hide_empty' => false,
        ));
        
        // Use AJAX pagination if more than threshold
        $use_pagination = $total_terms > $this->pagination_threshold;
        
        // Load only first page of terms initially
        if ($use_pagination) {
            $terms = $this->fetch_terms( $taxonomy_db_identifier, 1, '' );
        } else {
            $terms = get_terms(array(
                'taxonomy' => $taxonomy_db_identifier,
                'hide_empty' => false,
                'orderby' => 'name',
                'order' => 'ASC'
            ));
        }

        if ( is_wp_error($terms) || empty($terms) )
            return;

        $this->render_html($terms, $user_selected_terms, $meta_key, $taxonomy_id, $total_terms, $use_pagination);
    }

    /**
     * Renders the HTML for taxonomy terms field
     * 
     * @since 0.0.1
     * @param array $terms Array of term objects
     * @param array $user_selected_terms Array of selected term IDs
     * @param string $meta_key Meta key for form inputs
     * @param int $taxonomy_id Taxonomy ID for AJAX calls
     * @param int $total_terms Total number of terms
     * @param bool $use_pagination Whether to use pagination
     * @return void
     */
    private function render_html($terms, $user_selected_terms, $meta_key, $taxonomy_id, $total_terms, $use_pagination) {
        ?>
        <?php if ($use_pagination): ?>
            <div class="taxonomy-terms-search">
                <input type="search" id="taxonomy-terms-search" class="taxonomy-terms-search-input" placeholder="<?php esc_attr_e('Search terms...', 'tainacan-restrictive-taxonomy'); ?>" autocomplete="off" />
                <button type="button" id="clear-search" class="button"><?php echo esc_html__( 'Clear', 'tainacan-restrictive-taxonomy' ); ?></button>
            </div>
        <?php endif; ?>
        
        <div class="taxonomy-terms-container" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; margin: 10px 0;">
            <fieldset>
                <legend class="screen-reader-text"><span><?php echo esc_html__( 'Taxonomy Terms', 'tainacan-restrictive-taxonomy' ); ?></span></legend>
                
                <div id="taxonomy-terms-list">
                    <?php foreach ($terms as $term): ?>
                        <div class="taxonomy-term-item" data-term-id="<?php echo esc_attr($term->term_id); ?>">
                            <label>
                                <input 
                                    type="checkbox" 
                                    class="taxonomy-term-checkbox"
                                    value="<?php echo esc_attr($term->term_id); ?>"
                                    <?php checked(in_array($term->term_id, $user_selected_terms)); ?>
                                />
                                <?php echo esc_html($term->name); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Hidden fields to store all selected terms -->
                <div id="hidden-selected-terms">
                    <?php foreach ($user_selected_terms as $term_id): ?>
                        <input type="hidden" 
                               name="<?php echo esc_attr($meta_key); ?>[]" 
                               value="<?php echo esc_attr($term_id); ?>" 
                               class="hidden-term-input" />
                    <?php endforeach; ?>
                </div>
                
            </fieldset>
        </div>
        
        <?php if ($use_pagination): ?>
            <div id="taxonomy-pagination" class="taxonomy-pagination" style="margin: 1rem 0 2rem; display: flex; align-items: center; gap: 1rem;">
                <span class="pagination-info"></span>
                <div class="pagination-links"></div>
            </div>
        <?php endif; ?>
        
        <?php if ($use_pagination): ?>
            <?php $this->render_javascript($meta_key, $taxonomy_id, $total_terms); ?>
        <?php else: ?>
            <?php $this->render_checkbox_sync_javascript($meta_key); ?>
        <?php endif; ?>
        <?php
    }

    /**
     * Renders minimal JavaScript to sync checkbox state to hidden inputs (non-paginated view).
     * When pagination is off, the full script is not loaded, so we must still update
     * hidden inputs when the user checks/unchecks terms so the selection is saved to user meta.
     *
     * @since 0.0.2
     * @param string $meta_key Meta key for form inputs
     * @return void
     */
    private function render_checkbox_sync_javascript($meta_key) {
        ?>
        <script>
        jQuery(document).ready(function($) {
            var metaKey = '<?php echo esc_js($meta_key); ?>';
            var selectedTerms = new Set();

            // Initialize selected terms from hidden inputs
            $('.hidden-term-input').each(function() {
                selectedTerms.add($(this).val());
            });

            function updateHiddenInputs() {
                $('#hidden-selected-terms').empty();
                selectedTerms.forEach(function(termId) {
                    $('#hidden-selected-terms').append(
                        '<input type="hidden" name="' + metaKey + '[]" value="' + termId + '" class="hidden-term-input" />'
                    );
                });
            }

            $(document).on('change', '.taxonomy-term-checkbox', function() {
                var termId = $(this).val();
                if ($(this).is(':checked')) {
                    selectedTerms.add(termId);
                } else {
                    selectedTerms.delete(termId);
                }
                updateHiddenInputs();
            });
        });
        </script>
        <?php
    }

    /**
     * Renders the JavaScript for AJAX pagination
     * 
     * @since 0.0.1
     * @param string $meta_key Meta key for form inputs
     * @param int $taxonomy_id Taxonomy ID for AJAX calls
     * @param int $total_terms Total number of terms
     * @return void
     */
    private function render_javascript($meta_key, $taxonomy_id, $total_terms) {
        ?>
        <script>
        jQuery(document).ready(function($) {
            var termsPerPage = <?php echo esc_js($this->terms_per_page); ?>;
            var totalTerms = <?php echo esc_js($total_terms); ?>;
            var currentPage = 1;
            var totalPages = Math.ceil(totalTerms / termsPerPage);
            var taxonomyId = <?php echo esc_js($taxonomy_id); ?>;
            var selectedTerms = new Set();
            var searchTerm = '';
            var metaKey = '<?php echo esc_js($meta_key); ?>';
            
            // Initialize selected terms from hidden inputs
            $('.hidden-term-input').each(function() {
                selectedTerms.add($(this).val());
            });
            
            // Initialize pagination
            function initPagination() {
                updatePaginationInfo();
                updatePaginationLinks();
            }
            
            // Load terms for specific page via AJAX
            function loadPage(page, search) {
                currentPage = page;
                searchTerm = search || '';
                
                // Show loading
                $('#taxonomy-terms-list').html('<div class="loading"><?php echo esc_html__( "Loading terms...", "tainacan-restrictive-taxonomy" ); ?></div>');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tainacan_restrictive_taxonomy_get_terms',
                        nonce: '<?php echo esc_js(wp_create_nonce("tainacan_restrictive_taxonomy_nonce")); ?>',
                        taxonomy_id: taxonomyId,
                        page: page,
                        terms_per_page: termsPerPage,
                        search: searchTerm
                    },
                    success: function(response) {
                        if (response.success) {
                            renderTerms(response.data.terms);
                            totalTerms = response.data.total;
                            totalPages = Math.ceil(totalTerms / termsPerPage);
                            updatePaginationInfo();
                            updatePaginationLinks();
                        } else {
                            $('#taxonomy-terms-list').html('<div class="error"><?php echo esc_html__( "Error loading terms", "tainacan-restrictive-taxonomy" ); ?></div>');
                        }
                    },
                    error: function() {
                        $('#taxonomy-terms-list').html('<div class="error"><?php echo esc_html__( "Error loading terms", "tainacan-restrictive-taxonomy" ); ?></div>');
                    }
                });
            }
            
            // Render terms in the list
            function renderTerms(terms) {
                var html = '';
                terms.forEach(function(term) {
                    var isSelected = selectedTerms.has(term.id.toString());
                    html += '<div class="taxonomy-term-item" data-term-id="' + term.id + '">';
                    html += '<label>';
                    html += '<input type="checkbox" class="taxonomy-term-checkbox" value="' + term.id + '"' + (isSelected ? ' checked' : '') + ' />';
                    html += term.name;
                    html += '</label>';
                    html += '</div>';
                });
                $('#taxonomy-terms-list').html(html);
            }
            
            // Update pagination info
            function updatePaginationInfo() {
                var startTerm = (currentPage - 1) * termsPerPage + 1;
                var endTerm = Math.min(currentPage * termsPerPage, totalTerms);
                
                $('.pagination-info').text('<?php echo esc_html__( "Page", "tainacan-restrictive-taxonomy" ); ?> ' + currentPage + ' <?php echo esc_html__( "of", "tainacan-restrictive-taxonomy" ); ?> ' + totalPages + ' (' + totalTerms + ' <?php echo esc_html__( "terms total", "tainacan-restrictive-taxonomy" ); ?>)');
            }
            
            // Update pagination links
            function updatePaginationLinks() {
                var linksHtml = '';
                
                // Previous button
                if (currentPage > 1) {
                    linksHtml += '<button type="button" class="button pagination-btn" data-page="' + (currentPage - 1) + '">&laquo; <?php echo esc_html__( "Previous", "tainacan-restrictive-taxonomy" ); ?></button> ';
                }
                
                // Page numbers
                var startPage = Math.max(1, currentPage - 2);
                var endPage = Math.min(totalPages, currentPage + 2);
                
                if (startPage > 1) {
                    linksHtml += '<button type="button" class="button pagination-btn" data-page="1">1</button> ';
                    if (startPage > 2) {
                        linksHtml += '<span class="pagination-dots">...</span> ';
                    }
                }
                
                for (var i = startPage; i <= endPage; i++) {
                    if (i == currentPage) {
                        linksHtml += '<span class="button button-primary">' + i + '</span> ';
                    } else {
                        linksHtml += '<button type="button" class="button pagination-btn" data-page="' + i + '">' + i + '</button> ';
                    }
                }
                
                if (endPage < totalPages) {
                    if (endPage < totalPages - 1) {
                        linksHtml += '<span class="pagination-dots">...</span> ';
                    }
                    linksHtml += '<button type="button" class="button pagination-btn" data-page="' + totalPages + '">' + totalPages + '</button> ';
                }
                
                // Next button
                if (currentPage < totalPages) {
                    linksHtml += '<button type="button" class="button pagination-btn" data-page="' + (currentPage + 1) + '"><?php echo esc_html__( "Next", "tainacan-restrictive-taxonomy" ); ?> &raquo;</button>';
                }
                
                $('.pagination-links').html(linksHtml);
            }
            
            // Handle pagination clicks
            $(document).on('click', '.pagination-btn', function() {
                var page = parseInt($(this).data('page'));
                loadPage(page, searchTerm);
            });
            
            // Handle checkbox changes
            $(document).on('change', '.taxonomy-term-checkbox', function() {
                var termId = $(this).val();
                if ($(this).is(':checked')) {
                    selectedTerms.add(termId);
                } else {
                    selectedTerms.delete(termId);
                }
                updateHiddenInputs();
            });
            
            // Update hidden inputs for form submission
            function updateHiddenInputs() {
                $('#hidden-selected-terms').empty();
                selectedTerms.forEach(function(termId) {
                    $('#hidden-selected-terms').append(
                        '<input type="hidden" name="' + metaKey + '[]" value="' + termId + '" class="hidden-term-input" />'
                    );
                });
            }
            
            // Search functionality (prevent Enter from submitting the user profile form)
            $('#taxonomy-terms-search').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                }
            }).on('keyup', function() {
                var search = $(this).val();
                loadPage(1, search);
            });
            
            // Clear search
            $('#clear-search').on('click', function() {
                $('#taxonomy-terms-search').val('');
                loadPage(1, '');
            });
            
            // Initialize
            initPagination();
        });
        </script>
        <?php
    }

    /**
     * Builds get_terms() arguments for paginated fetches.
     *
     * @since 0.0.3
     * @param string $taxonomy_db_identifier Taxonomy database identifier.
     * @param int    $page                 Page number (1-based).
     * @param string $search               Optional search string.
     * @param int    $terms_per_page       Terms per page.
     * @return array
     */
    private function get_terms_query_args( $taxonomy_db_identifier, $page, $search = '', $terms_per_page = null ) {
        if ( null === $terms_per_page ) {
            $terms_per_page = $this->terms_per_page;
        }

        $args = array(
            'taxonomy'   => $taxonomy_db_identifier,
            'hide_empty' => false,
            'number'     => $terms_per_page,
            'offset'     => max( 0, ( $page - 1 ) * $terms_per_page ),
            'orderby'    => 'name',
            'order'      => 'ASC',
        );

        if ( ! empty( $search ) ) {
            $args['search'] = $search;
        }

        return $args;
    }

    /**
     * Fetches a page of terms for a taxonomy.
     *
     * @since 0.0.3
     * @param string $taxonomy_db_identifier Taxonomy database identifier.
     * @param int    $page                 Page number (1-based).
     * @param string $search               Optional search string.
     * @param int    $terms_per_page       Terms per page.
     * @return array|\WP_Error
     */
    private function fetch_terms( $taxonomy_db_identifier, $page, $search = '', $terms_per_page = null ) {
        return get_terms( $this->get_terms_query_args( $taxonomy_db_identifier, $page, $search, $terms_per_page ) );
    }

    /**
     * Counts terms for a taxonomy, optionally filtered by search.
     *
     * @since 0.0.3
     * @param string $taxonomy_db_identifier Taxonomy database identifier.
     * @param string $search               Optional search string.
     * @return int
     */
    private function count_terms( $taxonomy_db_identifier, $search = '' ) {
        $args = array(
            'taxonomy'   => $taxonomy_db_identifier,
            'hide_empty' => false,
        );

        if ( ! empty( $search ) ) {
            $args['search'] = $search;
        }

        $total = wp_count_terms( $args );

        if ( is_wp_error( $total ) ) {
            return 0;
        }

        return (int) $total;
    }

    /**
     * AJAX handler to get paginated terms
     * 
     * @since 0.0.1
     */
    public function ajax_get_terms() {
        if ( ! current_user_can( 'edit_users' ) ) {
            wp_send_json_error( esc_html__( 'Insufficient permissions', 'tainacan-restrictive-taxonomy' ) );
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'tainacan_restrictive_taxonomy_nonce' ) ) {
            wp_send_json_error( esc_html__( 'Security check failed', 'tainacan-restrictive-taxonomy' ) );
        }

        $taxonomy_id    = isset( $_POST['taxonomy_id'] ) ? intval( $_POST['taxonomy_id'] ) : 0;
        $page           = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;
        $terms_per_page = isset( $_POST['terms_per_page'] ) ? max( 1, intval( $_POST['terms_per_page'] ) ) : $this->terms_per_page;
        $search         = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

        $taxonomy = \tainacan_taxonomies()->fetch( $taxonomy_id );
        if ( ! $taxonomy ) {
            wp_send_json_error( esc_html__( 'Taxonomy not found', 'tainacan-restrictive-taxonomy' ) );
        }

        $taxonomy_db_identifier = $taxonomy->get_db_identifier();
        $terms                  = $this->fetch_terms( $taxonomy_db_identifier, $page, $search, $terms_per_page );

        if ( is_wp_error( $terms ) ) {
            wp_send_json_error( esc_html__( 'Error fetching terms', 'tainacan-restrictive-taxonomy' ) );
        }

        $formatted_terms = array();
        foreach ( $terms as $term ) {
            $formatted_terms[] = array(
                'id'   => $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
            );
        }

        wp_send_json_success( array(
            'terms' => $formatted_terms,
            'total' => $this->count_terms( $taxonomy_db_identifier, $search ),
        ) );
    }

    /**
     * Get terms per page setting
     * 
     * @since 0.0.1
     * @return int
     */
    public function get_terms_per_page() {
        return $this->terms_per_page;
    }

    /**
     * Get pagination threshold
     * 
     * @since 0.0.1
     * @return int
     */
    public function get_pagination_threshold() {
        return $this->pagination_threshold;
    }
}
