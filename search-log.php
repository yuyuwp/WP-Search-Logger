<?php
/**
 * Plugin Name: WP Search Logger - Simple Local Search History
 * Plugin URI: https://yuyu.ng/plugins/wp-search-logger/
 * Description: Logs all search queries with counts and provides filtering by date, month, and year.
 * Version: 1.0.0
 * Author: Yuyu
 * Author URI: https://yuyu.ng/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: search-log
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SEARCH_LOG_VERSION', '1.0.0');
define('SEARCH_LOG_TABLE', 'search_log');

/**
 * Create database table on plugin activation
 */
function search_log_activate() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . SEARCH_LOG_TABLE;
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        search_term VARCHAR(255) NOT NULL,
        search_date DATETIME NOT NULL,
        user_ip VARCHAR(45),
        INDEX idx_search_term (search_term),
        INDEX idx_search_date (search_date)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'search_log_activate');

/**
 * Log search queries
 */
function search_log_capture_search() {
    global $wpdb;
    
    // Check if this is a search query
    if (is_search() && !is_admin()) {
        $search_term = get_search_query();
        
        // Only log if there's a search term
        if (!empty($search_term)) {
            $table_name = $wpdb->prefix . SEARCH_LOG_TABLE;
            
            $wpdb->insert(
                $table_name,
                array(
                    'search_term' => sanitize_text_field($search_term),
                    'search_date' => current_time('mysql'),
                    'user_ip' => search_log_get_user_ip()
                ),
                array('%s', '%s', '%s')
            );
        }
    }
}
add_action('wp', 'search_log_capture_search');

/**
 * Get user IP address
 */
function search_log_get_user_ip() {
    $ip = '';
    
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    return sanitize_text_field($ip);
}

/**
 * Add admin menu
 */
function search_log_admin_menu() {
    add_management_page(
        'WP Search Logger',
        'WP Search Logger',
        'manage_options',
        'search-log',
        'search_log_admin_page'
    );
}
add_action('admin_menu', 'search_log_admin_menu');

/**
 * Handle clear all data request
 */
function search_log_handle_clear_all() {
    global $wpdb;
    
    // Check if clear all action was requested
    if (isset($_POST['search_log_clear_all']) && check_admin_referer('search_log_clear_all_action', 'search_log_clear_all_nonce')) {
        $table_name = $wpdb->prefix . SEARCH_LOG_TABLE;
        
        // Delete all records
        $deleted = $wpdb->query("TRUNCATE TABLE $table_name");
        
        if ($deleted !== false) {
            add_settings_error(
                'search_log_messages',
                'search_log_message',
                'All search log data has been cleared successfully.',
                'updated'
            );
        } else {
            add_settings_error(
                'search_log_messages',
                'search_log_message',
                'Error clearing search log data.',
                'error'
            );
        }
        
        // Redirect to avoid resubmission
        wp_redirect(admin_url('tools.php?page=search-log&cleared=1'));
        exit;
    }
}
add_action('admin_init', 'search_log_handle_clear_all');

/**
 * Render admin page
 */
