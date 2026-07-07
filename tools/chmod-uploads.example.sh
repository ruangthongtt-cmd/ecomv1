#!/usr/bin/env bash
# Example: set group-writable dirs for Apache/Nginx + web user.
# Adjust USER:GROUP (e.g. www-data:www-data) and paths. Run from project root.
# See DEPLOYMENT.md

set -e
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
W="${W_USER:-www-data}:${W_GROUP:-www-data}"

dirs=(
  "assets/uploads"
  "assets/uploads/site"
  "assets/uploads/products"
  "assets/uploads/banners"
  "assets/uploads/posts"
  "assets/uploads/store_locations"
  "assets/uploads/posts/editor"
  "assets/uploads/erp_products"
)

for d in "${dirs[@]}"; do
  p="$ROOT/$d"
  if [[ -d "$p" ]]; then
    echo "chmod g+ws $p"
    chmod g+ws "$p" 2>/dev/null || chmod 775 "$p"
    chown -R "$W" "$p" 2>/dev/null || true
  else
    mkdir -p "$p"
    chmod 775 "$p"
  fi
done

echo "Done. Ensure the web server user can write assets/uploads/**"
