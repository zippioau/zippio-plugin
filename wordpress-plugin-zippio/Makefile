export COMPOSE_PROJECT_NAME ?= zippio
COMPOSE := docker-compose
COMPOSE_PHPMYADMIN_PROFILE := --profile phpmyadmin

.PHONY: init init-ci up down phpmyadmin restart update-deps \
	docker-up docker-down docker-down-clear docker-remove docker-pull docker-build \
	plugin-wp-init plugin-wp-composer-install plugin-wp-composer-update plugin-wp-freemius-update plugin-wp-test plugin-wp-test-ensure-assets plugin-wp-test-post plugin-wp-gate-test plugin-wp-zip plugin-wp-verify-release-assets \
	plugin-schema-codegen \
	plugin-admin-init plugin-admin-npm-install plugin-admin-npm-upgrade \
	plugin-admin-npm-build plugin-admin-npm-build-only plugin-admin-npm-test \
	plugin-public-init plugin-public-npm-install plugin-public-npm-upgrade \
	plugin-public-npm-build plugin-public-npm-build-only plugin-public-npm-test plugin-assets-build \
	lint phpcs eslint eslint-docker plugin-wp-check-metadata \
	plugin-wp-compat plugin-wp-compat-cell plugin-wp-compat-down ci ci-gate \
	wordpress-clear wordpress-init wordpress-install wordpress-fix-permissions

init: init-ci
init-ci: docker-down-clear \
	wordpress-clear \
	docker-pull docker-build \
	plugin-wp-init plugin-admin-init plugin-public-init \
	docker-up \
	wordpress-init \
	wordpress-fix-permissions
up: docker-up
down: docker-down
phpmyadmin:
	$(COMPOSE) $(COMPOSE_PHPMYADMIN_PROFILE) up -d phpmyadmin
restart: down up

update-deps: plugin-admin-npm-upgrade plugin-public-npm-upgrade restart

docker-up:
	@docker network inspect traefik-public >/dev/null 2>&1 || docker network create traefik-public
	$(COMPOSE) up -d
	./scripts/fix-bind-mount-permissions.sh

docker-down:
	$(COMPOSE) $(COMPOSE_PHPMYADMIN_PROFILE) down --remove-orphans

docker-down-clear:
	$(COMPOSE) $(COMPOSE_PHPMYADMIN_PROFILE) down -v --remove-orphans

docker-remove:
	$(COMPOSE) $(COMPOSE_PHPMYADMIN_PROFILE) stop
	$(COMPOSE) $(COMPOSE_PHPMYADMIN_PROFILE) down -v --rmi all --remove-orphans

docker-pull:
	$(COMPOSE) pull

docker-build:
	$(COMPOSE) build --pull

plugin-wp-init:
	@:

plugin-wp-composer-install:
	@:

plugin-wp-composer-update:
	@:

PLUGIN_PKG := wordpress/wp-content/plugins/zippio
PLUGIN_WP_DIR := $(PLUGIN_PKG)/wp
PLUGIN_WP_SLUG := zippio
PLUGIN_WP_DIST_DIR := dist
PLUGIN_WP_VERSION ?= $(shell grep ZIPPIO_VERSION $(PLUGIN_WP_DIR)/zippio.php | grep -oE "[0-9]+\\.[0-9]+\\.[0-9]+" | head -1)
PLUGIN_WP_PHPUNIT_PHAR := $(PLUGIN_WP_DIR)/tests/bin/phpunit.phar
PLUGIN_WP_PHPUNIT_URL := https://phar.phpunit.de/phpunit-10.5.phar
PLUGIN_WP_PHPUNIT := $(if $(shell command -v phpunit 2>/dev/null),phpunit,php $(PLUGIN_WP_PHPUNIT_PHAR))
# @runInSeparateProcess tests write config into sys_get_temp_dir(); avoid tmpfs /tmp quota (EDQUOT).
PLUGIN_WP_PHPUNIT_TMPDIR := $(abspath $(PLUGIN_WP_DIR)/tests/.tmp)

# Vendored Freemius SDK — pinned in plugin/wp/freemius/VERSION (audit A21/S19).
# To upgrade: edit VERSION, run `make plugin-wp-freemius-update`, then `make plugin-wp-test`.
FREEMIUS_SDK_VERSION := $(shell tr -d ' \n\r' < $(PLUGIN_WP_DIR)/freemius/VERSION 2>/dev/null || echo unknown)

