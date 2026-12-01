<?php
// 로그인할 때 저장한 세션 읽기
session_start();

// 로그인한 회원의 농장 현황 조회
if (isset($_SESSION["member_id"])) {
    require_once "db.php";
    $memberId = $_SESSION["member_id"];

    // 내가 등록한 작물 수 세기
    $countSql = "SELECT COUNT(*) FROM crop WHERE member_id = ?";
    $countStmt = mysqli_prepare($conn, $countSql);
    mysqli_stmt_bind_param($countStmt, "i", $memberId);
    mysqli_stmt_execute($countStmt);
    mysqli_stmt_bind_result($countStmt, $cropCount);
    mysqli_stmt_fetch($countStmt);
    mysqli_stmt_close($countStmt);

    // 내 환경 기록 중 측정 일시가 가장 최근인 세 건 가져오기
    $recentSql = "SELECT c.crop_name, f.measured_at, f.temperature,
                         f.humidity, f.soil_moisture
                  FROM farm_data AS f
                  JOIN crop AS c ON c.crop_id = f.crop_id
                  WHERE c.member_id = ?
                  ORDER BY f.measured_at DESC, f.record_id DESC
                  LIMIT 3";

    $recentStmt = mysqli_prepare($conn, $recentSql);
    mysqli_stmt_bind_param($recentStmt, "i", $memberId);
    mysqli_stmt_execute($recentStmt);
    mysqli_stmt_bind_result($recentStmt, $cropName, $measuredAt,
                           $temperature, $humidity, $soilMoisture);

    $recentRecords = [];
    while (mysqli_stmt_fetch($recentStmt)) {
        $recentRecords[] = [
            "crop" => $cropName,
            "measuredAt" => $measuredAt,
            "temperature" => $temperature,
            "humidity" => $humidity,
            "soil" => $soilMoisture
        ];
    }
    mysqli_stmt_close($recentStmt);
}

?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="재배 환경부터 수확과 출고까지 기록하는 농장노트">
    <title>농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/main.css">
</head>
<body id="top">
    <?php $activePage = "index.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main>
        <!-- 첫 화면 -->
        <section class="hero container" aria-labelledby="hero-title">
            <h1 id="hero-title">오늘의 환경을 기록하고,<br>내일의 수확을 준비합니다.</h1>
            <img class="hero-image" src="images/main1.png" alt="재배 시설과 밭에서 작물을 살피는 농장 운영자" width="1920" height="819">

            <a class="scroll-link" href="#overview" aria-label="농장 현황으로 이동">
                <span aria-hidden="true"></span>
            </a>
        </section>

        <!-- 첫 화면 아래의 운영 현황 -->
        <div class="dashboard" id="overview">
            <div class="container">
                <section class="intro" aria-labelledby="intro-title">
                    <div class="intro-copy">
                        <h2 id="intro-title" class="heading-with-icon"><span class="heading-icon" aria-hidden="true">📒</span>오늘의 기록</h2>
                        <?php if (isset($_SESSION["member_id"])) { ?>
                            <p>작물별 온도, 공기 습도, 토양 수분을 한눈에 확인하세요.</p>
                        <?php } else { ?>
                            <p>로그인하면 내 농장의 환경 기록을 확인할 수 있어요.</p>
                        <?php } ?>
                        <!-- 환경 기록 목록으로 이동 -->
                        <a class="button" href="records.php">환경 기록 보기 <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="intro-picture">
                        <img src="images/main2.png" alt="" width="1774" height="887" loading="lazy">
                    </div>
                </section>

                <!-- 로그인한 회원의 농장 현황과 최근 환경 기록 -->
                <?php if (isset($_SESSION["member_id"])) {
                    $latestRecord = $recentRecords[0] ?? null;
                ?>
                    <section class="farm-status" aria-labelledby="status-title">
                        <div class="section-header">
                            <h2 id="status-title">농장 현황</h2>
                            <?php if ($latestRecord !== null) { ?>
                                <p>
                                    최근 측정 · <?php echo htmlspecialchars($latestRecord["crop"], ENT_QUOTES, "UTF-8"); ?> ·
                                    <time datetime="<?php echo str_replace(" ", "T", $latestRecord["measuredAt"]); ?>"><?php echo substr($latestRecord["measuredAt"], 0, 16); ?></time>
                                </p>
                            <?php } else { ?>
                                <p>측정 기록 없음</p>
                            <?php } ?>
                        </div>

                        <!-- 관리 중인 작물 수와 가장 최근 측정값 -->
                        <dl class="status-grid">
                            <div>
                                <dt>관리 작물</dt>
                                <dd><?php echo (int) ($cropCount ?? 0); ?><small>종</small></dd>
                            </div>
                            <div>
                                <dt>재배지 온도</dt>
                                <?php if ($latestRecord !== null) { ?>
                                    <dd><?php echo (float) $latestRecord["temperature"]; ?><small>°C</small></dd>
                                <?php } else { ?>
                                    <dd aria-label="기록 없음">–</dd>
                                <?php } ?>
                            </div>
                            <div>
                                <dt>공기 습도</dt>
                                <?php if ($latestRecord !== null) { ?>
                                    <dd><?php echo (float) $latestRecord["humidity"]; ?><small>%</small></dd>
                                <?php } else { ?>
                                    <dd aria-label="기록 없음">–</dd>
                                <?php } ?>
                            </div>
                            <div>
                                <dt>토양 수분</dt>
                                <?php if ($latestRecord !== null) { ?>
                                    <dd><?php echo (float) $latestRecord["soil"]; ?><small>%</small></dd>
                                <?php } else { ?>
                                    <dd aria-label="기록 없음">–</dd>
                                <?php } ?>
                            </div>
                        </dl>
                    </section>

                    <section class="recent-records" aria-labelledby="records-title">
                        <div class="section-header">
                            <h2 id="records-title">최근 환경 기록</h2>
                        </div>
                        <div class="table-wrap" role="region" aria-label="최근 환경 기록 표" tabindex="0">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">작물명</th>
                                        <th scope="col">측정 일시</th>
                                        <th scope="col">재배지 온도</th>
                                        <th scope="col">공기 습도</th>
                                        <th scope="col">토양 수분</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recentRecords)) { ?>
                                        <tr><td colspan="5">아직 저장한 환경 기록이 없어요.</td></tr>
                                    <?php } ?>
                                    <?php foreach (($recentRecords ?? []) as $record) { ?>
                                        <tr>
                                            <th scope="row"><?php echo htmlspecialchars($record["crop"], ENT_QUOTES, "UTF-8"); ?></th>
                                            <td><time datetime="<?php echo str_replace(" ", "T", $record["measuredAt"]); ?>"><?php echo substr($record["measuredAt"], 0, 16); ?></time></td>
                                            <td><?php echo (float) $record["temperature"]; ?> °C</td>
                                            <td><?php echo (float) $record["humidity"]; ?>%</td>
                                            <td><?php echo (float) $record["soil"]; ?>%</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php } ?>
            </div>
        </div>
    </main>

    <?php include __DIR__ . "/includes/site-footer.php"; ?>

    <!-- 맨 위로 이동 -->
    <a class="back-to-top" href="#top" aria-label="맨 위로 이동" title="맨 위로 이동">
        <span aria-hidden="true">↑</span>
    </a>
</body>
</html>
