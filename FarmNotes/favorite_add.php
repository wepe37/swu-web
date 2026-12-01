<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 선택한 작물 번호 받기
$cropId = filter_var($_POST["crop_id"] ?? "", FILTER_VALIDATE_INT);

if ($cropId === false || $cropId < 1) {
    header("Location: favorites.php");
    exit;
}

// 내가 등록한 작물만 즐겨찾기에 추가
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "INSERT INTO favorite (member_id, crop_id)
        SELECT member_id, crop_id
        FROM crop
        WHERE member_id = ? AND crop_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $memberId, $cropId);

try {
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) === 1) {
        header("Location: favorites.php");
        exit;
    } else {
        echo "내가 등록한 작물을 선택해 주세요.";
    }
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1062) {
        echo "이미 즐겨찾기에 있는 작물이에요.";
    } else {
        echo "즐겨찾기를 저장하지 못했어요.";
    }
}