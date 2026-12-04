#!/usr/bin/env bash
set -Eeuo pipefail

# Run from this site's repository (FlashPanel > backend > Commands).
cd "$(git rev-parse --show-toplevel)"
test -f artisan || { echo 'Sai thư mục: cần repo backend chứa artisan.' >&2; exit 1; }
branch="${1:-main}"
test "$(git branch --show-current)" = "$branch" || { echo 'Nhánh hiện tại không khớp.' >&2; exit 1; }
git diff --quiet && git diff --cached --quiet || { echo 'Có thay đổi chưa commit trên server.' >&2; exit 1; }
git pull --ff-only origin "$branch"

php artisan down --retry=60
trap 'php artisan up' EXIT
# Back up before migrations and refresh; failure stops this script.
php scripts/backup-cinema.php
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php artisan optimize:clear
php artisan migrate --force
php artisan cinema:refresh --from=2026-11-02 --to=2027-02-20 --dry-run
php artisan cinema:refresh --from=2026-11-02 --to=2027-02-20
php artisan cinema:sync-status
php artisan config:cache
php artisan queue:restart
php artisan up
trap - EXIT
curl --fail --silent --show-error --output /dev/null https://becinemadtu.deloydz.io.vn/up
echo 'Backend đã cập nhật; kiểm tra kết quả số phim/suất/vé ở bảng phía trên.'
