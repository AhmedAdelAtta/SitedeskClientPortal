# SiteDesk

### Client Operations & Support Platform

SiteDesk is a multi-tenant client operations and technical support platform designed around the workflows of a digital agency managing multiple client organizations, websites and technical support requests.

The application provides separate workspaces for agency administrators, account managers, developers and external client representatives.

## Core Features

- Agency team and department management
- Client portfolio management
- Website and digital asset management
- Database-backed authentication
- Role-based access control
- Client-level data isolation
- Dedicated client portal
- Support ticket management and assignment
- Controlled ticket lifecycle and status transitions
- Public conversations and private internal notes
- Secure file uploads and authorized downloads
- First-response SLA tracking
- Unread message notifications
- Activity history and audit trails
- Native WebRTC media communication
- Authenticated WebRTC signaling through Yii2
- Database-backed signaling rooms

## Technology Stack

| Component             | Technology                         |
| --------------------- | ---------------------------------- |
| Backend               | PHP 8.2, Yii2                      |
| Database              | MySQL                              |
| Frontend              | JavaScript, HTML5, CSS3, Bootstrap |
| Authorization         | Yii2 RBAC                          |
| Real-time media       | WebRTC                             |
| Signaling             | Authenticated HTTP polling         |
| Dependency management | Composer                           |
| Version control       | Git                                |

## Architecture

The application follows a modular MVC architecture, with dedicated service classes responsible for business rules, database transactions, authorization and application workflows.

WebRTC media transport operates independently of the PHP signaling backend.

## Local Installation

1. Clone the repository.
2. Run `composer install`.
3. Create a local MySQL database.
4. Copy `config/db.example.php` to `config/db.php` and configure the database connection.
5. Generate a local `config/cookie-key.php` containing a secure random cookie validation key.
6. Run `php yii migrate`.
7. Run `php yii migrate --migrationPath=@yii/rbac/migrations`.
8. Run `php yii seed/team` with the required `SITEDESK_ADMIN_PASSWORD` environment variable.
9. Run `php yii client-seed`.
10. Run `php yii website-seed`.
11. Run `php yii rbac/init`.
12. Start the application using `php yii serve`.

The application is available at `http://localhost:8080`.

## Development Roadmap

- [x] Application foundation
- [x] Agency and client management
- [x] Website management
- [x] Authentication and RBAC
- [x] Client portal
- [x] Support ticket workflows
- [x] Conversations and attachments
- [x] SLA tracking
- [x] WebRTC manual signaling
- [x] WebRTC automatic signaling
- [ ] Ticket-based live support sessions
- [ ] Two-way audio and video
- [ ] Screen sharing
- [ ] STUN and TURN integration
- [ ] SAML 2.0 enterprise authentication
- [ ] Maintenance contracts and time tracking
- [ ] Project and milestone management
- [ ] Website monitoring
- [ ] REST API and React integration
- [ ] Automated testing and deployment

## Project Status

Active development.

SiteDesk is an independent engineering project based on realistic digital agency workflows. The demonstration organizations, accounts and business records are fictional.

The current development version is intended for local evaluation rather than production deployment.
