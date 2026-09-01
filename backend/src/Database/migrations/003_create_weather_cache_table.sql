CREATE TABLE weather_cache (
    cache_key TEXT PRIMARY KEY,
    payload TEXT NOT NULL,
    expires_at DATETIME NOT NULL
)