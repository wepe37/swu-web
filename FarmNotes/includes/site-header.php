<!-- 상단 메뉴와 로그인 상태 -->
<?php
$siteLinks = [
    "index.php" => "홈",
    "crops.php" => "작물 관리",
    "records.php" => "환경 기록",
    "favorites.php" => "즐겨찾기",
    "harvest.php" => "수확·선별",
    "shipments.php" => "재고·출고"
];
?>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php">
            <img src="images/logo.png" alt="농장노트 홈" width="2172" height="724">
        </a>
        <nav class="main-nav" aria-label="주 메뉴">
            <?php foreach ($siteLinks as $sitePath => $siteLabel) { ?>
                <a href="<?php echo $sitePath; ?>"<?php if (($activePage ?? "") === $sitePath) { echo ' aria-current="page"'; } ?>><?php echo $siteLabel; ?></a>
            <?php } ?>
        </nav>
        <?php if (isset($_SESSION["member_id"])) { ?>
            <a class="login-link" href="logout.php">로그아웃</a>
        <?php } else { ?>
            <a class="login-link" href="login.html">로그인</a>
        <?php } ?>
    </div>
</header>
