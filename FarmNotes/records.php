<?php
// 로그인한 회원만 환경 기록 목록 보기
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 내 작물과 각 작물의 환경 기록 조회
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "SELECT c.crop_id, c.crop_name, f.record_id, f.measured_at,
               f.temperature, f.humidity, f.soil_moisture
        FROM crop AS c
        LEFT JOIN farm_data AS f ON c.crop_id = f.crop_id
        WHERE c.member_id = ?
        ORDER BY c.crop_id";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $memberId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cropId, $cropName, $recordId,
                       $measuredAt, $temperature, $humidity, $soilMoisture);

// 작물 버튼에 쓸 목록과 표에 쓸 기록을 각각 모으기
$crops = [];
$records = [];

while (mysqli_stmt_fetch($stmt)) {
    $crops[$cropId] = $cropName;

    if ($recordId !== null) {
        $records[] = [
            "id" => $recordId,
            "cropId" => $cropId,
            "crop" => $cropName,
            "measuredAt" => $measuredAt,
            "temperature" => $temperature,
            "humidity" => $humidity,
            "soil" => $soilMoisture
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>환경 기록 | 농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/records.css">
    <script id="record-data" type="application/json">
    <?php echo json_encode(["crops" => $crops, "records" => $records], JSON_HEX_TAG); ?>
    </script>
    <script src="js/records.js?v=5" defer></script>
</head>
<body class="records-page" id="top">
    <?php $activePage = "records.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main class="container records-main">
        <!-- 페이지 제목과 기록 등록 버튼 -->
        <div class="records-heading">
            <div>
                <h1 class="heading-with-icon"><span class="heading-icon" aria-hidden="true">📋</span>환경 기록</h1>
                <p>작물별 온도, 공기 습도, 토양 수분을 확인하세요.</p>
            </div>
            <a class="button" href="record-form.php"><span aria-hidden="true">+</span> 기록 등록</a>
        </div>

        <!-- 작물명과 측정 기간으로 기록 검색 -->
        <form class="record-search" id="record-search" action="records.php" method="get">
            <!-- 작물 버튼으로 목록 바로 좁히기 -->
            <fieldset class="record-crop-filter" id="record-crop-filter">
                <legend>작물</legend>
                <input type="hidden" id="search-crop" name="crop_id" value="">
                <div class="crop-filter-buttons">
                    <button type="button" data-crop-id="" aria-pressed="true">전체</button>
                </div>
            </fieldset>

            <fieldset class="date-filter">
                <legend>측정 날짜</legend>
                <div class="date-inputs">
                    <input type="date" id="start-date" name="start_date" aria-label="측정 시작 날짜">
                    <span aria-hidden="true">~</span>
                    <input type="date" id="end-date" name="end_date" aria-label="측정 종료 날짜">
                </div>
            </fieldset>

            <div class="search-buttons">
                <button class="button" type="submit">검색</button>
                <button class="button button-light" type="reset">초기화</button>
            </div>
        </form>

        <!-- 최근 환경 기록 목록 -->
        <section aria-labelledby="records-title">
            <div class="section-header">
                <h2 id="records-title">기록 목록</h2>
                <div class="record-list-tools">
                    <p id="record-count" role="status">기록 0건</p>
                    <!-- 목록 정렬 선택 -->
                    <div class="record-field record-sort">
                        <label for="record-sort">정렬</label>
                        <select id="record-sort" name="sort" form="record-search">
                            <option value="newest">최신순</option>
                            <option value="oldest">오래된순</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="table-wrap" role="region" aria-label="환경 기록 표" tabindex="0">
                <table class="record-table">
                    <thead>
                        <tr>
                            <th scope="col">작물명</th>
                            <th scope="col">측정 일시</th>
                            <th scope="col">재배지 온도 (°C)</th>
                            <th scope="col">공기 습도 (%)</th>
                            <th scope="col">토양 수분 (%)</th>
                            <th scope="col">관리</th>
                        </tr>
                    </thead>
                    <tbody id="record-list">
                        <!-- 등록한 환경 기록은 records.js에서 표로 표시합니다. -->
                    </tbody>
                </table>
            </div>
            <p id="list-message" class="record-message" role="status"></p>
        </section>
    </main>

    <!-- 바닥글과 맨 위로 이동 버튼 -->
    <?php include __DIR__ . "/includes/site-footer.php"; ?>
    <a class="back-to-top" href="#top" aria-label="맨 위로 이동"><span aria-hidden="true">↑</span></a>
</body>
</html>
