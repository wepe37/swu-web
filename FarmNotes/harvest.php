<?php
// 로그인한 회원만 수확·선별 화면 보기
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

require_once "db.php";
require_once __DIR__ . "/includes/harvest-data.php";
$memberId = $_SESSION["member_id"];
list($crops, $harvests) = getHarvestData($conn, $memberId);

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>수확·선별 | 농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/harvest.css">
    <script id="harvest-data" type="application/json">
        <?php echo json_encode(["crops" => $crops ?? [], "harvests" => $harvests ?? []], JSON_HEX_TAG); ?>
    </script>
    <script src="js/harvest-filters.js?v=2" defer></script>
    <script src="js/harvest.js?v=2" defer></script>
</head>
<body class="harvest-page" id="top">
    <?php $activePage = "harvest.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main class="container harvest-main">
        <!-- 수확·선별 화면 소개 -->
        <div class="harvest-heading">
            <div>
                <h1 class="heading-with-icon"><span class="heading-icon" aria-hidden="true">🧺</span>수확·선별</h1>
                <p>수확한 작물을 일반 상품과 못난이 상품으로 나눠 기록하세요.</p>
            </div>
            <a class="button" href="shipments.php">재고·출고 보기 <span aria-hidden="true">→</span></a>
        </div>

        <section class="harvest-panel" aria-labelledby="harvest-form-title">
            <div class="section-header">
                <h2 id="harvest-form-title">수확 기록 등록</h2>
            </div>

            <form id="harvest-form" class="harvest-form" action="harvest_process.php" method="post">
                <!-- 수확한 작물과 수확일 -->
                <div class="harvest-fields">
                    <div class="harvest-field">
                        <label for="harvest-crop">작물명</label>
                        <select id="harvest-crop" name="crop_id" required>
                            <option value="">작물을 선택하세요</option>
                            <?php foreach ($crops as $crop) { ?>
                                <option value="<?php echo $crop["id"]; ?>">
                                    <?php echo htmlspecialchars($crop["name"], ENT_QUOTES, "UTF-8"); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="harvest-field">
                        <label for="harvested-on">수확일</label>
                        <input type="date" id="harvested-on" name="harvested_on" required>
                    </div>
                </div>

                <!-- 일반·못난이 상품 중량 및 합계 -->
                <fieldset class="grade-fields">
                    <legend>등급별 중량</legend>
                    <div class="grade-grid">
                        <div class="harvest-field">
                            <label for="regular-kg">일반 상품 (kg)</label>
                            <input type="number" id="regular-kg" name="regular_kg" min="0" max="999999.99" step="0.01" value="0" required>
                        </div>
                        <div class="harvest-field">
                            <label for="imperfect-kg">못난이 상품 (kg)</label>
                            <input type="number" id="imperfect-kg" name="imperfect_kg" min="0" max="999999.99" step="0.01" value="0" required>
                        </div>
                        <div class="harvest-total">
                            <span>총 수확량</span>
                            <output id="harvest-total" for="regular-kg imperfect-kg">0 kg</output>
                        </div>
                    </div>
                </fieldset>

                <!-- 못난이 상품을 선별한 이유 -->
                <div class="harvest-field">
                    <label for="sort-note">선별 메모 <span class="optional-label">(선택)</span></label>
                    <textarea id="sort-note" name="sort_note" rows="2" maxlength="150" placeholder="예: 모양이 고르지 않은 열매를 따로 선별했어요."></textarea>
                </div>

                <!-- 폼 저장과 초기화 -->
                <div class="harvest-actions">
                    <button type="submit" class="button">수확 기록 저장</button>
                    <button type="reset" class="button harvest-reset">초기화</button>
                    <p id="harvest-message" role="status"></p>
                </div>
            </form>
        </section>

        <!-- 저장된 수확 기록과 등급별 중량을 보는 표 -->
        <section class="harvest-list" aria-labelledby="harvest-list-title">
            <div class="section-header">
                <h2 id="harvest-list-title">수확 기록</h2>
                <p id="harvest-record-count" role="status">기록 0건</p>
            </div>
            <!-- 등록 작물과 수확 연도로 수확 기록을 검색합니다. -->
            <div class="harvest-filters">
                <div class="crop-filter-buttons" id="harvest-filter-crops" role="group" aria-label="수확 기록 작물 선택">
                    <button type="button" data-crop-id="" aria-pressed="true">전체</button>
                </div>
                <div class="harvest-field harvest-year-filter">
                    <label for="harvest-filter-year">수확 연도</label>
                    <select id="harvest-filter-year" name="harvest_year">
                        <option value="">전체 연도</option>
                    </select>
                </div>
            </div>
            <div class="table-wrap" role="region" aria-label="수확 기록 표" tabindex="0">
                <table class="harvest-table">
                    <thead>
                        <tr>
                            <th scope="col">작물명</th>
                            <th scope="col">수확일</th>
                            <th scope="col">일반 상품 (kg)</th>
                            <th scope="col">못난이 상품 (kg)</th>
                            <th scope="col">총 수확량 (kg)</th>
                            <th scope="col">선별 메모</th>
                        </tr>
                    </thead>
                    <tbody id="harvest-rows"></tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- 바닥글과 맨 위로 이동 -->
    <?php include __DIR__ . "/includes/site-footer.php"; ?>
    <a class="back-to-top" href="#top" aria-label="맨 위로 이동"><span aria-hidden="true">↑</span></a>
</body>
</html>
