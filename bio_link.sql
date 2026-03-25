-- ============================================================
-- Bio Link Feature — إضافة جداول Bio Link
-- ============================================================

-- Table: bio_links — واحد لكل عميل
CREATE TABLE IF NOT EXISTS bio_links (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    client_id       INT NOT NULL UNIQUE,

    -- Profile
    display_name    VARCHAR(255) DEFAULT NULL,
    bio_text        TEXT DEFAULT NULL,
    photo_url       TEXT DEFAULT NULL,

    -- Design — Theme
    theme           VARCHAR(30) DEFAULT 'dark',
    bg_color        VARCHAR(10) DEFAULT '#0f172a',
    bg_gradient     VARCHAR(200) DEFAULT NULL,
    text_color      VARCHAR(10) DEFAULT '#ffffff',

    -- Design — Buttons
    btn_color       VARCHAR(10) DEFAULT '#6366f1',
    btn_text_color  VARCHAR(10) DEFAULT '#ffffff',
    btn_radius      INT DEFAULT 14,
    btn_style       ENUM('filled','outline','soft') DEFAULT 'filled',

    -- Design — Typography
    font_family     VARCHAR(60) DEFAULT 'Tajawal',
    font_size       INT DEFAULT 16,

    is_active       TINYINT(1) DEFAULT 1,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: bio_buttons — أزرار متعددة لكل Bio
CREATE TABLE IF NOT EXISTS bio_buttons (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    bio_id      INT NOT NULL,
    btn_type    VARCHAR(30) DEFAULT 'custom',
    label       VARCHAR(150) NOT NULL,
    value       TEXT NOT NULL,
    icon        VARCHAR(10) DEFAULT '🔗',
    sort_order  INT DEFAULT 0,
    is_active   TINYINT(1) DEFAULT 1,
    FOREIGN KEY (bio_id) REFERENCES bio_links(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- UPGRADE: إضافة عمود صورة الغلاف (cover_photo_url)
-- شغّل هذا السطر مرة واحدة فقط على قاعدة البيانات الموجودة
-- ============================================================
ALTER TABLE bio_links
  ADD COLUMN IF NOT EXISTS cover_photo_url TEXT DEFAULT NULL;
