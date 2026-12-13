#!/usr/bin/env bash
# Helpers for a case's place-files.sh. The scaffold runs in the run's empty workspace,
# outside the agent's sandbox, with 120 seconds and no network cache.
#
#   source "$(dirname "$0")/../../support/scaffold.sh"
#   base_app laravel-13          # copy a base app built by support/prepare.sh
#   make_modules Billing Blog    # module:make with the installed package
#   overlay files                # copy a folder of the case over the app
#   artisan migrate --force      # any artisan command
#   finish                       # rebuild the autoloader and commit the fixture
#
# Modules come from the installed package's own module:make, so the fixtures follow its
# current stubs. A case keeps only the files it writes by hand.
set -euo pipefail

CASE_DIR="$(cd "$(dirname "$0")" && pwd)"
SUPPORT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

base_app() {
  local base="$SUPPORT_DIR/../.cache/${1:-laravel-13}"
  if [[ ! -d "$base" ]]; then
    echo "Base app $base is missing. Run plugins/laravel-modules/evals/support/prepare.sh first." >&2
    exit 1
  fi
  cp -R "$base/." .
}

make_modules() {
  php artisan module:make "$@" --no-interaction > /dev/null
}

overlay() {
  cp -R "$CASE_DIR/${1:?folder of the case required}/." .
}

artisan() {
  php artisan "$@" --no-interaction > /dev/null
}

finish() {
  composer dump-autoload --quiet --no-interaction --no-scripts
  git add -A
  git -c user.name=evals -c user.email=evals@example.invalid commit --quiet --allow-empty -m "Fixture"
}
