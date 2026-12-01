<?php
// PHP에서 MySQL의 농장노트 DB에 접속
$conn = mysqli_connect("localhost", "root", "", "farmnotes");

// 한글이 제대로 오가도록 연결 문자셋 지정
mysqli_set_charset($conn, "utf8mb4");