plugin-wp-freemius-update:
	@test -f $(PLUGIN_WP_DIR)/freemius/VERSION || (echo "Missing $(PLUGIN_WP_DIR)/freemius/VERSION" && exit 1)
	@VERSION=$$(tr -d ' \n\r' < $(PLUGIN_WP_DIR)/freemius/VERSION); \
	test -n "$$VERSION" || (echo "Empty Freemius VERSION file" && exit 1); \
	echo "Updating Freemius SDK to $$VERSION..."; \
	TMP=$$(mktemp -d); \
	curl -LsSf "https://github.com/Freemius/wordpress-sdk/archive/refs/tags/$$VERSION.tar.gz" -o "$$TMP/freemius.tar.gz"; \
	tar -xzf "$$TMP/freemius.tar.gz" -C "$$TMP"; \
	rm -rf $(PLUGIN_WP_DIR)/freemius; \
	mkdir -p $(PLUGIN_WP_DIR)/freemius; \
	cp -a "$$TMP/wordpress-sdk-$$VERSION/." $(PLUGIN_WP_DIR)/freemius/; \
	echo "$$VERSION" > $(PLUGIN_WP_DIR)/freemius/VERSION; \
	rm -rf "$$TMP"; \
	echo "Freemius SDK updated to $$VERSION"

plugin-schema-codegen:
	node $(PLUGIN_PKG)/schema/generate-field-types.mjs
	node $(PLUGIN_PKG)/schema/generate-phone-countries.mjs

# PHPUnit exercises production asset loading; compiled assets live under plugin/wp/assets/ and
# themes/zippio/assets/zia-widget/ (both gitignored; plugin-assets-build syncs the widget copy).
plugin-wp-test-ensure-assets:
	@chmod +x scripts/verify-plugin-release-assets.sh
	@./scripts/verify-plugin-release-assets.sh >/dev/null 2>&1 || $(MAKE) plugin-assets-build

plugin-wp-test: plugin-schema-codegen plugin-wp-test-ensure-assets
	@mkdir -p $(PLUGIN_WP_DIR)/tests/bin $(PLUGIN_WP_PHPUNIT_TMPDIR)
	@if ! command -v phpunit >/dev/null 2>&1 && [ ! -f $(PLUGIN_WP_PHPUNIT_PHAR) ]; then \
		echo "Downloading PHPUnit phar..."; \
		curl -LsSf $(PLUGIN_WP_PHPUNIT_URL) -o $(PLUGIN_WP_PHPUNIT_PHAR); \
	fi
	TMPDIR="$(PLUGIN_WP_PHPUNIT_TMPDIR)" $(PLUGIN_WP_PHPUNIT) -c $(PLUGIN_WP_DIR)/tests/phpunit.xml.dist
	@$(MAKE) --no-print-directory plugin-wp-test-post

# PHPUnit stubs rewrite bind-mounted plugin/wp/assets manifests; restore Docker readability.
plugin-wp-test-post:
	@chmod a+r $(PLUGIN_WP_DIR)/assets/admin/manifest.json $(PLUGIN_WP_DIR)/assets/public/manifest.json $(PLUGIN_WP_DIR)/assets/zia-widget/manifest.json 2>/dev/null || true
	@./scripts/fix-bind-mount-permissions.sh
	@rm -rf "$(PLUGIN_WP_PHPUNIT_TMPDIR)"

PLUGIN_WP_GATE_PHPUNIT_FILTER ?= SetupWizardPlatform|SetupWizardActions|SetupWizardTest|AdminFormController

plugin-wp-gate-test: plugin-schema-codegen
	@mkdir -p $(PLUGIN_WP_DIR)/tests/bin $(PLUGIN_WP_PHPUNIT_TMPDIR)
	@if ! command -v phpunit >/dev/null 2>&1 && [ ! -f $(PLUGIN_WP_PHPUNIT_PHAR) ]; then \
		echo "Downloading PHPUnit phar..."; \
		curl -LsSf $(PLUGIN_WP_PHPUNIT_URL) -o $(PLUGIN_WP_PHPUNIT_PHAR); \
	fi
	TMPDIR="$(PLUGIN_WP_PHPUNIT_TMPDIR)" $(PLUGIN_WP_PHPUNIT) -c $(PLUGIN_WP_DIR)/tests/phpunit.xml.dist \
		--do-not-fail-on-warning --do-not-fail-on-deprecation \
		--filter '$(PLUGIN_WP_GATE_PHPUNIT_FILTER)'
	@rm -rf "$(PLUGIN_WP_PHPUNIT_TMPDIR)"

