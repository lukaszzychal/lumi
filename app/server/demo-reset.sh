#!/usr/bin/env bash
# Nightly, right after the A2 reset (which restores the shared golden state, A4 tables included): moves the demo
# client's visits and the salon history to dates relative to today and clears rate-limit counters.
. "$(dirname "$0")/common.sh"
wp transient delete --all > /dev/null
wp lumi-client demo-data
check_app /logowanie
echo "reset OK"