function search_log_admin_page() {
    global $wpdb;
    
    // Check user permissions
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.'));
    }
    
    $table_name = $wpdb->prefix . SEARCH_LOG_TABLE;
    
    // Show success message if redirected after clearing
    if (isset($_GET['cleared']) && $_GET['cleared'] == '1') {
        add_settings_error(
            'search_log_messages',
            'search_log_message',
            'All search log data has been cleared successfully.',
            'updated'
        );
    }
    
    // Get filter parameters
    $filter_date = isset($_GET['filter_date']) ? sanitize_text_field($_GET['filter_date']) : '';
    $filter_month = isset($_GET['filter_month']) ? sanitize_text_field($_GET['filter_month']) : '';
    $filter_year = isset($_GET['filter_year']) ? sanitize_text_field($_GET['filter_year']) : '';
    
    // Pagination
    $per_page = 20;
    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $offset = ($current_page - 1) * $per_page;
    
    // Build WHERE clause
    $where_clauses = array();
    
    if (!empty($filter_date)) {
        $where_clauses[] = $wpdb->prepare("DATE(search_date) = %s", $filter_date);
    } elseif (!empty($filter_month) && !empty($filter_year)) {
        $where_clauses[] = $wpdb->prepare("YEAR(search_date) = %d AND MONTH(search_date) = %d", $filter_year, $filter_month);
    } elseif (!empty($filter_year)) {
        $where_clauses[] = $wpdb->prepare("YEAR(search_date) = %d", $filter_year);
    }
    
    $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
    
    // Get total count for pagination
    $total_query = "SELECT COUNT(DISTINCT search_term) as total FROM $table_name $where_sql";
    $total_items = $wpdb->get_var($total_query);
    $total_pages = ceil($total_items / $per_page);
    
    // Get search data with counts
    $query = "
        SELECT search_term, COUNT(*) as search_count, MAX(search_date) as last_searched
        FROM $table_name
        $where_sql
        GROUP BY search_term
        ORDER BY search_count DESC, last_searched DESC
        LIMIT %d OFFSET %d
    ";
    
    $results = $wpdb->get_results($wpdb->prepare($query, $per_page, $offset));
    
    // Get available years for filter dropdown
    $years_query = "SELECT DISTINCT YEAR(search_date) as year FROM $table_name ORDER BY year DESC";
    $available_years = $wpdb->get_col($years_query);
    
    ?>
    <div class="wrap">
        <h1>WP Search Logger</h1>
        
        <?php settings_errors('search_log_messages'); ?>
        
        <div class="search-log-filters" style="background: #fff; padding: 15px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
            <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                <form method="get" action="" style="display: contents;">
                    <input type="hidden" name="page" value="search-log">
                    
                    <div>
                        <label for="filter_date" style="display: block; margin-bottom: 5px; font-weight: 600;">Specific Date</label>
                        <input type="date" id="filter_date" name="filter_date" value="<?php echo esc_attr($filter_date); ?>" style="padding: 5px;">
                    </div>
                    
                    <div style="border-left: 1px solid #ddd; padding-left: 15px; margin-left: 5px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Or Filter by Month/Year</label>
                        <div style="display: flex; gap: 10px;">
                            <select name="filter_month" id="filter_month" style="padding: 5px;">
                                <option value="">All Months</option>
                                <?php
                                $months = array(
                                    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                                );
                                foreach ($months as $num => $name) {
                                    $selected = ($filter_month == $num) ? 'selected' : '';
                                    echo "<option value='$num' $selected>$name</option>";
                                }
                                ?>
                            </select>
                            
                            <select name="filter_year" id="filter_year" style="padding: 5px;">
                                <option value="">All Years</option>
                                <?php
                                foreach ($available_years as $year) {
                                    $selected = ($filter_year == $year) ? 'selected' : '';
                                    echo "<option value='$year' $selected>$year</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <button type="submit" class="button button-primary">Apply Filters</button>
                        <a href="?page=search-log" class="button">Clear Filters</a>
                    </div>
                </form>
                
                <div style="margin-left: auto; border-left: 1px solid #ddd; padding-left: 15px;">
                    <form method="post" action="" id="clear-all-form" style="display: inline;">
                        <?php wp_nonce_field('search_log_clear_all_action', 'search_log_clear_all_nonce'); ?>
                        <button type="submit" class="button button-secondary" id="clear-all-btn" style="color: #d63638; border-color: #d63638;">
                            <span class="dashicons dashicons-trash" style="vertical-align: middle; margin-top: 3px;"></span> Clear All Data
                        </button>
                        <input type="hidden" name="search_log_clear_all" value="1">
                    </form>
                </div>
            </div>
        </div>
        
        <?php if (!empty($filter_date) || !empty($filter_month) || !empty($filter_year)) : ?>
            <div class="notice notice-info" style="margin: 15px 0;">
                <p>
                    <strong>Active Filters:</strong>
                    <?php
                    if (!empty($filter_date)) {
                        echo 'Date: ' . esc_html($filter_date);
                    } elseif (!empty($filter_month) && !empty($filter_year)) {
                        echo 'Month: ' . esc_html($months[$filter_month]) . ' ' . esc_html($filter_year);
                    } elseif (!empty($filter_year)) {
                        echo 'Year: ' . esc_html($filter_year);
                    }
                    ?>
                </p>
            </div>
        <?php endif; ?>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 60%;">Search Term</th>
                    <th style="width: 20%;">Search Count</th>
                    <th style="width: 20%;">Last Searched</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($results)) : ?>
                    <?php foreach ($results as $row) : ?>
                        <tr>
                            <td><strong><?php echo esc_html($row->search_term); ?></strong></td>
                            <td><span class="badge" style="background: #2271b1; color: #fff; padding: 3px 8px; border-radius: 3px; font-weight: 600;"><?php echo esc_html($row->search_count); ?></span></td>
                            <td><?php echo esc_html(date('M j, Y g:i A', strtotime($row->last_searched))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="3" style="text-align: center; padding: 30px;">
                            <em>No search queries found<?php echo (!empty($where_sql)) ? ' for the selected filters' : ''; ?>.</em>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php if ($total_pages > 1) : ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <?php
                    $page_links = paginate_links(array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => '&laquo; Previous',
                        'next_text' => 'Next &raquo;',
                        'total' => $total_pages,
                        'current' => $current_page,
                        'type' => 'plain'
                    ));
                    
                    if ($page_links) {
                        echo '<span class="displaying-num">' . sprintf(_n('%s item', '%s items', $total_items), number_format_i18n($total_items)) . '</span>';
                        echo $page_links;
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 15px; background: #f0f0f1; border-left: 4px solid #2271b1;">
            <h3 style="margin-top: 0;">About WP Search Logger</h3>
            <p>This plugin automatically tracks all search queries made on your WordPress site. The data is stored securely in your database and can be filtered by date, month, or year.</p>
            <p><strong>Total Unique Search Terms:</strong> <?php echo number_format_i18n($total_items); ?></p>
        </div>
    </div>
    
    <style>
        .search-log-filters input[type="date"],
        .search-log-filters select {
            min-width: 150px;
        }
        
        .tablenav-pages {
            float: right;
        }
        
        .tablenav-pages .displaying-num {
            margin-right: 10px;
        }
        
        #clear-all-btn:hover {
            background: #d63638 !important;
            color: #fff !important;
            border-color: #d63638 !important;
        }
    </style>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const clearBtn = document.getElementById('clear-all-btn');
            const clearForm = document.getElementById('clear-all-form');
            
            if (clearBtn && clearForm) {
                clearForm.addEventListener('submit', function(e) {
                    if (!confirm('Are you sure you want to delete ALL search log data? This action cannot be undone!')) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
        });
    </script>
    <?php
}
