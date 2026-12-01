<?php
// 로그인한 회원만 재고·출고 화면 보기
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

require_once "db.php";
require_once __DIR__ . "/includes/harvest-data.php";
$memberId = $_SESSION["member_id"];
list($crops, $harvests) = getHarvestData($conn, $memberId);

// 출고 선택지에 내 판매처만 표시
$buyerSql = "SELECT buyer_id, buyer_name FROM buyer WHERE member_id = ? ORDER BY buyer_name, buyer_id";
$buyerStmt = mysqli_prepare($conn, $buyerSql);
mysqli_stmt_bind_param($buyerStmt, "i", $memberId);
mysqli_stmt_execute($buyerStmt);
mysqli_stmt_bind_result($buyerStmt, $buyerId, $buyerName);

$buyers = [];
while (mysqli_stmt_fetch($buyerStmt)) {
    $buyers[] = ["id" => $buyerId, "name" => $buyerName];
}
mysqli_stmt_close($buyerStmt);

// 재고 계산과 출고 내역 표에 쓸 내 출고 기록 조회
$shipmentSql = "SELECT s.harvest_id, s.buyer_id, s.grade, s.quantity_kg, s.shipped_on
                FROM shipment AS s
                JOIN harvest AS h ON h.harvest_id = s.harvest_id
                JOIN crop AS c ON c.crop_id = h.crop_id
                JOIN buyer AS b ON b.buyer_id = s.buyer_id AND b.member_id = c.member_id
                WHERE c.member_id = ?
                ORDER BY s.shipped_on DESC, s.shipment_id DESC";
$shipmentStmt = mysqli_prepare($conn, $shipmentSql);
mysqli_stmt_bind_param($shipmentStmt, "i", $memberId);
mysqli_stmt_execute($shipmentStmt);
mysqli_stmt_bind_result($shipmentStmt, $harvestId, $buyerId, $grade, $quantityKg, $shippedOn);

$shipments = [];
while (mysqli_stmt_fetch($shipmentStmt)) {
    $shipments[] = [
        "harvestId" => $harvestId,
        "buyerId" => $buyerId,
        "grade" => $grade,
        "quantityKg" => $quantityKg,
        "shippedOn" => $shippedOn
    ];
}
mysqli_stmt_close($shipmentStmt);

// 저장 결과는 목록에 한 번만 표시
$shipmentNotice = $_SESSION["shipment_notice"] ?? [];
unset($_SESSION["shipment_notice"]);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>재고·출고 | 농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/harvest.css">
    <link rel="stylesheet" href="css/shipments.css">
    <script id="shipment-data" type="application/json">
        <?php echo json_encode(["crops" => $crops, "harvests" => $harvests, "buyers" => $buyers,
                                "shipments" => $shipments], JSON_HEX_TAG); ?>
    </script>
    <script src="js/harvest-filters.js?v=2" defer></script>
    <script src="js/shipments.js?v=2" defer></script>
