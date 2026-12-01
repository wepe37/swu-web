-- FarmNotes 로컬 시연용 예시 데이터
-- farmnotes.sql을 먼저 가져온 뒤 이 파일을 실행합니다.
-- 시연 계정 farmnotes_demo / FarmNotesDemo2026!
-- 이미 같은 이름의 계정이 있으면 이 스크립트는 그 계정에 데이터를 넣지 않습니다.
USE farmnotes;
START TRANSACTION;

INSERT INTO member (username, password_hash)
SELECT 'farmnotes_demo', '$2y$10$JerzLDPpU6FJrOJZDlOEpuv5NrLs0LIHMhN.8PRbxM9L0fjyZwe8y'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM member WHERE username = 'farmnotes_demo');
SET @demo_member = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO crop (member_id, crop_name)
SELECT @demo_member, '사과' FROM DUAL WHERE @demo_member IS NOT NULL;
SET @demo_apple = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO crop (member_id, crop_name)
SELECT @demo_member, '상추' FROM DUAL WHERE @demo_member IS NOT NULL;
SET @demo_lettuce = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

-- 작물별 환경 기록 5건씩
INSERT INTO farm_data (crop_id, measured_at, temperature, humidity, soil_moisture)
SELECT sample.crop_id, sample.measured_at, sample.temperature, sample.humidity, sample.soil
FROM (
    SELECT @demo_apple AS crop_id, '2026-11-27 08:00:00' AS measured_at, 22.2 AS temperature, 70 AS humidity, 48 AS soil
    UNION ALL SELECT @demo_apple, '2026-11-28 08:00:00', 22.8, 66, 46
    UNION ALL SELECT @demo_apple, '2026-11-29 08:00:00', 23.1, 64, 43
    UNION ALL SELECT @demo_apple, '2026-11-30 08:00:00', 21.8, 71, 49
    UNION ALL SELECT @demo_apple, '2026-12-01 08:00:00', 23.4, 65, 44
    UNION ALL SELECT @demo_lettuce, '2026-11-27 09:00:00', 18.7, 74, 53
    UNION ALL SELECT @demo_lettuce, '2026-11-28 09:00:00', 19, 72, 52
    UNION ALL SELECT @demo_lettuce, '2026-11-29 09:00:00', 19.5, 71, 50
    UNION ALL SELECT @demo_lettuce, '2026-11-30 09:00:00', 18.9, 76, 55
    UNION ALL SELECT @demo_lettuce, '2026-12-01 09:00:00', 19.8, 73, 52
) AS sample
WHERE sample.crop_id IS NOT NULL;

-- 즐겨찾기부터 출고까지 이어지는 데이터
INSERT INTO favorite (member_id, crop_id)
SELECT @demo_member, @demo_apple FROM DUAL WHERE @demo_apple IS NOT NULL;

INSERT INTO harvest (crop_id, harvested_on, regular_kg, imperfect_kg, sort_note)
SELECT @demo_apple, '2026-12-01', 20, 5, '크기가 작은 사과를 따로 선별'
FROM DUAL WHERE @demo_apple IS NOT NULL;
SET @demo_harvest = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO buyer (member_id, buyer_name, buyer_note)
SELECT @demo_member, '동네 마트', '오전 10시 전 납품'
FROM DUAL WHERE @demo_member IS NOT NULL;
SET @demo_buyer = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO shipment (harvest_id, buyer_id, grade, quantity_kg, shipped_on)
SELECT @demo_harvest, @demo_buyer, 'regular', 6, '2026-12-01'
FROM DUAL WHERE @demo_harvest IS NOT NULL AND @demo_buyer IS NOT NULL;

COMMIT;
