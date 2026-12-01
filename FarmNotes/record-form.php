<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 내 작물의 번호와 이름 조회
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "SELECT crop_id, crop_name FROM crop WHERE member_id = ? ORDER BY crop_id";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $memberId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cropId, $cropName);

$crops = [];
while (mysqli_stmt_fetch($stmt)) {
    $crops[] = ["id" => $cropId, "name" => $cropName];
}

// 수정 버튼으로 들어왔으면 기존 기록 한 건 조회
if (isset($_GET["record_id"])) {
    $recordId = filter_var($_GET["record_id"], FILTER_VALIDATE_INT);

    if (!$recordId) {
        header("Location: records.php");
        exit;
    }

    $editSql = "SELECT f.crop_id, f.measured_at, f.temperature,
                       f.humidity, f.soil_moisture
                FROM farm_data AS f
                JOIN crop AS c ON c.crop_id = f.crop_id
                WHERE f.record_id = ? AND c.member_id = ?";

    $editStmt = mysqli_prepare($conn, $editSql);
    mysqli_stmt_bind_param($editStmt, "ii", $recordId, $memberId);
    mysqli_stmt_execute($editStmt);
    mysqli_stmt_bind_result($editStmt, $savedCropId, $savedDate,
                           $savedTemperature, $savedHumidity, $savedSoil);

    if (!mysqli_stmt_fetch($editStmt)) {
        header("Location: records.php");
        exit;
    }

    // 조회한 값을 기존 입력 칸에 넘기기
    $editRecord = [
        "id" => $recordId,
        "cropId" => $savedCropId,
        "measuredAt" => substr(str_replace(" ", "T", $savedDate), 0, 16),
        "temperature" => $savedTemperature,
        "humidity" => $savedHumidity,
        "soil" => $savedSoil
    ];
}

?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>환경 기록 입력 | 농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/records.css">
</head>
<body class="records-page">
    <?php $activePage = "records.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main class="container records-main record-editor">
        <!-- 목록으로 돌아가기와 입력 화면 제목 -->
        <a class="return-link" href="records.php"><span aria-hidden="true">←</span> 환경 기록 목록</a>
        <div class="records-heading">
            <div>
                <h1 class="heading-with-icon"><span class="heading-icon" aria-hidden="true">📋</span><span id="form-title"><?php echo isset($_GET["record_id"]) ? "환경 기록 수정" : "환경 기록 등록"; ?></span></h1>
                <p>측정한 날짜와 환경값을 입력하세요.</p>
            </div>
        </div>

        <form class="record-form" id="record-form" action="record_process.php" method="post">
            <!-- 수정할 기록의 번호 -->
            <input type="hidden" id="record-id" name="record_id" value="<?php echo isset($editRecord["id"]) ? (int) $editRecord["id"] : ""; ?>">

            <!-- 작물과 측정 일시 선택 -->
            <div class="record-field field-row">
                <label for="crop-id">작물명</label>
                <div class="record-crop-select">
                    <select id="crop-id" name="crop_id" required>
                        <option value="">작물을 선택하세요</option>
                        <?php foreach ($crops as $crop) { ?>
                            <option value="<?php echo $crop["id"]; ?>"<?php if (isset($editRecord) && $crop["id"] === $editRecord["cropId"]) { echo " selected"; } ?>>
                                <?php echo htmlspecialchars($crop["name"], ENT_QUOTES, "UTF-8"); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <!-- 목록에 없는 작물을 추가하는 화면으로 이동 -->
                    <a href="crops.php#crop-add-title"><span aria-hidden="true">+</span> 새 작물 추가</a>
                </div>
            </div>
            <div class="record-field field-row">
                <label for="measured-at">측정 일시</label>
                <input type="datetime-local" id="measured-at" name="measured_at" value="<?php echo htmlspecialchars($editRecord["measuredAt"] ?? "", ENT_QUOTES, "UTF-8"); ?>" required>
            </div>

            <!-- 온도와 습도, 토양 수분 입력란 -->
            <div class="measurement-fields">
                <div class="record-field">
                    <label for="temperature">재배지 온도 (°C)</label>
                    <input type="number" id="temperature" name="temperature" step="0.01" min="-999.99" max="999.99" value="<?php echo htmlspecialchars($editRecord["temperature"] ?? "", ENT_QUOTES, "UTF-8"); ?>" required>
                </div>
                <div class="record-field">
                    <label for="humidity">공기 습도 (%)</label>
                    <input type="number" id="humidity" name="humidity" step="0.01" min="0" max="100" value="<?php echo htmlspecialchars($editRecord["humidity"] ?? "", ENT_QUOTES, "UTF-8"); ?>" required>
                </div>
                <div class="record-field">
                    <label for="soil-moisture">토양 수분 (%)</label>
                    <input type="number" id="soil-moisture" name="soil_moisture" step="0.01" min="0" max="100" value="<?php echo htmlspecialchars($editRecord["soil"] ?? "", ENT_QUOTES, "UTF-8"); ?>" required>
                </div>
            </div>

            <!-- 취소·저장 버튼 -->
            <div class="editor-buttons">
                <a class="button button-light" href="records.php">취소</a>
                <?php if (isset($_GET["record_id"])) { ?>
                    <button class="button" type="submit">수정 저장</button>
                <?php } else { ?>
                    <button class="button" type="submit">저장</button>
                <?php } ?>
            </div>
            <p id="form-message" class="record-message" role="status"></p>
        </form>
    </main>

    <!-- 바닥글 -->
    <?php include __DIR__ . "/includes/site-footer.php"; ?>
</body>
</html>
