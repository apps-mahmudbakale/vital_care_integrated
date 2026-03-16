# Docker Setup Guide for EMR System

## Overview
This guide explains how to run the EMR application using Docker and Docker Compose. The setup includes:
- Laravel PHP-FPM application
- Nginx web server
- MySQL 8.0 database
- Redis cache
- Orthanc DICOM server
- Queue worker
- Scheduler

## Prerequisites
- Docker (version 20.10+)
- Docker Compose (version 1.29+)
- At least 4GB RAM available for Docker

## Quick Start

### 1. Clone and Setup
```bash
git clone <repository-url>
cd emr
```

### 2. Configure Environment
```bash
# Copy the Docker environment file
cp .env.docker .env

# Generate application key (if not already set)
docker-compose run --rm app php artisan key:generate
```

### 3. Build and Start Containers
```bash
# Build images and start services
docker-compose up -d

# Wait for services to be healthy (30-60 seconds)
docker-compose ps
```

### 4. Initialize Database
```bash
# Run migrations
docker-compose exec app php artisan migrate

# Seed test data (optional)
docker-compose exec app php artisan db:seed
```

### 5. Access the Application
- **Application**: http://localhost
- **Database**: localhost:3306 (use credentials from .env)
- **Redis**: localhost:6379

## Services

### App (PHP-FPM)
- Container: `emr-app`
- Port: 9000 (internal)
- Handles PHP execution

### Nginx
- Container: `emr-nginx`
- Ports: 80 (HTTP), 443 (HTTPS)
- Serves static files and proxies requests to PHP-FPM

### Database (MySQL)
- Container: `emr-db`
- Port: 3306
- Volume: `dbdata` (persistent)
- Default credentials from `.env`

### Redis
- Container: `emr-redis`
- Port: 6379
- Volume: `redisdata` (persistent)
- Used for caching and queues

### Queue Worker
- Container: `emr-queue`
- Processes background jobs
- Automatically restarts on failure

### Scheduler
- Container: `emr-scheduler`
- Runs scheduled tasks
- Executes Laravel schedule:work

## Common Commands

### View Logs
```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f app
docker-compose logs -f nginx
docker-compose logs -f db
```

### Execute Commands
```bash
# Run Artisan commands
docker-compose exec app php artisan <command>

# Run migrations
docker-compose exec app php artisan migrate

# Create new user
docker-compose exec app php artisan tinker

# Access database
docker-compose exec db mysql -u emr_user -p emr
```

### Database Management
```bash
# Backup database
docker-compose exec db mysqldump -u emr_user -p emr > backup.sql

# Restore database
docker-compose exec -T db mysql -u emr_user -p emr < backup.sql

# Access MySQL CLI
docker-compose exec db mysql -u emr_user -p emr
```

### Stop and Start
```bash
# Stop all services
docker-compose stop

# Start all services
docker-compose start

# Restart all services
docker-compose restart

# Remove all containers (keeps volumes)
docker-compose down

# Remove everything including volumes
docker-compose down -v
```

## Environment Variables

Key environment variables in `.env`:

```
APP_ENV=production          # Application environment
APP_DEBUG=false             # Debug mode (disable in production)
DB_HOST=db                  # Database host (Docker service name)
DB_DATABASE=emr             # Database name
DB_USERNAME=emr_user        # Database user
DB_PASSWORD=emr_password    # Database password
REDIS_HOST=redis            # Redis host
CACHE_DRIVER=redis          # Cache driver
QUEUE_CONNECTION=redis      # Queue driver
```

## Production Considerations

### Security
1. Change default passwords in `.env`
2. Generate strong `APP_KEY`
3. Set `APP_DEBUG=false`
4. Use HTTPS with proper SSL certificates
5. Restrict database access to internal network only

### Performance
1. Increase `innodb_buffer_pool_size` for large datasets
2. Configure Redis persistence
3. Set up proper logging and monitoring
4. Use CDN for static assets
5. Enable query caching

### Backup Strategy
```bash
# Automated daily backup script
#!/bin/bash
BACKUP_DIR="/backups"
DATE=$(date +%Y%m%d_%H%M%S)
docker-compose exec -T db mysqldump -u emr_user -p emr > $BACKUP_DIR/emr_$DATE.sql
```

### Monitoring
```bash
# Check container health
docker-compose ps

# View resource usage
docker stats

# Check logs for errors
docker-compose logs --tail=100 app
```

## Troubleshooting

### Container won't start
```bash
# Check logs
docker-compose logs app

# Rebuild image
docker-compose build --no-cache app
docker-compose up -d
```

### Database connection error
```bash
# Verify database is running
docker-compose ps db

# Check database logs
docker-compose logs db

# Verify credentials in .env
```

### Permission issues
```bash
# Fix storage permissions
docker-compose exec app chmod -R 775 storage bootstrap/cache
```

### Out of disk space
```bash
# Clean up unused Docker resources
docker system prune -a

# Remove old images
docker image prune -a
```

## File Structure
```
.
├── Dockerfile                 # PHP-FPM image definition
├── docker-compose.yaml        # Docker Compose configuration
├── .env.docker               # Docker environment template
├── docker/
│   ├── nginx/
│   │   ├── conf.d/
│   │   │   └── app.conf      # Nginx configuration
│   │   └── ssl/              # SSL certificates (optional)
│   └── mysql/
│       └── my.cnf            # MySQL configuration
├── app/                       # Laravel application
└── storage/                   # Application storage
```

## Next Steps
1. Configure SSL certificates in `docker/nginx/ssl/`
2. Set up automated backups
3. Configure monitoring and logging
4. Set up CI/CD pipeline for deployments
5. Configure email service for notifications

## Support
For issues or questions, refer to:
- Docker Documentation: https://docs.docker.com
- Docker Compose: https://docs.docker.com/compose
- Laravel Docker: https://laravel.com/docs/deployment
