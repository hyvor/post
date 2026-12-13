## Development Setup

```bash
# reset & seed DB
docker compose exec backend bash -c "bin/console dev:reset --seed"
```

## Code Quality

```bash
# php tests (use --filter to run specific tests)
docker compose run --rm backend vendor/bin/phpunit

# to refresh the test DB
docker compose exec backend bash -c "bin/console dev:reset --env=test"

# phpstan
docker compose run --rm backend vendor/bin/phpstan --memory-limit=1G

# prettier
docker compose run --rm frontend npm run format
docker compose run --rm embed npm run format
```
