# TV Playout System

A modern TV broadcast playout automation system built with a monorepo architecture. This system provides channel management, content scheduling, live streaming, distribution management, and automated playout capabilities for television broadcasting operations.

## Architecture

This project uses a monorepo structure with the following components:

- **apps/backend**: Laravel 11 API backend with Filament admin panel
- **apps/web**: Next.js 14 frontend dashboard with real-time capabilities
- **packages/shared**: Shared TypeScript types and interfaces
- **packages/config**: Shared configuration utilities

## Technology Stack

### Backend
- **Framework**: Laravel 11
- **Admin Panel**: Filament 3
- **Database**: PostgreSQL 15
- **Cache/Queue**: Redis
- **Real-time**: Laravel Broadcasting + Laravel Echo Server
- **Streaming**: MediaMTX (RTMP/RTSP/HLS/WebRTC)

### Frontend
- **Framework**: Next.js 14 with App Router
- **UI**: React 18 + Tailwind CSS
- **Real-time**: Laravel Echo + Pusher.js
- **TypeScript**: Shared types package

### Infrastructure
- **Containerization**: Docker + Docker Compose
- **Web Server**: Nginx
- **Process Manager**: PHP-FPM

## Features

### Channel Management
- Create and manage multiple TV channels
- Configure channel settings and branding
- Role-based access control (owner, admin, operator, moderator, viewer)
- Channel metadata and analytics integration

### Content Management System
- Media library with file upload and organization
- Folder-based content organization
- Content tagging and metadata management
- Version control for media assets
- Content preview and analytics

### Scheduling & Automation
- Visual schedule editor with drag-and-drop
- Pool-based scheduling with minute accuracy
- Recurring schedule templates
- Automated playout engine
- Conflict detection and alerts
- Queue-aware schedule preview

### Live Streaming
- Live stream management and monitoring
- Multi-output RTMP delivery with backup destinations
- HLS/RTSP/WebRTC streaming support
- Real-time monitoring dashboard
- Live bridge takeover from external inputs

### Real-time Dashboard
- Real-time playout events via WebSocket
- Stream status monitoring
- Schedule updates in real-time
- Channel analytics and viewer metrics

## Installation

### Prerequisites
- Docker Desktop
- Node.js 18+ (for local development)
- PHP 8.2+ (for local development)

### Quick Start with Docker

1. Clone the repository
```bash
git clone https://github.com/stukenov/tv-playout-backend.git
cd tv-playout-backend
```

2. Configure environment
```bash
cp apps/backend/.env.example apps/backend/.env
cp apps/web/.env.example apps/web/.env.local
```

3. Build and start all services
```bash
docker-compose up -d --build
```

4. Install backend dependencies
```bash
docker-compose exec backend-app composer install
docker-compose exec backend-app php artisan key:generate
docker-compose exec backend-app php artisan migrate
docker-compose exec backend-app php artisan storage:link
```

5. Build shared types package
```bash
docker run --rm -v "$(pwd)/packages/shared:/app" -w /app node:20-alpine sh -c "npm install && npm run build"
```

6. Access the applications
- **Backend API**: http://localhost:8000
- **Admin Panel**: http://localhost:8000/admin
- **Frontend Dashboard**: http://localhost:3000/dashboard
- **MediaMTX**: http://localhost:8888

### Local Development

#### Backend (Laravel)
```bash
cd apps/backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

#### Frontend (Next.js)
```bash
cd apps/web
npm install
cp .env.example .env.local
npm run dev
```

#### Shared Types
```bash
cd packages/shared
npm install
npm run build
```

## Project Structure

```
tv-playout-backend/
├── apps/
│   ├── backend/          # Laravel API + Filament Admin
│   │   ├── app/
│   │   ├── config/
│   │   ├── database/
│   │   ├── routes/
│   │   └── docker/
│   └── web/              # Next.js Frontend
│       ├── src/
│       │   ├── app/
│       │   ├── components/
│       │   └── lib/
│       └── public/
├── packages/
│   ├── shared/           # Shared TypeScript types
│   │   ├── src/
│   │   └── dist/
│   └── config/           # Shared configuration
├── docker-compose.yml    # Root compose file
└── README.md
```

## API Endpoints

### Public API
- `GET /api/public/channels` - List all active channels
- `GET /api/public/channels/{id}/schedule` - Get channel schedule

### Authenticated API
- `GET /api/channels` - List user's channels
- `POST /api/channels` - Create new channel
- `PUT /api/channels/{id}` - Update channel
- `DELETE /api/channels/{id}` - Delete channel
- `GET /api/channels/{id}/schedule` - Get channel schedule
- `POST /api/channels/{id}/schedule` - Create schedule
- `POST /api/channels/{id}/stream/start` - Start stream
- `POST /api/channels/{id}/stream/stop` - Stop stream
- `GET /api/channels/{id}/stream/status` - Get stream status

## Real-time Events

The system broadcasts real-time events via Laravel Echo:

- `playout.event` - Playout events (play, pause, stop, next, error)
- `schedule_created` - New schedule created
- `schedule_updated` - Schedule updated
- `schedule_deleted` - Schedule deleted
- `stream_started` - Stream started
- `stream_stopped` - Stream stopped

## Docker Services

- **backend-app**: Laravel PHP application
- **backend-nginx**: Nginx web server for backend
- **backend-db**: PostgreSQL database
- **frontend**: Next.js application
- **redis**: Redis for caching and queues
- **mediamtx**: MediaMTX for streaming (RTMP/RTSP/HLS/WebRTC)
- **websocket**: Laravel Echo Server for real-time communication

## Development Workflow

1. Make changes to shared types in `packages/shared/src/`
2. Build shared types: `cd packages/shared && npm run build`
3. Restart frontend to pick up type changes
4. Backend changes are hot-reloaded in development
5. Frontend changes are hot-reloaded by Next.js

## License

MIT License

Copyright (c) 2025 Saken Tukenov

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