PLUGIN_WP_ENV_FILE := $(if $(wildcard $(CURDIR)/.env.production),$(CURDIR)/.env.production,$(CURDIR)/.env)

plugin-wp-zip: plugin-assets-build plugin-wp-verify-release-assets
	@test -n "$(PLUGIN_WP_VERSION)" || (echo "Could not detect ZIPPIO_VERSION from $(PLUGIN_WP_DIR)/zippio.php" && exit 1)
	@mkdir -p $(PLUGIN_WP_DIST_DIR)
	@rm -rf /tmp/zippio-release
	@mkdir -p /tmp/zippio-release/$(PLUGIN_WP_SLUG)
	rsync -a \
		--exclude 'tests' \
		--exclude '.phpunit.cache' \
		$(PLUGIN_WP_DIR)/ /tmp/zippio-release/$(PLUGIN_WP_SLUG)/
	@chmod +x scripts/inject-freemius-product-config.sh scripts/inject-proxy-product-config.sh
	./scripts/inject-freemius-product-config.sh "$(PLUGIN_WP_ENV_FILE)" \
		"/tmp/zippio-release/$(PLUGIN_WP_SLUG)/includes/freemius-product-config.php"
	./scripts/inject-proxy-product-config.sh "$(PLUGIN_WP_ENV_FILE)" \
		"/tmp/zippio-release/$(PLUGIN_WP_SLUG)/includes/proxy-product-config.php"
	cd /tmp/zippio-release && zip -qr "$(CURDIR)/$(PLUGIN_WP_DIST_DIR)/$(PLUGIN_WP_SLUG)-$(PLUGIN_WP_VERSION).zip" $(PLUGIN_WP_SLUG)/
	@rm -rf /tmp/zippio-release
	@echo "Created $(PLUGIN_WP_DIST_DIR)/$(PLUGIN_WP_SLUG)-$(PLUGIN_WP_VERSION).zip"

plugin-admin-init: plugin-admin-npm-install

plugin-admin-npm-install:
	docker run --rm -v ${PWD}/$(PLUGIN_PKG)/admin:/app -w /app alpine sh -c 'chown -R 1000:1000 node_modules 2>/dev/null || true'
	docker-compose run --rm plugin-admin-node-cli npm ci
	rm -rf $(PLUGIN_PKG)/admin/node_modules/.vite

plugin-admin-npm-upgrade:
	docker-compose run --rm plugin-admin-node-cli npm update

plugin-admin-npm-build:
	docker-compose run --rm \
		-v ./$(PLUGIN_WP_DIR):/wp \
		-e NODE_ENV=production \
		-e VITE_BUILD_OUT_DIR=/wp/assets/admin \
		plugin-admin-node-cli npm run build-only

plugin-zia-widget-npm-build:
	docker-compose run --rm \
		-v ./$(PLUGIN_WP_DIR):/wp \
		-e NODE_ENV=production \
		-e VITE_BUILD_OUT_DIR=../../wp/assets/zia-widget \
		plugin-admin-node-cli npm run build-zia-widget

THEME_ZIA_WIDGET_DIR := wordpress/wp-content/themes/zippio/assets/zia-widget

plugin-zia-widget-copy-theme: plugin-zia-widget-npm-build plugin-zia-widget-sync-theme

plugin-admin-npm-build-only:
	docker-compose run --rm plugin-admin-node-cli npm run build-only

plugin-admin-npm-test:
	docker-compose run --rm plugin-admin-node-cli npm run test

plugin-public-init: plugin-public-npm-install

plugin-public-npm-install:
	docker run --rm -v ${PWD}/$(PLUGIN_PKG)/public:/app -w /app alpine sh -c 'chown -R 1000:1000 node_modules 2>/dev/null || true'
	docker-compose run --rm plugin-public-node-cli npm ci
	rm -rf $(PLUGIN_PKG)/public/node_modules/.vite

