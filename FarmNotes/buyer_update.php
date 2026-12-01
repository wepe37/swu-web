<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 수정할 판매처 번호와 새 메모 받기
$buyerId = filter_var($_POST["buyer_id"] ?? "", FILTER_VALIDATE_INT);
$buyerNote = $_POST["buyer_note"] ?? "";

if ($buyerId === false || $buyerId < 1 || !is_string($buyerNote)) {
    header("Location: buyers.php");
    exit;
}

$buyerNote = trim($buyerNote);

if (mb_strlen($buyerNote, "UTF-8") > 150) {
    echo "메모는 150자까지 입력할 수 있어요.";
    exit;
}

// 내 판매처의 특징 메모 수정
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "UPDATE buyer SET buyer_note = ? WHERE buyer_id = ? AND member_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sii", $buyerNote, $buyerId, $memberId);
mysqli_stmt_execute($stmt);

header("Location: buyers.php");
exit;