# Production DB Swap & Refresh Guide

Run these commands whenever you download/swap a live `db.sqlite` from production into your local workspace before uploading it back to the live server.

## 1. Back Up the Live Database First
```pwsh
Copy-Item database\db.sqlite database\db.sqlite.bak
```

## 2. Run Idempotent Migrations
Applies any missing tables (`api_tokens`, `jwt_blacklist`), hashes legacy seed passwords, and creates performance indexes (`14_add_performance_indexes.php`) without wiping existing user data:
```pwsh
php konsole migrate
```

## 3. Verify Integrity & Flush SQLite WAL Before Upload
SQLite in WAL mode may store recent writes in `db.sqlite-wal` / `db.sqlite-shm`. Always checkpoint and verify integrity so **all data is flushed into the single `database/db.sqlite` file** before uploading via FTP/SFTP:
```pwsh
php -r "
\$pdo = new PDO('sqlite:database/db.sqlite');
echo 'Integrity: ' . \$pdo->query('PRAGMA integrity_check')->fetchColumn() . PHP_EOL;
\$pdo->exec('PRAGMA wal_checkpoint(TRUNCATE);');
\$pdo->exec('VACUUM;');
echo 'WAL checkpointed and vacuumed.' . PHP_EOL;
"
```
> Only upload `database/db.sqlite` (do **not** upload stale `.sqlite-wal` or `.sqlite-shm` files).

## 4. Clear Local Cache Before Deploying
Delete the local SQLite cache file so production generates a fresh cache:
```pwsh
Remove-Item -Force -ErrorAction SilentlyContinue storage\cache\cache.sqlite, storage\cache\cache.sqlite-wal, storage\cache\cache.sqlite-shm
```

## 5. Build Production Assets
```pwsh
esbuild lib/js/*.js --bundle --minify --outdir=public/assets/js
php konsole tailwind:build
```

## 6. Production `.env` Checklist
Before going live, verify on the production server:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_VERSION` bumped (busts browser CSS/JS caches via `asset_version()`)
- `CACHE_DRIVER=sqlite_cache`
- `SQLITE_CACHE_PATH=storage/cache/cache.sqlite`
- `CORS_ALLOWED_ORIGINS` set to your real production domain(s)

