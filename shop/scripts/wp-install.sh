#!/usr/bin/env bash
# Installs the local shop (WP-CLI). Idempotent: a second run only refreshes settings.
# Local test values only. Plugin versions are pinned (ADR 0002, 0004).
set -euo pipefail
cd "$(dirname "$0")/.."
WP_PORT="${WP_PORT:-8081}"
SITE_URL="${SITE_URL:-http://localhost:${WP_PORT}}"
ADMIN_USER="${WP_ADMIN_USER:-lumi_admin}"
ADMIN_PASS="${WP_ADMIN_PASSWORD:-lumi-admin-local-only}"
WOOCOMMERCE_VERSION="11.3.1"
STRIPE_GATEWAY_VERSION="11.2.0"
wp() { docker compose run --rm -T wpcli "$@" < /dev/null; }

echo "Waiting for WordPress files in the volume..."
for _ in $(seq 1 60); do
  if docker compose exec -T wordpress test -f /var/www/html/wp-includes/version.php 2>/dev/null; then break; fi
  sleep 2
done

if ! wp core is-installed 2>/dev/null; then
  wp core install --url="${SITE_URL}" --title="Studio Lumi" \
    --admin_user="${ADMIN_USER}" --admin_password="${ADMIN_PASS}" --admin_email="admin@lumi.example" --skip-email
fi
wp language core install pl_PL --activate || echo "WARNING: pl_PL translation not downloaded (English stays)."
wp option update timezone_string "Europe/Warsaw"
wp option update blog_public 0                      # demo: noindex
wp option update blogdescription "Salon fryzjerski w Warszawie (demo)"
wp rewrite structure '/porady/%postname%/' --hard
wp post delete 1 2 3 --force 2>/dev/null || true
wp plugin delete hello akismet 2>/dev/null || true

# Pinned versions; --force keeps the version even if a newer one is installed.
wp plugin install woocommerce --version="${WOOCOMMERCE_VERSION}" --force
wp plugin install woocommerce-gateway-stripe --version="${STRIPE_GATEWAY_VERSION}" --force
wp language plugin install woocommerce pl_PL || true
wp language plugin install woocommerce-gateway-stripe pl_PL || true
wp theme activate lumi-shop
wp plugin activate lumi-booking woocommerce woocommerce-gateway-stripe lumi-shop
wp lumi seed

# Shop settings: Poland, PLN, gross prices without separate VAT lines (demo), guest checkout only.
wp option update woocommerce_default_country "PL:MZ"
wp option update woocommerce_currency PLN
wp option update woocommerce_currency_pos right_space
wp option update woocommerce_price_thousand_sep " "
wp option update woocommerce_price_decimal_sep ","
wp option update woocommerce_price_num_decimals 2
wp option update woocommerce_calc_taxes no
wp option update woocommerce_allowed_countries specific
wp option update woocommerce_specific_allowed_countries '["PL"]' --format=json
wp option update woocommerce_ship_to_countries ""
wp option update woocommerce_enable_guest_checkout yes
wp option update woocommerce_enable_checkout_login_reminder no
wp option update woocommerce_enable_signup_and_login_from_checkout no
wp option update woocommerce_enable_myaccount_registration no
wp option update woocommerce_enable_coupons yes
wp option update woocommerce_allow_tracking no
wp option update woocommerce_show_marketplace_suggestions no
wp option update woocommerce_coming_soon no
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
# The demo promises no cookies and no analytics: no visit-source tracking (sourcebuster cookies) and no reviews form.
wp option update woocommerce_feature_order_attribution_enabled no
wp option update woocommerce_enable_reviews no

# Brand colours in e-mails.
wp option update woocommerce_email_from_name "Studio Lumi (demo)"
wp option update woocommerce_email_from_address "sklep@lumi.example"
wp option update woocommerce_email_base_color "#9E4F2A"
wp option update woocommerce_email_background_color "#FFF8F6"
wp option update woocommerce_email_body_background_color "#FFFFFF"
wp option update woocommerce_email_text_color "#271811"
wp option update woocommerce_email_header_image ""
# The default closing line is "Thanks for using {site_url}!", which reads "localhost" locally.
wp eval '
  foreach (["customer_on_hold_order", "customer_processing_order", "customer_completed_order", "customer_refunded_order", "customer_note"] as $id) {
    $s = get_option("woocommerce_{$id}_settings", []);
    $s = is_array($s) ? $s : [];
    $s["additional_content"] = "Pytania o zamówienie? Odpisz na tę wiadomość albo zapytaj przy następnej wizycie.";
    update_option("woocommerce_{$id}_settings", $s);
  }
