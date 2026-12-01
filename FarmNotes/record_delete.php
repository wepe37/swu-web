<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 삭제할 기록 번호 받기
$recordId = filter_var($_POST["record_id"] ?? "", FILTER_VALIDATE_INT);

if ($recordId === false || $recordId < 1) {
    header("Location: records.php");
    exit;
}

// 내 계정의 환경 기록 한 건만 삭제
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "DELETE f
        FROM farm_data AS f
        JOIN crop AS c ON c.crop_id = f.crop_id
        WHERE f.record_id = ? AND c.member_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $recordId, $memberId);
mysqli_stmt_execute($stmt);

// 환경 기록 목록으로 돌아가기
header("Location: records.php");
exit;