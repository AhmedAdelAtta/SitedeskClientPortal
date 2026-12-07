# SiteDesk

**Client Operations & Technical Support Platform**

SiteDesk is a full-stack web application for digital agencies that manage multiple client organizations, websites and technical support requests. It brings agency operations and client-facing support into a single platform, with role-based workspaces, ticket management, SLA tracking and real-time browser-based technical assistance.

The application is built around a fictional digital agency, Northline Digital, and its client portfolio. It is an independent engineering and portfolio project designed to reflect realistic business workflows.

## Features

### Agency workspace

- Database-driven dashboard with role-specific information and ticket activity.
- Employee and department management.
- Client directory, company profiles and account manager assignments.
- Website portfolio management, including technology, hosting and domain information.
- Search and filtering across client, website and support ticket directories.

### Client portal

- Dedicated workspace for external client representatives.
- Access to the client's own registered websites and support requests.
- Ticket submission, public conversations, attachments and unread message indicators.
- Client-level data isolation enforced by server-side authorization.

### Technical support

- Ticket creation, priorities, developer assignment and controlled status transitions.
- Ticket lifecycle covering open, assigned, in progress, waiting for client, resolved and closed.
- Public replies and internal agency-only notes.
- Private file storage and authorization-controlled attachment downloads.
- First-response SLA targets, response and resolution durations, and status indicators.
- Ticket activity history and audit records.
- Optimistic concurrency checks for ticket updates.

### Live support with WebRTC

- Private one-to-one sessions associated with support tickets.
- Client-initiated invitations and acceptance by the assigned developer.
- Automatic SDP offer and answer exchange through authenticated Yii2 HTTP endpoints.
- Two-way audio and video, microphone and camera controls, and screen sharing.
- Screen sharing replaces the outgoing video track without normally requiring renegotiation.
- Browser-reported connection states, session expiration and coordinated hang-up.
- Session history with participants and connection/termination timestamps.
- Transactional session creation with ticket-row locking to prevent duplicate active sessions.
- Separate development laboratories for manual and automatic WebRTC signaling.

## Screenshots

### Sign in

![SiteDesk sign-in page](docs/screenshots/01-login.jpeg)

### Agency dashboard

![Agency dashboard](docs/screenshots/02-agency-dashboard.jpeg)

### Client directory

![Client directory](docs/screenshots/03-clients.jpeg)

### Website portfolio

![Website portfolio](docs/screenshots/04-websites.jpeg)

### Client portal

![Client portal](docs/screenshots/05-client-portal.jpeg)

### Support ticket management

![Support ticket management](docs/screenshots/06-support-tickets.jpeg)

### Ticket conversation, SLA and activity history

![Ticket conversation and SLA tracking](docs/screenshots/07-ticket-conversation.jpeg)

## Technology stack

| Layer                 | Technology                                                              |
| --------------------- | ----------------------------------------------------------------------- |
| Backend               | PHP 8.2, Yii2                                                           |
| Database              | MySQL / InnoDB                                                          |
| Frontend              | JavaScript, HTML5, CSS3, Bootstrap 5                                    |
| Authentication        | Yii2 session-based authentication and password hashing                  |
| Authorization         | Yii2 database-backed RBAC and record-level access checks                |
| Real-time media       | Native WebRTC browser APIs                                              |
| Signaling             | Authenticated HTTP polling, MySQL-backed session state, non-trickle ICE |
| Dependency management | Composer                                                                |
| Version control       | Git and GitHub                                                          |

## Architecture

SiteDesk follows Yii2's MVC architecture with a dedicated service layer for business rules, authorization, transaction management and support workflows.

```mermaid
flowchart TD
    Agency[Agency workspace] --> Yii[Yii2 controllers]
    Portal[Client portal] --> Yii
    Yii --> Auth[Authentication and RBAC]
    Yii --> Services[Business and support-session services]
    Services --> Models[ActiveRecord and database queries]
    Models --> DB[(MySQL)]
    Services --> Storage[Private attachment storage]
    Client[Client browser] -->|Authenticated signaling| Yii
    Engineer[Engineer browser] -->|Authenticated signaling| Yii
    Client <-->|Encrypted WebRTC media| Engineer
```

The signaling backend exchanges connection descriptions and manages the session lifecycle. Audio and video travel over the WebRTC connection rather than being uploaded to PHP or MySQL. The current implementation targets local testing and suitable local network connections.

## Roles and access control

| Role                  | Example account  | Responsibilities                                                            |
| --------------------- | ---------------- | --------------------------------------------------------------------------- |
| Administrator         | `adam.morgan`    | Agency dashboard, teams, clients, websites and ticket administration        |
| Account manager       | `sarah.mitchell` | Client and website management, ticket assignment and support coordination   |
| Developer             | `omar.khaled`    | Assigned tickets, technical investigation and live support                  |
| Client representative | `reem.almansour` | Own company's websites, support requests and eligible live support sessions |

Live support participation is restricted to the original ticket requester and the currently assigned developer. Administrative access does not automatically grant participation in private calls.

## Project structure

```text
sitedesk-client-portal/
├── assets/          # Frontend asset bundles
├── commands/        # Console commands and demo data seeders
├── config/          # Application, database and access configuration
├── controllers/     # Web controllers and signaling endpoints
├── docs/            # Documentation and screenshots
├── migrations/      # Database schema migrations
├── models/          # ActiveRecord models and form validation
├── services/        # Business rules and transactional operations
├── storage/         # Local private attachment storage
├── views/           # Agency workspace, client portal and support UI
├── web/             # Public entry point, CSS, JavaScript and assets
├── composer.json
└── composer.lock
```