plugin-public-npm-upgrade:
	docker-compose run --rm plugin-public-node-cli npm update

plugin-public-npm-build:
	docker-compose run --rm \
		-v ./$(PLUGIN_WP_DIR):/wp \
		-e NODE_ENV=production \
		-e VITE_BUILD_OUT_DIR=/wp/assets/public \
		plugin-public-node-cli npm run build-only

plugin-public-npm-build-only:
	docker-compose run --rm plugin-public-node-cli npm run build-only

plugin-public-npm-test:
	docker-compose run --rm plugin-public-node-cli npm run test

plugin-zia-widget-sync-theme:
	rsync -a --delete $(PLUGIN_WP_DIR)/assets/zia-widget/ $(THEME_ZIA_WIDGET_DIR)/

plugin-assets-build: plugin-schema-codegen plugin-admin-npm-build plugin-zia-widget-npm-build plugin-public-npm-build plugin-zia-widget-sync-theme

plugin-wp-verify-release-assets:
	@chmod +x scripts/verify-plugin-release-assets.sh
	./scripts/verify-plugin-release-assets.sh

PHPCS_DIR := tools/phpcs
PHPCS_BIN := $(PHPCS_DIR)/vendor/bin/phpcs

phpcs-install:
	@composer install --no-interaction --working-dir=$(PHPCS_DIR)

phpcs:
	@if [ ! -x "$(PHPCS_BIN)" ]; then $(MAKE) phpcs-install; fi
	$(PHPCS_BIN) --standard=phpcs.xml

eslint:
	npm --prefix $(PLUGIN_PKG)/admin run lint
	npm --prefix $(PLUGIN_PKG)/public run lint

eslint-docker:
	docker-compose run --rm plugin-admin-node-cli npm run lint
	docker-compose run --rm plugin-public-node-cli npm run lint

# Docker lint keeps `make ci` usable without host npm (same idea as proxy-zippio CI).
lint: phpcs eslint-docker plugin-wp-check-metadata

plugin-wp-check-metadata:
	@chmod +x scripts/check-plugin-release-metadata.sh
	./scripts/check-plugin-release-metadata.sh

# Separate compose project (zippio-compat). Does not stop the daily stack.
plugin-wp-compat:
	@chmod +x scripts/plugin-wp-compat.sh
	./scripts/plugin-wp-compat.sh all

plugin-wp-compat-cell:
	@test -n "$(CELL)" || (echo "Usage: make plugin-wp-compat-cell CELL=floor" && exit 1)
	@chmod +x scripts/plugin-wp-compat.sh
	./scripts/plugin-wp-compat.sh cell "$(CELL)"

plugin-wp-compat-down:
	@chmod +x scripts/plugin-wp-compat.sh
	./scripts/plugin-wp-compat.sh down

ci-gate: plugin-wp-check-metadata plugin-wp-gate-test

ci-gate-full: ci-gate eslint-docker plugin-admin-npm-test plugin-public-npm-test

ci: lint plugin-wp-test-ensure-assets plugin-admin-npm-test plugin-public-npm-test plugin-wp-test

wordpress-clear:
	@echo "Removing WordPress data volume (DB volume is preserved)..."
	-$(COMPOSE) $(COMPOSE_PHPMYADMIN_PROFILE) down --remove-orphans
	@for vol in $$(docker volume ls -q --filter label=com.docker.compose.project=$(COMPOSE_PROJECT_NAME) --filter label=com.docker.compose.volume=wordpress); do \
		echo "Removing volume $$vol..."; \
		docker volume rm -f $$vol || true; \
	done

wordpress-init: wordpress-install

wordpress-fix-permissions:
	./scripts/fix-bind-mount-permissions.sh

wordpress-install:
	./scripts/wait-for-wordpress.sh
	./scripts/wait-for-db.sh
	docker-compose run --rm --no-deps --user root wordpress-cli chown 1000:1000 /var/www/html -R
	./scripts/fix-bind-mount-permissions.sh
	docker-compose run --rm --no-deps -T -v ./wordpress/docker/development/wordpress-install.sh:/tmp/wordpress-install.sh wordpress-cli sh -c "sh /tmp/wordpress-install.sh"
