#!/usr/bin/env bash
source "$(dirname "$0")/../../support/scaffold.sh"
base_app laravel-13
make_modules Billing
overlay files
finish
