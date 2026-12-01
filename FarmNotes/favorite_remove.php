<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 해제할 작물 번호 받기
$cropId = filter_var($_POST["crop_id"] ?? "", FILTER_VALIDATE_INT);

if ($cropId === false || $cropId < 1) {
    header("Location: favorites.php");
    exit;
}

// 내 즐겨찾기에서 선택한 작물만 해제
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "DELETE FROM favorite WHERE member_id = ? AND crop_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $memberId, $cropId);
mysqli_stmt_execute($stmt);

header("Location: favorites.php");
exit;