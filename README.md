# WP Search Logger - Simple Local Search History

A lightweight WordPress plugin that tracks all user search queries, counts search frequency, and provides an admin interface with date-based filtering.

## Features

- **Automatic Search Logging**: Captures all search queries made through WordPress's native search functionality
- **Search Count Tracking**: Displays how many times each search term has been used
- **Date Filtering**: Filter search logs by:
  - Specific date
  - Month and year
  - Year only
- **Clean Admin Interface**: User-friendly interface under Tools → WP Search Logger
- **Pagination**: Efficiently handles large datasets
- **IP Tracking**: Logs user IP addresses for analytics
- **Clean Uninstall**: Removes all data when plugin is deleted

## Installation

1. Upload the `SearchLog` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to **Tools → WP Search Logger** to view search data

## Usage

### Viewing Search Logs

1. Go to **Tools → WP Search Logger** in your WordPress admin panel
2. View all search terms with their search counts and last searched dates
3. Use the filters to narrow down results:
   - **Specific Date**: Select a date to see searches from that day
   - **Month/Year**: Choose a month and year combination
   - **Year Only**: View all searches from a specific year

### Understanding the Data

- **Search Term**: The actual query users searched for
- **Search Count**: Total number of times this term was searched
- **Last Searched**: The most recent date/time this term was searched

## Database

The plugin creates a custom table `{prefix}_search_log` with the following structure:

- `id`: Unique identifier
- `search_term`: The search query
- `search_date`: Date and time of the search
- `user_ip`: IP address of the user (for analytics)

Indexes are created on `search_term` and `search_date` for optimal performance.

## Uninstallation

When you delete the plugin through WordPress, all data including the custom database table will be automatically removed.

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher
- MySQL 5.6 or higher

## Privacy

This plugin logs IP addresses. Please ensure your privacy policy reflects this data collection and complies with applicable privacy laws (GDPR, CCPA, etc.).

## Support

For issues or questions, please contact the plugin author.

## License

GPL v2 or later

## Changelog

### 1.0.0
- Initial release
- Search query logging
- Admin interface with filtering
- Date, month, and year filters
- Pagination support
