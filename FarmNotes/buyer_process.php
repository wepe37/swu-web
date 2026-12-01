<?php
// 로그인한 회원 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 판매처 이름과 선택 입력인 메모 받기
$buyerName = $_POST["buyer_name"] ?? "";
$buyerNote = $_POST["buyer_note"] ?? "";

if (!is_string($buyerName) || !is_string($buyerNote)) {
    header("Location: buyers.php");
    exit;
}

$buyerName = trim($buyerName);
$buyerNote = trim($buyerNote);

if ($buyerName === "" || mb_strlen($buyerName, "UTF-8") > 80
    || mb_strlen($buyerNote, "UTF-8") > 150) {
    echo "판매처 이름은 1~80자, 메모는 150자까지 입력해 주세요.";
    exit;
}

// 로그인한 회원의 판매처로 저장
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "INSERT INTO buyer (member_id, buyer_name, buyer_note) VALUES (?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iss", $memberId, $buyerName, $buyerNote);

try {
    mysqli_stmt_execute($stmt);
    $_SESSION["buyer_message"] = "판매처를 등록했어요.";
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1062) {
        $_SESSION["buyer_message"] = "이미 등록한 판매처예요.";
    } else {
        error_log($error->getMessage());
        $_SESSION["buyer_message"] = "판매처를 저장하지 못했어요.";
    }
}

header("Location: buyers.php");
exit;
