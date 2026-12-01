<?php
// 현재 세션을 불러와 로그인 정보 지우기
session_start();
session_unset();
session_destroy();

// 로그인 화면으로 이동
header("Location: index.php");
exit;