'

# Pages with Polish addresses (customer-facing URLs stay in the product language).
for pair in "shop:sklep:Sklep" "cart:koszyk:Koszyk" "checkout:zamowienie:Zamówienie"; do
  IFS=: read -r key slug title <<< "${pair}"
  id="$(wp option get "woocommerce_${key}_page_id" 2>/dev/null || true)"
  if [ -n "${id}" ] && [ "${id}" != "0" ]; then
    # Direct update: WooCommerce pins a block template that `wp post update` rejects as an unknown page template.
    wp eval "global \$wpdb; \$wpdb->update(\$wpdb->posts, ['post_name' => '${slug}', 'post_title' => '${title}'], ['ID' => ${id}]); clean_post_cache(${id});"
  fi
done

# Delivery: parcel locker, courier and pickup in the salon. Prices come from lumi-shop (DeliveryPrice), not from these settings.
zone="$(wp eval 'foreach (WC_Shipping_Zones::get_zones() as $z) { if ($z["zone_name"] === "Polska") { echo $z["id"]; } }')"
if [ -z "${zone}" ]; then
  wp eval '
    $z = new WC_Shipping_Zone(); $z->set_zone_name("Polska"); $z->add_location("PL", "country"); $z->save();
    $courier = $z->add_shipping_method("flat_rate");
    update_option("woocommerce_flat_rate_{$courier}_settings", ["title" => "Kurier", "cost" => "16.99", "tax_status" => "none"]);
    $pickup = $z->add_shipping_method("local_pickup");
    update_option("woocommerce_local_pickup_{$pickup}_settings", ["title" => "Odbiór w salonie", "cost" => "0", "tax_status" => "none"]);
  '
fi
# Parcel locker first in the list (added to zones created before slice 2 as well).
wp eval '
  foreach (WC_Shipping_Zones::get_zones() as $data) {
    if ($data["zone_name"] !== "Polska") { continue; }
    $zone = new WC_Shipping_Zone($data["id"]);
    $ids = array_map(static fn ($m) => $m->id, $zone->get_shipping_methods());
    if (!in_array("lumi_parcel_locker", $ids, true)) { $zone->add_shipping_method("lumi_parcel_locker"); }
    global $wpdb;
    foreach ($zone->get_shipping_methods() as $instance => $method) {
      $order = ["lumi_parcel_locker" => 1, "flat_rate" => 2, "local_pickup" => 3][$method->id] ?? 9;
      $wpdb->update("{$wpdb->prefix}woocommerce_shipping_zone_methods", ["method_order" => $order], ["instance_id" => $instance]);
    }
    WC_Cache_Helper::get_transient_version("shipping", true);
  }
'

# Stripe: test mode and the payment methods shown at checkout. Keys are never stored here (lumi-shop reads them from .env).
wp eval '
  $s = get_option("woocommerce_stripe_settings", []);
  $s = is_array($s) ? $s : [];
  $s["enabled"] = "yes";
  $s["testmode"] = "yes";
  $s["title"] = "Karta";
  $s["upe_checkout_experience_enabled"] = "yes";
  $s["upe_checkout_experience_accepted_payments"] = ["card", "blik"]; // lumi-shop enforces the same at runtime (Payments)
  $s["pmc_enabled"] = "no";
  // No express buttons (Apple/Google Pay) on product and cart pages: they load Stripe and React on every product.
  $s["express_checkout"] = "no";
  $s["express_checkout_button_locations"] = [];
  update_option("woocommerce_stripe_settings", $s);
'

wp lumi-shop seed
wp lumi demo-user  # public demo account (password in docs, data reset nightly)
# Local http only: the gateway warns about the missing SSL certificate on every admin page. On a server with HTTPS
# the warning never shows, and it should stay visible there if the certificate ever breaks.
case "${SITE_URL}" in http://localhost*|http://127.0.0.1*) wp option update wc_stripe_show_ssl_notice no ;; esac
# Settings above change shipping zones and options that WooCommerce caches; start without stale caches.
wp transient delete --all
wp rewrite flush --hard
echo "Ready: ${SITE_URL}/sklep/  admin: ${SITE_URL}/wp-admin  (user: ${ADMIN_USER})"
echo "Mail: http://localhost:${MAIL_UI_PORT:-8026}"
