<?php
// 로그인한 회원만 즐겨찾기 화면 보기
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 내 작물 중 즐겨찾기에 아직 없는 작물 조회
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "SELECT c.crop_id, c.crop_name
        FROM crop AS c
        LEFT JOIN favorite AS f ON c.crop_id = f.crop_id
                               AND c.member_id = f.member_id
        WHERE c.member_id = ? AND f.crop_id IS NULL
        ORDER BY c.crop_id";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $memberId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cropId, $cropName);

$crops = [];
while (mysqli_stmt_fetch($stmt)) {
    $crops[] = ["id" => $cropId, "name" => $cropName];
}


// 내 즐겨찾기 작물과 환경 기록을 최신순으로 조회
$favoriteSql = "SELECT c.crop_id, c.crop_name, d.measured_at,
                       d.temperature, d.humidity, d.soil_moisture
                FROM favorite AS f
                JOIN crop AS c ON c.crop_id = f.crop_id
                               AND c.member_id = f.member_id
                LEFT JOIN farm_data AS d ON d.crop_id = c.crop_id
                WHERE f.member_id = ?
                ORDER BY c.crop_id, d.measured_at DESC, d.record_id DESC";

$favoriteStmt = mysqli_prepare($conn, $favoriteSql);
mysqli_stmt_bind_param($favoriteStmt, "i", $memberId);
mysqli_stmt_execute($favoriteStmt);
mysqli_stmt_bind_result($favoriteStmt, $favoriteId, $favoriteName,
                       $measuredAt, $temperature, $humidity, $soilMoisture);

// 작물별로 묶고, 최근 기록은 최대 세 건만 담기
$favoriteCrops = [];

