# WP Users Table

A WordPress plugin displays users from a API in a HTML table with user details view.

## Features

- **Custom Frontend Route**: Displays users table at a configurable endpoint (default: `/my-lovely-users-table/`) You can also change from the Admin **Settings > Users Table**
- **Responsive HTML Table**: Shows users with ID, name, username, email, phone, and website columns
- **AJAX User Details**: Click any user link to view detailed information without page reload
- **Server-side Caching**: Intelligent caching using WordPress transients
- **Error Handling**: Graceful error handling for API failures
- **Admin Settings**: Configure endpoint URL and cache duration
- **Modern UI**: Clean, responsive design with smooth animations

## Screenshots

### 1. Frontend – Users Table
<img src="screenshots/frontend-table.png" alt="Users Table" width="600">

### 2. Frontend – User Details
<img src="screenshots/frontend-user-details.png" alt="User Details" width="600">

### 3. Backend – Settings Page
<img src="screenshots/admin-backend-settings.png" alt="Backend Settings" width="600">


## Installation

1. Clone this repository to your WordPress plugins directory:
   ```bash
   git clone https://github.com/mughalmuneeb786/wp-users-table.git wp-content/plugins/wp-users-table
   ```

2. Navigate to the plugin directory:
   ```bash
   cd wp-content/plugins/wp-users-table
   ```

3. Install dependencies:
   ```bash
   composer install
   ````

## Usage

### Viewing the Users Table

After activation, visit the configured endpoint URL to view the users table:
- Default URL: `https://yoursite.com/my-lovely-users-table/`
- Configurable via WordPress admin: **Settings > Users Table**

### Viewing User Details

Click on any user's ID, name, or username to view detailed information including:
- Contact information (email, phone, website)
- Complete address with coordinates
- Company information and business details

Details load asynchronously via AJAX without page refresh.

### Admin Configuration

Navigate to **Settings > Users Table** in WordPress admin to:
- Configure the custom endpoint URL
- Set cache duration (in seconds)
- Clear plugin cache manually

## Architecture & Implementation Decisions

### Server-side HTTP Requests

All API requests are made server-side using PHP and WordPress HTTP client, This provides:
- Better security and error handling
- Consistent caching strategy
- Reduced client-side complexity
- WordPress Builtin Function

### Caching Strategy

The plugin implements a two-tier caching system:

1. **Users List Cache**: Caches the complete users list from `/users` endpoint
2. **Individual User Cache**: Caches detailed user data from `/users/{id}` endpoint

**Rationale**: 
- Users list changes infrequently, justifying longer cache times
- Individual user details are cached separately to avoid re-fetching unchanged data
- Uses WordPress transients for native WordPress integration
- Configurable cache duration for flexibility

### Custom Route Implementation

Uses WordPress `init` action to intercept requests and handle custom routes without conflicting with WordPress native routing system.

### Object-Oriented Design

- **Single Responsibility**: Each class has a clear, focused purpose
- **Dependency Injection**: Dependencies are injected rather than created internally
- **Singleton Pattern**: Plugin class ensures single instance across requests
- **Exception Handling**: Custom exception classes for proper error handling

### Frontend Technology

**Vanilla JavaScript with jQuery**: 
- Leverages WordPress's included jQuery for compatibility
- Keeps bundle size minimal
- Easy to maintain and debug
- No build process required

## Dependencies

### Production Dependencies

**Not Any**: 
- Using WordPress Features

### Development Dependencies

- **phpunit/phpunit**: Unit testing framework
- **brain/monkey**: WordPress function mocking for unit tests
- **squizlabs/php_codesniffer**: Code style checking
- **inpsyde/php-coding-standards**: Syde-compatible coding standards

## Testing

Run the test suite:

```bash
composer test
```

Run code style checks:

```bash
composer cs
```

### Test Coverage

The plugin includes comprehensive unit tests covering:
- API client functionality
- Cache management operations
- AJAX handler responses
- Core plugin initialization
- Error handling scenarios

Tests use Brain Monkey to mock WordPress functions, allowing true unit testing without WordPress dependencies.

## API Integration

### Data Source

Uses JSONPlaceholder API (https://jsonplaceholder.typicode.com/):
- **Users List**: `GET /users`
- **User Details**: `GET /users/{id}`

### Error Handling

- Network timeouts (30 seconds)
- HTTP error codes
- Invalid JSON responses
- Missing user data
- API unavailability

## File Structure

```
wp-users-table/
├── src/
│   ├── Core/
│   │   └── Plugin.php           # Main plugin orchestrator
│   ├── Api/
│   │   └── ApiClient.php        # HTTP API client
│   ├── Cache/
│   │   └── CacheManager.php     # WordPress transients cache
│   ├── Frontend/
│   │   ├── RouteHandler.php     # Custom route handling
│   │   ├── TableRenderer.php    # HTML table rendering
│   │   ├── AjaxHandler.php      # AJAX endpoint handler
│   │   └── AssetLoader.php      # CSS/JS asset management
│   ├── Admin/
│   │   └── AdminPage.php        # WordPress admin interface
│   └── Exception/
│       └── ApiException.php     # Custom exception class
├── assets/
│   ├── css/
│   │   └── style.css           # Frontend styles
│   └── js/
│       └── script.js           # Frontend JavaScript
├── screenshots/
    ├── frontend-table.png
    ├── frontend-user-details.png
    ├── admin-backend-settings.png
├── tests/PHPUnit
│   ├── Unit/                   # Unit tests
│   └── bootstrap.php           # Test bootstrap
├── composer.json               # Composer configuration
├── phpcs.xml                   # Code style configuration
├── phpunit.xml                 # PHPUnit configuration
├── LICENSE                     # MIT license
└── README.md                   # This file
```

## Requirements

- **WordPress**: 6.0 or higher
- **PHP**: 8.0 or higher
- **Composer**: For dependency management

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.


## Support

For issues and questions, please use the GitHub issue tracker.