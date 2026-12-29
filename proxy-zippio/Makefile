COMPOSE_PHPMYADMIN_PROFILE := --profile phpmyadmin

.PHONY: ci api-test phpmyadmin frontend-npm-lint frontend-npm-test

ci: api-test frontend-npm-lint frontend-npm-type-check frontend-npm-test frontend-npm-build

api-test:
	docker-compose run --rm api-php-cli php artisan test

init: init-ci frontend-ready
init-ci: docker-down-clear \
	api-clear frontend-clear \
	docker-pull docker-build docker-up \
	api-init frontend-init
up: docker-up
down: docker-down
phpmyadmin:
	docker-compose $(COMPOSE_PHPMYADMIN_PROFILE) up -d phpmyadmin
restart: down up

update-deps: api-composer-update frontend-npm-upgrade restart

docker-up:
	docker-compose up -d

docker-down:
	docker-compose $(COMPOSE_PHPMYADMIN_PROFILE) down --remove-orphans

docker-down-clear:
	docker-compose $(COMPOSE_PHPMYADMIN_PROFILE) down -v --remove-orphans

docker-remove:
	docker-compose $(COMPOSE_PHPMYADMIN_PROFILE) stop
	docker-compose $(COMPOSE_PHPMYADMIN_PROFILE) down -v --rmi all --remove-orphans

docker-pull:
	docker-compose pull

docker-build:
	docker-compose build --pull

api-init: api-composer-install api-passport-keys api-permissions api-wait-db api-migrations api-passport-client api-seed api-permissions-storage-public

api-permissions:
	# Local dev only: wide permissions avoid UID mismatches between host and container.
	# Production: use 775 on directories, 664 on files, and www-data (or equivalent) ownership
	# instead of chmod 777; never world-writable storage in deployed environments.
	docker run --rm -v ${PWD}/api:/app -w /app alpine chmod 777 bootstrap/cache storage/app storage/app/private storage/app/public storage/framework storage/framework/cache storage/framework/sessions storage/framework/testing storage/framework/views storage/logs
	docker run --rm -v ${PWD}/api:/app -w /app alpine chmod 600 storage/oauth-private.key
	docker run --rm -v ${PWD}/api:/app -w /app alpine chmod 660 storage/oauth-public.key
	docker run --rm -v ${PWD}/api:/app -w /app alpine chown 82:82 storage/oauth-private.key storage/oauth-public.key
	docker run --rm -v ${PWD}/api:/app -w /app alpine touch storage/logs/laravel.log
	docker run --rm -v ${PWD}/api:/app -w /app alpine chmod 666 storage/logs/laravel.log

api-permissions-storage-public:
	# Local dev only — see api-permissions for production guidance (avoid 777 on public storage).
	docker run --rm -v ${PWD}/api:/app -w /app alpine find /app/storage/app/public \( -name ".*" -prune \) -o -type d -exec chmod 777 '{}' \;
	docker run --rm -v ${PWD}/api:/app -w /app alpine find /app/storage/app/public \( -name ".*" -prune \) -o -type f -exec chmod 666 '{}' \;

api-composer-install:
	docker-compose run --rm api-php-cli composer install

api-composer-update:
	docker-compose run --rm api-php-cli composer update

api-wait-db:
	docker-compose run --rm api-php-cli wait-for-it api-mysql:3306 -t 60

api-migrations:
	docker-compose run --rm api-php-cli php artisan migrate --force

api-passport-keys:
	docker-compose run --rm api-php-cli rm -f storage/oauth-private.key storage/oauth-public.key
	docker-compose run --rm api-php-cli php artisan passport:keys --force

api-passport-client:
	docker-compose run --rm api-php-cli php artisan passport:client --personal --no-interaction

api-seed:
	docker-compose run --rm api-php-cli php artisan db:seed
	docker-compose run --rm api-php-cli php artisan db:seed --class=DemoSeeder

api-clear:
	docker run --rm -v ${PWD}/api:/app -w /app alpine sh -c 'rm -rf bootstrap/cache/* storage/app/private/* storage/app/public/* storage/framework/cache/* storage/framework/sessions/* storage/framework/testing/* storage/framework/views/* storage/logs/*'

api-clear-cache:
	docker-compose run --rm api-php-cli php artisan cache:clear
	docker-compose run --rm api-php-cli php artisan config:clear
	docker-compose run --rm api-php-cli php artisan route:clear
	docker-compose run --rm api-php-cli php artisan view:clear
	docker-compose run --rm api-php-cli php artisan event:clear
	docker-compose run --rm api-php-cli php artisan optimize:clear

frontend-clear:
	docker run --rm -v ${PWD}/frontend:/app -w /app alpine sh -c 'rm -rf .ready dist node_modules'

frontend-init: frontend-npm-install

# Bind-mounted node_modules must be writable by USER node (uid 1000) in the dev image.
frontend-npm-install:
	docker run --rm -v ${PWD}/frontend:/app -w /app alpine sh -c 'chown -R 1000:1000 node_modules 2>/dev/null || true'
	docker-compose run --rm frontend-node-cli npm ci

frontend-npm-upgrade:
	docker-compose run --rm frontend-node-cli npm update

frontend-npm-type-check:
	docker-compose run --rm frontend-node-cli npm run type-check

frontend-npm-lint:
	docker-compose run --rm frontend-node-cli npm run lint:ci

frontend-npm-test:
	docker-compose run --rm frontend-node-cli npm test

frontend-npm-build:
	docker-compose run --rm frontend-node-cli npm run build

frontend-npm-build-only:
	docker-compose run --rm frontend-node-cli npm run build-only

frontend-ready:
	docker run --rm -v ${PWD}/frontend:/app -w /app alpine touch .ready