#!/usr/bin/env bash
# Build the Laravel apps that the eval cases start from, once, outside the eval sandbox.
#
# A scaffold script has 120 seconds, an empty home folder and no network cache, which is
# too little to run composer create-project. So this script builds each base app here,
# and each case's place-files.sh copies one into the run's workspace.
#
# Usage: plugins/laravel-modules/evals/support/prepare.sh [--force]
#
# The apps install nwidart/laravel-modules from Packagist, as a user would, not from this
# checkout: the evals test the skills against the released package.
set -euo pipefail

SUPPORT="$(cd "$(dirname "$0")" && pwd)"
CACHE="$SUPPORT/../.cache"
FORCE="${1:-}"

build() {
  local name="$1" laravel="$2" modules="$3"
  local app="$CACHE/$name"

  if [[ -d "$app" && "$FORCE" != "--force" ]]; then
    echo "$name: present, skipped (pass --force to rebuild)"
    return
  fi

  rm -rf "$app"
  mkdir -p "$CACHE"
  composer create-project laravel/laravel "$app" "$laravel" --no-interaction --prefer-dist --quiet

  cd "$app"
  composer config allow-plugins.wikimedia/composer-merge-plugin true
  composer config --json extra.merge-plugin '{"include": ["Modules/*/composer.json"]}'
  composer require "nwidart/laravel-modules:$modules" --no-interaction --quiet
  php artisan vendor:publish --provider="Nwidart\Modules\LaravelModulesServiceProvider" --tag=config --no-interaction --quiet
  php artisan migrate --force --no-interaction --quiet

  # The skeleton's agent files tell agents to install Laravel Boost. They are not part of
  # any case and would steer every run, so the base app leaves them out.
  rm -f AGENTS.md CLAUDE.md

  git init --quiet
  git add -A
  git -c user.name=evals -c user.email=evals@example.invalid commit --quiet -m "Base app"
  echo "$name: built ($(composer show nwidart/laravel-modules --format=json | php -r 'echo json_decode(stream_get_contents(STDIN))->versions[0];'))"
}

build laravel-13 "^13.0" "^13.0"
