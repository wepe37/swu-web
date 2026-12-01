-- 농장노트 설치용 테이블
CREATE DATABASE IF NOT EXISTS farmnotes DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE farmnotes;

-- 회원과 회원별 작물
CREATE TABLE IF NOT EXISTS member (
    member_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS crop (
    crop_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    crop_name VARCHAR(40) NOT NULL,
    UNIQUE (member_id, crop_name),
    FOREIGN KEY (member_id) REFERENCES member(member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 환경 기록과 즐겨찾기
CREATE TABLE IF NOT EXISTS farm_data (
    record_id INT AUTO_INCREMENT PRIMARY KEY,
    crop_id INT NOT NULL,
    measured_at DATETIME NOT NULL,
    temperature DECIMAL(5, 2) NOT NULL,
    humidity DECIMAL(5, 2) NOT NULL,
    soil_moisture DECIMAL(5, 2) NOT NULL,
    FOREIGN KEY (crop_id) REFERENCES crop(crop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS favorite (
    member_id INT NOT NULL,
    crop_id INT NOT NULL,
    PRIMARY KEY (member_id, crop_id),
    FOREIGN KEY (member_id) REFERENCES member(member_id),
    FOREIGN KEY (crop_id) REFERENCES crop(crop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 수확·선별과 판매처 관리
CREATE TABLE IF NOT EXISTS harvest (
    harvest_id INT AUTO_INCREMENT PRIMARY KEY,
    crop_id INT NOT NULL,
    harvested_on DATE NOT NULL,
    regular_kg DECIMAL(8, 2) NOT NULL DEFAULT 0,
    imperfect_kg DECIMAL(8, 2) NOT NULL DEFAULT 0,
    sort_note VARCHAR(150),
    FOREIGN KEY (crop_id) REFERENCES crop(crop_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS buyer (
    buyer_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    buyer_name VARCHAR(80) NOT NULL,
    buyer_note VARCHAR(150),
    UNIQUE (member_id, buyer_name),
    FOREIGN KEY (member_id) REFERENCES member(member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 어느 수확분에서 어느 판매처로 보냈는지 기록
CREATE TABLE IF NOT EXISTS shipment (
    shipment_id INT AUTO_INCREMENT PRIMARY KEY,
    harvest_id INT NOT NULL,
    buyer_id INT NOT NULL,
    grade ENUM('regular', 'imperfect') NOT NULL,
    quantity_kg DECIMAL(8, 2) NOT NULL,
    shipped_on DATE NOT NULL,
    INDEX shipment_harvest_grade (harvest_id, grade),
    FOREIGN KEY (harvest_id) REFERENCES harvest(harvest_id),
    FOREIGN KEY (buyer_id) REFERENCES buyer(buyer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
