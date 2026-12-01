<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 수확 기록 입력값 받기
$memberId = $_SESSION["member_id"];
$cropId = filter_var($_POST["crop_id"] ?? "", FILTER_VALIDATE_INT);
$regularKg = filter_var($_POST["regular_kg"] ?? "", FILTER_VALIDATE_FLOAT);
$imperfectKg = filter_var($_POST["imperfect_kg"] ?? "", FILTER_VALIDATE_FLOAT);
$harvestedOn = $_POST["harvested_on"] ?? "";
$sortNote = $_POST["sort_note"] ?? "";

// 두 중량은 각각 0이어도 되지만, 합계는 0보다 커야 함
if ($cropId === false || $cropId < 1
    || $regularKg === false || $imperfectKg === false
    || $regularKg < 0 || $regularKg > 999999.99
    || $imperfectKg < 0 || $imperfectKg > 999999.99
    || $regularKg + $imperfectKg <= 0) {
    echo "작물과 수확 중량을 확인해 주세요.";
    exit;
}

// 수확일과 선택 입력인 선별 메모 확인
$date = is_string($harvestedOn)
    ? DateTime::createFromFormat("!Y-m-d", $harvestedOn)
    : false;

if (!$date || $date->format("Y-m-d") !== $harvestedOn) {
    echo "수확일을 확인해 주세요.";
    exit;
}

if (!is_string($sortNote) || mb_strlen($sortNote, "UTF-8") > 150) {
    echo "선별 메모는 150자까지 입력할 수 있어요.";
    exit;
}

// 내 작물에 수확 기록 저장
require_once "db.php";

$sql = "INSERT INTO harvest (crop_id, harvested_on, regular_kg, imperfect_kg, sort_note)
        SELECT crop_id, ?, ?, ?, ?
        FROM crop
        WHERE crop_id = ? AND member_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sddsii", $harvestedOn, $regularKg,
                       $imperfectKg, $sortNote, $cropId, $memberId);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) === 1) {
    header("Location: harvest.php");
    exit;
} else {
    echo "내가 등록한 작물을 선택해 주세요.";
}