</head>
<body class="harvest-page" id="top">
    <?php $activePage = "shipments.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main class="container harvest-main">
        <!-- 페이지 제목과 출고 등록으로 이동 -->
        <div class="harvest-heading">
            <div>
                <h1 class="heading-with-icon"><span class="heading-icon" aria-hidden="true">📦</span>재고·출고</h1>
                <p>수확분별 남은 재고를 확인하고 판매처별 출고를 기록하세요.</p>
            </div>
            <a class="button" href="#shipment-entry">출고 등록 <span aria-hidden="true">↓</span></a>
        </div>

        <!-- 수확분과 상품 등급별 재고 현황 -->
        <section aria-labelledby="stock-title">
            <div class="section-header">
                <h2 id="stock-title">수확분별 재고</h2>
                <p id="stock-count" role="status">수확분 0건</p>
            </div>
            <!-- 등록 작물과 수확 연도로 재고를 검색합니다. -->
            <div class="harvest-filters">
                <div class="crop-filter-buttons" id="harvest-filter-crops" role="group" aria-label="재고 작물 선택">
                    <button type="button" data-crop-id="" aria-pressed="true">전체</button>
                </div>
                <div class="harvest-field harvest-year-filter">
                    <label for="harvest-filter-year">수확 연도</label>
                    <select id="harvest-filter-year" name="harvest_year">
                        <option value="">전체 연도</option>
                    </select>
                </div>
            </div>
            <div class="table-wrap" role="region" aria-label="수확분별 재고 표" tabindex="0">
                <table class="shipment-table stock-table">
                    <thead>
                        <tr>
                            <th scope="col">작물명</th>
                            <th scope="col">수확일</th>
                            <th scope="col">상품 등급</th>
                            <th scope="col">선별 중량 (kg)</th>
                            <th scope="col">출고 합계 (kg)</th>
                            <th scope="col">남은 재고 (kg)</th>
                        </tr>
                    </thead>
                    <tbody id="stock-rows"></tbody>
                </table>
            </div>
        </section>

        <section class="harvest-panel shipment-entry" id="shipment-entry" aria-labelledby="shipment-form-title">
            <div class="section-header">
                <h2 id="shipment-form-title">출고 등록</h2>
            </div>

            <form id="shipment-form" class="harvest-form" action="shipment_process.php" method="post">
                <div class="shipment-fields">
                    <!-- 출고할 수확분을 작물과 수확 연도로 좁힙니다. -->
                    <div class="harvest-field">
                        <label for="shipment-crop">작물</label>
                        <select id="shipment-crop" required>
                            <option value="">작물을 선택하세요</option>
                        </select>
                    </div>
                    <div class="harvest-field">
                        <label for="shipment-year">수확 연도</label>
                        <select id="shipment-year" disabled>
                            <option value="">작물을 먼저 선택하세요</option>
                        </select>
                    </div>
                    <div class="harvest-field">
                        <label for="shipment-harvest">수확분</label>
                        <select id="shipment-harvest" name="harvest_id" required disabled>
                            <option value="">작물을 먼저 선택하세요</option>
                        </select>
                    </div>

                    <!-- 상품 등급과 판매처 선택 -->
                    <div class="harvest-field">
                        <label for="shipment-grade">상품 등급</label>
                        <select id="shipment-grade" name="grade" required>
                            <option value="">등급을 선택하세요</option>
                            <option value="regular">일반 상품</option>
                            <option value="imperfect">못난이 상품</option>
                        </select>
                    </div>
                    <div class="harvest-field">
                        <div class="harvest-actions">
                            <label for="shipment-buyer">판매처</label>
                            <!-- 새 판매처를 등록하는 화면으로 이동 -->
                            <a href="buyers.php#buyer-entry"><small>+ 판매처 추가</small></a>
                        </div>
                        <select id="shipment-buyer" name="buyer_id" required>
                            <option value="">판매처를 선택하세요</option>
                        </select>
                    </div>

                    <!-- 출고일, 출고량, 선택한 등급의 남은 재고 -->
                    <div class="harvest-field">
                        <label for="shipped-on">출고일</label>
                        <input type="date" id="shipped-on" name="shipped_on" required>
                    </div>
                    <div class="harvest-field">
                        <label for="shipment-quantity">출고량 (kg)</label>
                        <input type="number" id="shipment-quantity" name="quantity_kg" min="0.01" max="999999.99" step="0.01" placeholder="예: 2" required>
                    </div>
                    <div class="harvest-total shipment-stock">
                        <span>선택한 등급의 남은 재고</span>
                        <output id="available-stock" for="shipment-harvest shipment-grade">수확분과 등급을 선택하세요.</output>
                    </div>
                </div>

                <!-- 출고 반영과 재고 초과 안내 -->
                <div class="harvest-actions">
                    <button class="button" type="submit">출고 등록</button>
                    <p id="shipment-message" class="shipment-message<?php if (!empty($shipmentNotice["error"])) { echo " is-error"; } ?>" role="status"><?php echo htmlspecialchars($shipmentNotice["message"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>
                </div>
            </form>
        </section>

        <!-- 판매처별 출고 내역 -->
        <section class="harvest-list" aria-labelledby="shipment-list-title">
            <div class="section-header">
                <h2 id="shipment-list-title">판매처별 출고 내역</h2>
                <p id="shipment-count">출고 0건</p>
            </div>
            <div class="table-wrap" role="region" aria-label="출고 내역 표" tabindex="0">
                <table class="shipment-table">
                    <thead>
                        <tr>
                            <th scope="col">출고일</th>
                            <th scope="col">판매처</th>
                            <th scope="col">수확분</th>
                            <th scope="col">상품 등급</th>
                            <th scope="col">출고량 (kg)</th>
                        </tr>
                    </thead>
                    <tbody id="shipment-rows"></tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- 바닥글과 맨 위로 이동 -->
    <?php include __DIR__ . "/includes/site-footer.php"; ?>
    <a class="back-to-top" href="#top" aria-label="맨 위로 이동"><span aria-hidden="true">↑</span></a>
</body>
</html>
