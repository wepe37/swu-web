<?php
// 회원가입 폼에서 입력값 받기
if (isset($_POST["username"]) && isset($_POST["password"]) && isset($_POST["password_confirm"])) {
    $username = $_POST["username"];
    $password = $_POST["password"];
    $passwordConfirm = $_POST["password_confirm"];

    // 비밀번호와 비밀번호 확인 비교
    if ($password === $passwordConfirm) {

        // 비밀번호와 확인이 일치할 경우~! DB 연결 파일 불러오기
        require_once "db.php";

        // 비밀번호를 저장용 해시로 바꾸기
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // 아이디와 비밀번호 해시를 저장할 SQL 준비
        $sql = "INSERT INTO member (username, password_hash) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $username, $passwordHash);

        // 가입 정보 저장하기
        try {
            mysqli_stmt_execute($stmt);
            echo "회원가입 성공!";
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() === 1062) {
                echo "이미 사용 중인 아이디예요.";
            } else {
                echo "가입 정보를 저장하지 못했어요.";
            }
        }

    } else {
        echo "비밀번호 확인이 일치하지 않아요.";
    }
}