<?php
session_start();

// 로그인 폼에서 아이디와 비밀번호 받기
if (isset($_POST["username"]) && isset($_POST["password"])) {
    $username = $_POST["username"];
    $password = $_POST["password"];

    // DB에서 입력한 아이디의 비밀번호 해시 찾기
    require_once "db.php";

    // 1. 회원 번호와 비밀번호 해시를 함께 조회
    $sql = "SELECT member_id, password_hash FROM member WHERE username = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    // 2. SELECT에 적은 순서대로 결과를 받을 변수 연결(select의 열 순서랑 같아야된다!!)
    mysqli_stmt_bind_result($stmt, $memberId, $savedHash);
    $memberFound = mysqli_stmt_fetch($stmt);

    // 로그인 연습용 계정과 비교
    if ($memberFound && password_verify($password, $savedHash)) {
        // 3. 비밀번호가 맞았을 때 아이디와 회원 번호를 세션에 저장
        $_SESSION["user"] = $username;
        $_SESSION["member_id"] = $memberId;
        header("Location: index.php");
        exit;

    } else {
        echo "아이디 또는 비밀번호가 틀렸어요.";
    }

}