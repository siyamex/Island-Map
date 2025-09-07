-- Create database (uncomment if needed)
-- CREATE DATABASE maldives_map CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE maldives_map;

CREATE TABLE IF NOT EXISTS islands (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name_en VARCHAR(191) NOT NULL,
  name_dv VARCHAR(191) DEFAULT NULL,
  atoll VARCHAR(191) DEFAULT NULL,
  lat DECIMAL(10,7) DEFAULT NULL,
  lng DECIMAL(10,7) DEFAULT NULL,
  zoom TINYINT DEFAULT 12
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(64) NOT NULL UNIQUE,
  name_en VARCHAR(191) NOT NULL,
  name_dv VARCHAR(191) DEFAULT NULL,
  sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS places (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name_en VARCHAR(191) NOT NULL,
  name_dv VARCHAR(191) DEFAULT NULL,
  category_id INT NOT NULL,
  island_id INT NOT NULL,
  lat DECIMAL(10,7) NOT NULL,
  lng DECIMAL(10,7) NOT NULL,
  address VARCHAR(255) DEFAULT NULL,
  phone VARCHAR(64) DEFAULT NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_place_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_place_island FOREIGN KEY (island_id) REFERENCES islands(id) ON DELETE CASCADE,
  INDEX idx_places_cat (category_id),
  INDEX idx_places_island (island_id),
  INDEX idx_places_name_en (name_en),
  INDEX idx_places_name_dv (name_dv)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- New: index islands.atoll for faster filtering by atoll
ALTER TABLE islands
  ADD INDEX idx_islands_atoll (atoll);

-- New: generic app settings storage (for Telegram bot, etc.)
CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(190) PRIMARY KEY,
  v TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categories (slug, name_en, name_dv, sort_order) VALUES
  ('house', 'House', 'ހައްގު', 1),
  ('guesthouse', 'Guesthouse', 'ގެސްޓްހާއުސް', 2),
  ('government_office', 'Government Office', 'ސަރުކާރީ އޮފީސް', 3),
  ('restaurant', 'Restaurant', 'ރެސްޓޯރެންޓް', 4)
ON DUPLICATE KEY UPDATE name_en=VALUES(name_en), name_dv=VALUES(name_dv), sort_order=VALUES(sort_order);

-- Example islands (add more in admin)
INSERT INTO islands (name_en, name_dv, atoll, lat, lng, zoom) VALUES
  ('Male', 'މާލެ', 'K', 4.175278, 73.508889, 14)
ON DUPLICATE KEY UPDATE name_dv=VALUES(name_dv), atoll=VALUES(atoll), lat=VALUES(lat), lng=VALUES(lng), zoom=VALUES(zoom);

-- Add more sample islands for testing
INSERT INTO islands (name_en, name_dv, atoll, lat, lng, zoom) VALUES
  ('Male', 'މާލެ', 'K', 4.175278, 73.508889, 14),
  ('Hulhumale', 'ހުޅުމާލެ', 'K', 4.218611, 73.526111, 14),
  ('Vilimale', 'ވިލިމާލެ', 'K', 4.166667, 73.500000, 14),
  ('Thulusdhoo', 'ތުލުސްދޫ', 'K', 4.450000, 73.533333, 13),
  ('Maafushi', 'މާފުށި', 'K', 3.916667, 73.425000, 13)
ON DUPLICATE KEY UPDATE name_dv=VALUES(name_dv), atoll=VALUES(atoll), lat=VALUES(lat), lng=VALUES(lng), zoom=VALUES(zoom);

-- Add sample places for each category
INSERT INTO places (name_en, name_dv, category_id, island_id, lat, lng, address, phone, description)
SELECT 'Sample House', 'ސާމްޕަލް ހައްގު', c.id, i.id, 4.1755, 73.5090, 'Main St', '0000000', 'Example house'
FROM categories c, islands i
WHERE c.slug='house' AND i.name_en='Male'
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT INTO places (name_en, name_dv, category_id, island_id, lat, lng, address, phone, description)
SELECT 'Sample Guesthouse', 'ސާމްޕަލް ގެސްޓްހާއުސް', c.id, i.id, 4.1760, 73.5095, 'Beach Road', '1111111', 'Example guesthouse'
FROM categories c, islands i
WHERE c.slug='guesthouse' AND i.name_en='Male'
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT INTO places (name_en, name_dv, category_id, island_id, lat, lng, address, phone, description)
SELECT 'Sample Government Office', 'ސާމްޕަލް ސަރުކާރީ އޮފީސް', c.id, i.id, 4.1765, 73.5100, 'Government Center', '2222222', 'Example government office'
FROM categories c, islands i
WHERE c.slug='government_office' AND i.name_en='Male'
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT INTO places (name_en, name_dv, category_id, island_id, lat, lng, address, phone, description)
SELECT 'Sample Restaurant', 'ސާމްޕަލް ރެސްޓޯރެންޓް', c.id, i.id, 4.1770, 73.5105, 'Food Street', '3333333', 'Example restaurant'
FROM categories c, islands i
WHERE c.slug='restaurant' AND i.name_en='Male'
ON DUPLICATE KEY UPDATE description=VALUES(description);
