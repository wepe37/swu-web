<?php
// 로그인한 회원만 판매처 삭제
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

$buyerId = filter_var($_POST["buyer_id"] ?? "", FILTER_VALIDATE_INT);
if (!$buyerId || $buyerId < 1) {
    header("Location: buyers.php");
    exit;
}

// 내 판매처만 삭제하고 출고 내역이 연결된 경우 안내
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "DELETE FROM buyer WHERE buyer_id = ? AND member_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $buyerId, $memberId);

try {
    mysqli_stmt_execute($stmt);
    $_SESSION["buyer_message"] = mysqli_stmt_affected_rows($stmt) === 1
        ? "판매처를 삭제했어요."
        : "삭제할 판매처를 찾지 못했어요.";
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1451) {
        $_SESSION["buyer_message"] = "출고 내역이 있는 판매처는 메모만 수정할 수 있어요.";
    } else {
        error_log($error->getMessage());
        $_SESSION["buyer_message"] = "판매처를 삭제하지 못했어요.";
    }
}

header("Location: buyers.php");
exit;
