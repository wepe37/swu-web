<?php
// 로그인 상태 확인
session_start();

// 로그인하지 않았으면 로그인 화면으로 보내기
if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 로그인한 회원의 작물만 등록 순서대로 조회
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "SELECT crop_name FROM crop WHERE member_id = ? ORDER BY crop_id";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $memberId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cropName);

// 조회한 작물 이름을 배열에 모으기
$cropNames = [];
while (mysqli_stmt_fetch($stmt)) {
    $cropNames[] = $cropName;
}

?>


<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>작물 관리 | 농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/crops.css">
</head>
<body class="crops-page">
    <?php $activePage = "crops.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main class="container crops-main">
        <!-- 작물 관리 화면 안내 -->
        <div class="crops-heading">
            <h1 class="heading-with-icon"><span class="heading-icon" aria-hidden="true">🌱</span>작물 관리</h1>
            <p>등록한 작물은 환경 기록과 수확 기록에서 선택할 수 있어요.</p>
        </div>


        <div class="crops-grid">
            <!-- 작물 이름을 직접 입력하는 등록 양식 -->
            <section class="crop-panel" aria-labelledby="crop-add-title">
                <div class="section-header">
                    <h2 id="crop-add-title">작물 추가</h2>
                </div>
                <form class="crop-add-form" id="crop-add-form" action="crop_process.php" method="post">
                    <div class="crop-name-field">
                        <label for="crop-name">작물 이름</label>
                        <input type="text" id="crop-name" name="crop_name" placeholder="예: 사과" maxlength="40" required>
                    </div>
                    <button class="button" type="submit">추가</button>
                </form>
            </section>

            <!-- 등록된 작물 목록 -->
            <section class="crop-panel" aria-labelledby="crop-list-title">
                <div class="section-header">
                    <h2 id="crop-list-title">등록된 작물</h2>
                </div>
                <ul class="crop-list">
                    <!-- 로그인한 회원의 작물 목록 -->
                     <?php if (empty($cropNames)) { ?>
                        <li>아직 등록한 작물이 없어요.</li>
                    <?php } ?>

                    <?php foreach ($cropNames as $name) { ?>
                        <li><?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?></li>
                    <?php } ?>
                </ul>
            </section>
        </div>
    </main>

    <!-- 바닥글 -->
    <?php include __DIR__ . "/includes/site-footer.php"; ?>
</body>
</html>