## Local setup

### Requirements

- PHP 8.2 or a compatible version supported by the locked dependencies.
- Composer 2 and the PHP extensions required by the project, including PDO MySQL.
- MySQL with InnoDB support.
- A modern browser with WebRTC support (Chrome recommended for the local demonstration).
- Camera, microphone and screen-sharing permissions when using those features.

### 1. Install dependencies

Clone the repository and open its root directory, then run:

```bash
composer install
composer check-platform-reqs
```

### 2. Configure the database and local secrets

Create an empty MySQL database for a new installation. Copy the example configuration and update it with your local database name and credentials:

```bash
cp config/db.example.php config/db.php
```

Generate a local cookie validation key (for a new installation only):

```bash
php -r 'echo "<?php\nreturn " . var_export(bin2hex(random_bytes(32)), true) . ";\n";' > config/cookie-key.php
chmod 600 config/cookie-key.php
```

Keep both local configuration files out of version control. For an existing installation, preserve the existing database and cookie key rather than recreating them.

Prepare the private attachment storage and writable runtime directories:

```bash
mkdir -p storage/private/ticket-attachments runtime web/assets
chmod 700 storage/private/ticket-attachments
```

### 3. Apply migrations

```bash
php yii migrate
php yii migrate --migrationPath=@yii/rbac/migrations
```

### 4. Seed fictional demonstration data

For a fresh database, create the agency team and administrator account. Supply a strong local password without committing it to the repository:

```bash
printf 'Demo administrator password: '
read -rs SITEDESK_ADMIN_PASSWORD
printf '\n'
export SITEDESK_ADMIN_PASSWORD
php yii seed/team
unset SITEDESK_ADMIN_PASSWORD

php yii client-seed
php yii website-seed
php yii rbac/init
```

Create the remaining demonstration accounts using the RBAC seeder:

```bash
printf 'Demo account password: '
read -rs SITEDESK_DEMO_PASSWORD
printf '\n'
export SITEDESK_DEMO_PASSWORD
php yii rbac/seed-account sarah.mitchell
php yii rbac/seed-account omar.khaled
php yii rbac/seed-account reem.almansour
unset SITEDESK_DEMO_PASSWORD
```

These commands assume the demo seeders are present. Use `php yii help` to inspect available console commands if your checkout differs. The seed passwords must meet the seeders' requirements (12–72 bytes). No default passwords are distributed. The commands above create fictional demo accounts; do not use real corporate credentials.

### 5. Start the application

```bash
php yii serve --port=8080
```

Open [http://localhost:8080](http://localhost:8080).

## Demonstration workflow

1. Sign in as Adam to review the agency dashboard, team and client portfolio.
2. Sign in as Reem to view Maison Flora's websites and submit a support request.
3. Sign in as Sarah to assign the ticket to Omar and set its priority.
4. Sign in as Omar to start the investigation and move the ticket to **In progress**.
5. Exchange public replies, review SLA information and add internal notes as an agency user.
6. Open the same ticket's live support page as Reem and Omar in separate browser sessions (for example, a regular and an incognito Chrome window).
7. Request and accept the session, test audio/video and share a non-sensitive browser tab or window.
8. End the call and review the recorded session history.

For same-device testing, disable microphones initially to avoid feedback. Use headphones or separate devices for audio testing. If the camera is unavailable in the second browser, join without it; screen sharing and receiving media remain available.

The administrator-only development laboratories are available in development mode:

- Manual signaling: `http://localhost:8080/index.php?r=webrtc-lab/index`
- Automatic signaling: `http://localhost:8080/index.php?r=webrtc-signal/index`

## Security and engineering considerations

- Session-based authentication, hashed passwords and database-backed RBAC.
- Server-side client ownership, ticket assignment and participant authorization checks.
- CSRF-protected state-changing application and signaling requests.
- Private attachment storage outside the public web root, with file type/size validation and authorized download endpoints.
- Version-based ticket updates and transactional row locking for support sessions.
- Random participant credentials in the development signaling lab, stored as hashes.
- Session expiry and removal of temporary SDP descriptions on normal call termination.
- Local credentials, private files, runtime data and dependencies excluded from the repository.

## Verification and current limitations

The principal application workflows and WebRTC features have been exercised manually in a local development environment. This repository is a portfolio implementation, not a production-certified service.

Useful local checks:

```bash
composer validate
composer check-platform-reqs
composer audit
find controllers models services views config migrations commands assets \
  -type f -name '*.php' -exec php -l {} \;
```

With Node.js installed, JavaScript syntax can also be checked:

```bash
find web/js -type f -name '*.js' -exec node --check {} \;
```

The current release intentionally has a focused scope:

- WebRTC supports one-to-one calls and one outgoing video source per participant. Screen sharing replaces camera video; screen/system audio is not shared.
- Signaling uses short HTTP polling rather than WebSockets. Invitations are discovered on the open session page.
- Production STUN/TURN configuration, cross-network connectivity validation and automatic reconnection are outside the current scope.
- Abandoned sessions are cleaned up when subsequent authorized requests detect expiry; there is no scheduled background cleanup. Connected duration is based on browser reports, not verified uninterrupted media uptime.
- Website records describe the managed portfolio; the fictional `.example` domains are not live monitored websites.
- Automated test coverage, malware scanning for attachments, HTTPS deployment and comprehensive production hardening remain future engineering considerations.

## Author

Ahmed Adel Youssef

Independent full-stack engineering portfolio project.
