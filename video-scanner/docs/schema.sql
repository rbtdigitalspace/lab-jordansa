-- Tablas OPCIONALES para guardar el historial de escaneos (la v2 aún no las usa).
-- Reemplaza p00X por el código del piloto, según la nomenclatura del hub.

CREATE TABLE p00X_scans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source_url TEXT NOT NULL,
    domain VARCHAR(255) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'completed',
    http_code SMALLINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE p00X_videos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scan_id INT UNSIGNED NOT NULL,
    title VARCHAR(500) NULL,
    video_url TEXT NOT NULL,
    thumbnail_url TEXT NULL,
    kind VARCHAR(20) NULL,
    source_type VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_p00X_videos_scan
        FOREIGN KEY (scan_id) REFERENCES p00X_scans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
