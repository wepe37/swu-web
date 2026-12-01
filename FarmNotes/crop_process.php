<?php
// 로그인한 회원 번호 확인
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 폼에서 작물 이름 받기
if (!isset($_POST["crop_name"])) {
    header("Location: crops.php");
    exit;
}

$memberId = $_SESSION["member_id"];
$cropName = trim($_POST["crop_name"]);

if ($cropName === "" || mb_strlen($cropName, "UTF-8") > 40) {
    echo "작물 이름을 1~40자로 입력해 주세요.";
    exit;
}

// 회원 번호와 작물 이름을 DB에 저장
require_once "db.php";

$sql = "INSERT INTO crop (member_id, crop_name) VALUES (?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "is", $memberId, $cropName);

try {
    mysqli_stmt_execute($stmt);
    // 저장이 끝나면 작물 목록으로 돌아가기
    header("Location: crops.php");
    exit;
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1062) {
        echo "이미 등록한 작물이에요.";
    } else {
        echo "작물을 저장하지 못했어요.";
    }
}