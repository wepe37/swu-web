<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 폼에서 보낸 값 받기
if (!isset($_POST["crop_id"], $_POST["measured_at"], $_POST["temperature"],
           $_POST["humidity"], $_POST["soil_moisture"])) {
    header("Location: record-form.php");
    exit;
}

$memberId = $_SESSION["member_id"];
$cropId = filter_var($_POST["crop_id"], FILTER_VALIDATE_INT);
$temperature = filter_var($_POST["temperature"], FILTER_VALIDATE_FLOAT);
$humidity = filter_var($_POST["humidity"], FILTER_VALIDATE_FLOAT);
$soilMoisture = filter_var($_POST["soil_moisture"], FILTER_VALIDATE_FLOAT);

// 측정값의 종류와 범위 확인
if (!$cropId || $temperature === false || $humidity === false || $soilMoisture === false
    || $temperature < -999.99 || $temperature > 999.99
    || $humidity < 0 || $humidity > 100
    || $soilMoisture < 0 || $soilMoisture > 100) {
    echo "작물과 측정값을 확인해 주세요.";
    exit;
}

// 입력 화면의 날짜를 DB에 저장할 형식으로 바꾸기
$inputDate = $_POST["measured_at"];
$date = DateTime::createFromFormat('!Y-m-d\TH:i', $inputDate);

if (!$date || $date->format('Y-m-d\TH:i') !== $inputDate) {
    echo "측정 일시를 확인해 주세요.";
    exit;
}

$measuredAt = $date->format("Y-m-d H:i:s");

// 로그인한 회원이 등록한 작물에만 기록 저장
require_once "db.php";

// 기록 번호가 넘어오면 기존 기록 수정
if (isset($_POST["record_id"]) && $_POST["record_id"] !== "") {
    $recordId = filter_var($_POST["record_id"], FILTER_VALIDATE_INT);

    if ($recordId === false || $recordId < 1) {
        header("Location: records.php");
        exit;
    }

    $updateSql = "UPDATE farm_data AS f
                  JOIN crop AS old_crop ON old_crop.crop_id = f.crop_id
                  JOIN crop AS new_crop ON new_crop.crop_id = ?
                                       AND new_crop.member_id = old_crop.member_id
                  SET f.crop_id = new_crop.crop_id,
                      f.measured_at = ?, f.temperature = ?,
                      f.humidity = ?, f.soil_moisture = ?
                  WHERE f.record_id = ? AND old_crop.member_id = ?";

    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, "isdddii", $cropId, $measuredAt,
                           $temperature, $humidity, $soilMoisture, $recordId, $memberId);
    mysqli_stmt_execute($updateStmt);

    header("Location: records.php");
    exit;
}

$sql = "INSERT INTO farm_data (crop_id, measured_at, temperature, humidity, soil_moisture)
        SELECT crop_id, ?, ?, ?, ?
        FROM crop
        WHERE crop_id = ? AND member_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sdddii", $measuredAt, $temperature, $humidity,
                       $soilMoisture, $cropId, $memberId);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) === 1) {
    // 저장에 성공하면 환경 기록 목록으로 이동
    header("Location: records.php");
    exit;
} else {
    echo "내가 등록한 작물을 선택해 주세요.";
}