while (mysqli_stmt_fetch($favoriteStmt)) {
    if (!isset($favoriteCrops[$favoriteId])) {
        $favoriteCrops[$favoriteId] = [
            "id" => $favoriteId,
            "name" => $favoriteName,
            "records" => []
        ];
    }

    if ($measuredAt !== null && count($favoriteCrops[$favoriteId]["records"]) < 3) {
        $favoriteCrops[$favoriteId]["records"][] = [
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
    <title>즐겨찾기 | 농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/favorites.css">
</head>
<body class="favorites-page">
    <?php $activePage = "favorites.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main class="container favorites-main">
        <!-- 즐겨찾기 화면 제목 -->
        <div class="favorites-heading">
            <h1 class="heading-with-icon"><span class="heading-icon" aria-hidden="true">⭐</span>즐겨찾기</h1>
            <p>관심 작물의 최근 환경 측정값을 한눈에 확인하세요.</p>
        </div>

        <!-- 즐겨찾기에 작물 추가 -->
        <form class="favorite-add-form" id="favorite-add-form" action="favorite_add.php" method="post">
            <div class="favorite-field">
                <label for="favorite-crop">즐겨찾기에 추가할 작물</label>
                <select name="crop_id" id="favorite-crop" required<?php if (empty($crops)) { echo " disabled"; } ?>>
                    <option value=""><?php echo empty($crops) ? "추가할 작물이 없어요" : "작물을 선택하세요"; ?></option>
                    <?php foreach ($crops as $crop) { ?>
                        <option value="<?php echo $crop["id"]; ?>">
                            <?php echo htmlspecialchars($crop["name"], ENT_QUOTES, "UTF-8"); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <button class="button" type="submit"<?php if (empty($crops)) { echo " disabled"; } ?>>추가</button>
        </form>

        <!-- 즐겨찾는 작물과 작물별 최근 환경 기록 -->
        <section aria-labelledby="favorite-list-title">
            <div class="section-header">
                <h2 id="favorite-list-title">즐겨찾는 작물</h2>
                <p id="favorite-count"><?php echo count($favoriteCrops ?? []); ?>종</p>
            </div>
            <!-- 작물 칸을 누르면 최근 기록이 펼쳐집니다. -->
            <ul class="favorite-list">
                <?php foreach (($favoriteCrops ?? []) as $favoriteCrop) {
                    $favoriteCropId = (int) $favoriteCrop["id"];
                    $favoriteName = htmlspecialchars($favoriteCrop["name"], ENT_QUOTES, "UTF-8");
                    $recentRecords = $favoriteCrop["records"];
                    $latestRecord = $recentRecords[0] ?? null;
                ?>
                    <!-- 작물 이름과 가장 최근의 환경 측정값 -->
                    <li class="favorite-item">
                        <details class="favorite-details">
                            <summary class="favorite-summary">
                                <span class="favorite-info">
                                    <strong class="favorite-name"><?php echo $favoriteName; ?></strong>
                                    <?php if ($latestRecord !== null) { ?>
                                        <time datetime="<?php echo str_replace(" ", "T", $latestRecord["measuredAt"]); ?>"><?php echo substr($latestRecord["measuredAt"], 0, 16); ?> 측정</time>
                                    <?php } ?>
                                </span>
                                <span class="favorite-values">
                                    <?php if ($latestRecord !== null) { ?>
                                        <span><span class="favorite-label">재배지 온도</span><strong><?php echo (float) $latestRecord["temperature"]; ?>°C</strong></span>
                                        <span><span class="favorite-label">공기 습도</span><strong><?php echo (float) $latestRecord["humidity"]; ?>%</strong></span>
                                        <span><span class="favorite-label">토양 수분</span><strong><?php echo (float) $latestRecord["soil"]; ?>%</strong></span>
                                    <?php } ?>
                                </span>
                                <span class="favorite-chevron" aria-hidden="true"></span>
                            </summary>

                            <!-- 카드 안의 최근 기록과 전체 기록으로 이동하는 링크 -->
                            <div class="favorite-history">
                                <div class="favorite-history-heading">
                                    <h3>최근 환경 기록</h3>
                                    <a href="records.php?crop_id=<?php echo $favoriteCropId; ?>" aria-label="<?php echo $favoriteName; ?> 전체 기록 보기">전체 기록 보기 <span aria-hidden="true">→</span></a>
                                </div>
                                <ul class="favorite-history-list">
                                    <?php if (empty($recentRecords)) { ?>
                                        <li>아직 환경 기록이 없어요.</li>
                                    <?php } ?>
                                    <?php foreach ($recentRecords as $record) { ?>
                                        <li>
                                            <time datetime="<?php echo str_replace(" ", "T", $record["measuredAt"]); ?>"><?php echo substr($record["measuredAt"], 0, 16); ?></time>
                                            <span>온도 <?php echo (float) $record["temperature"]; ?>°C</span>
                                            <span>습도 <?php echo (float) $record["humidity"]; ?>%</span>
                                            <span>토양 수분 <?php echo (float) $record["soil"]; ?>%</span>
                                        </li>
                                    <?php } ?>
                                </ul>
                            </div>
                        </details>

                        <!-- 별 버튼으로 이 작물의 즐겨찾기 해제 -->
                        <form action="favorite_remove.php" method="post">
                            <input type="hidden" name="crop_id" value="<?php echo $favoriteCropId; ?>">
                            <button class="favorite-star" type="submit" aria-label="<?php echo $favoriteName; ?> 즐겨찾기 해제" title="즐겨찾기 해제">
                                <span aria-hidden="true">★</span>
                            </button>
                        </form>
                    </li>
                <?php } ?>
            </ul>

            <!-- 목록이 비었거나 추가·해제했을 때 안내 -->
            <?php if (empty($favoriteCrops)) { ?>
                <p class="favorite-empty" id="favorite-empty">아직 즐겨찾는 작물이 없어요.</p>
            <?php } ?>
            <p class="favorite-message" id="favorite-message" role="status"></p>
        </section>
    </main>

    <!-- 바닥글 -->
    <?php include __DIR__ . "/includes/site-footer.php"; ?>
</body>
</html>
