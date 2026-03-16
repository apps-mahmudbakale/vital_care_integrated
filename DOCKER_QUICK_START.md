# Docker Quick Start

## One-Command Setup

```bash
# 1. Copy environment file
cp .env.docker .env

# 2. Build and start all services
docker-compose up -d

# 3. Generate app key
docker-compose exec app php artisan key:generate

# 4. Run migrations
docker-compose exec app php artisan migrate

# 5. Access application
# Open http://localhost in your browser
```

## Essential Commands

```bash
# View all running containers
docker-compose ps

# View logs
docker-compose logs -f

# Stop all services
docker-compose stop

# Start all services
docker-compose start

# Restart all services
docker-compose restart

# Remove all containers (keeps data)
docker-compose down

# Remove everything including data
docker-compose down -v
```

## Access Points

| Service | URL | Credentials |
|---------|-----|-------------|
| Application | http://localhost | - |
| MySQL | localhost:3306 | emr_user/emr_password |
| Redis | localhost:6379 | - |

## Useful Artisan Commands

```bash
# Create new user
docker-compose exec app php artisan tinker
>>> User::create(['firstname' => 'John', 'lastname' => 'Doe', 'email' => 'john@example.com', 'password' => bcrypt('password')])

# Seed database
docker-compose exec app php artisan db:seed

# Clear all caches
docker-compose exec app php artisan cache:clear

# View application logs
docker-compose logs app

# SSH into container
docker-compose exec app bash
```

## Troubleshooting

**Port already in use?**
```bash
# Change ports in docker-compose.yaml
# Or kill the process using the port
lsof -i :80  # Find process on port 80
kill -9 <PID>
```

**Database won't connect?**
```bash
# Check database logs
docker-compose logs db

# Verify database is running
docker-compose ps db

# Restart database
docker-compose restart db
```

**Permission denied errors?**
```bash
# Fix permissions
docker-compose exec app chmod -R 775 storage bootstrap/cache
```

**Need to rebuild?**
```bash
# Rebuild without cache
docker-compose build --no-cache

# Rebuild and restart
docker-compose up -d --build
```

## For More Information
See `DOCKER_SETUP.md` for comprehensive documentation.
