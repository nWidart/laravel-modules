#!/usr/bin/env bash
source "$(dirname "$0")/../../support/scaffold.sh"
base_app laravel-13
make_modules Billing Orders Shipping
overlay ../fixes-cross-module-model-access/files
overlay files
artisan migrate --force
finish
