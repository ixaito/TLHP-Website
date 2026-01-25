# TLPH Digital Passport

A web-based Venue Management System for managing venues, photos, QR codes, and user authentication. Built with PHP, JavaScript, and HTML/CSS.

## Features

- User authentication (login, registration, password reset)
- Venue CRUD (Create, Read, Update, Delete)
- Upload and manage venue photos
- QR code generation and download for venues
- Scan QR codes for venue access
- Admin dashboard for managing venues and users
- Responsive UI with custom CSS and JavaScript

## Project Structure

```
├── admin.php                # Admin dashboard
├── composer.json            # Composer dependencies
├── config.php               # Configuration file
├── delete_venue.php         # Delete venue logic
├── delete_venue_photo.php   # Delete venue photo logic
├── download_qr.php          # Download QR code
├── forgot_password.php      # Forgot password page
├── get_venue_photos.php     # Fetch venue photos (AJAX)
├── index.php                # Landing page
├── login.php                # Login page
├── logout.php               # Logout logic
├── main.php                 # Main user dashboard
├── qr_preview.php           # QR code preview
├── register.php             # Registration page
├── reset_password.php       # Password reset logic
├── save_venue.php           # Save venue (add/edit)
├── scan.php                 # QR code scanner
├── update_venue.php         # Update venue logic
├── upload_venue_photos.php  # Upload venue photos
├── venue_landing.php        # Venue landing page (from QR)
├── css/
│   └── style.css            # Main stylesheet
├── js/
│   ├── admin.js             # Admin JS logic
│   ├── auth-tabs.js         # Auth tab switching
│   └── main.js              # Main JS logic
├── qr/
│   └── test.txt             # QR code test file
├── src/                     # (Reserved for PHP source code)
├── uploads/
│   └── venue_photos/        # Uploaded venue photos
├── vendor/                  # Composer dependencies
```

## Requirements

- PHP 7.4+
- Composer
- Web server (Apache, Nginx, etc.)
- MySQL or compatible database

## Setup Instructions

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd <project-directory>
   ```
2. **Install dependencies**
   ```bash
   composer install
   ```
3. **Configure the application**
   - Copy `config.php.example` to `config.php` and update database credentials and other settings.
4. **Set up the database**
   - Import the provided SQL schema (if available) into your MySQL database.
5. **Set permissions**
   - Ensure the `uploads/venue_photos/` directory is writable by the web server.
6. **Run the application**
   - Access the app via your local web server (e.g., http://localhost/your-project-folder/)

## Usage

- Register a new user or log in as an admin.
- Add, edit, or delete venues.
- Upload photos for each venue.
- Generate and download QR codes for venues.
- Scan QR codes to access venue landing pages.

## Dependencies

- [vlucas/phpdotenv](https://github.com/vlucas/phpdotenv) - Environment variable loader
- [symfony/polyfill-*](https://github.com/symfony/polyfill) - PHP polyfills
- [graham-campbell/result-type](https://github.com/GrahamCampbell/Result-Type) - Result type utility
- [phpoption/phpoption](https://github.com/schmittjoh/phpoption) - Option type utility
- [html5-qrcode](https://github.com/mebjas/html5-qrcode) - JS QR code scanner
- [qrcode.js](https://github.com/davidshimjs/qrcodejs) - JS QR code generator

## Security

- Passwords are securely hashed.
- Input validation and sanitization are implemented.
- CSRF protection for forms (if implemented).

## License

This project is licensed under the MIT License. See the [LICENSE](vendor/graham-campbell/result-type/LICENSE) file for details.

## Author

- SNEGANRAO RAMAN

## Acknowledgements

- Open source libraries and contributors
- [Laragon](https://laragon.org/) for local development
