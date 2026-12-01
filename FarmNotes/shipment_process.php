<?php
// 로그인한 회원만 출고 기록 저장
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 처리 결과를 목록 화면에 한 번만 표시
function finishShipment($message, $isError = true)
{
    $_SESSION["shipment_notice"] = ["message" => $message, "error" => $isError];
    header("Location: shipments.php#shipment-entry");
    exit;
}

// 폼 입력 확인
$memberId = $_SESSION["member_id"];
$harvestId = filter_var($_POST["harvest_id"] ?? "", FILTER_VALIDATE_INT);
$buyerId = filter_var($_POST["buyer_id"] ?? "", FILTER_VALIDATE_INT);
$grade = $_POST["grade"] ?? "";
$quantityKg = filter_var($_POST["quantity_kg"] ?? "", FILTER_VALIDATE_FLOAT);
$shippedOn = $_POST["shipped_on"] ?? "";

if (!$harvestId || $harvestId < 1 || !$buyerId || $buyerId < 1
    || ($grade !== "regular" && $grade !== "imperfect")
    || $quantityKg === false || $quantityKg < 0.01 || $quantityKg > 999999.99
    || round($quantityKg, 2) !== $quantityKg) {
    finishShipment("수확분과 판매처, 등급, 출고량을 확인해 주세요.");
}

if (!is_string($shippedOn) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $shippedOn)) {
    finishShipment("출고일을 확인해 주세요.");
}
$date = DateTime::createFromFormat("!Y-m-d", $shippedOn);

if (!$date || $date->format("Y-m-d") !== $shippedOn) {
    finishShipment("출고일을 확인해 주세요.");
}

require_once "db.php";

// 수확분을 잠근 상태에서 재고를 계산하고 출고까지 저장
mysqli_begin_transaction($conn);

try {
    $lotSql = "SELECT h.harvested_on, h.regular_kg, h.imperfect_kg
               FROM harvest AS h
               JOIN crop AS c ON c.crop_id = h.crop_id
               JOIN buyer AS b ON b.buyer_id = ? AND b.member_id = c.member_id
               WHERE h.harvest_id = ? AND c.member_id = ?
               FOR UPDATE";

    $lotStmt = mysqli_prepare($conn, $lotSql);
    mysqli_stmt_bind_param($lotStmt, "iii", $buyerId, $harvestId, $memberId);
    mysqli_stmt_execute($lotStmt);
    mysqli_stmt_bind_result($lotStmt, $harvestedOn, $regularKg, $imperfectKg);
    $lotFound = mysqli_stmt_fetch($lotStmt);
    mysqli_stmt_close($lotStmt);

    if (!$lotFound) {
        mysqli_rollback($conn);
        finishShipment("내 수확분과 판매처를 선택해 주세요.");
    }
    if ($shippedOn < $harvestedOn) {
        mysqli_rollback($conn);
        finishShipment("출고일은 수확일과 같거나 이후여야 해요.");
    }

    // 같은 수확분·등급의 출고 합계를 빼서 남은 재고 계산
    $stockSql = "SELECT COALESCE(SUM(quantity_kg), 0)
                 FROM shipment
                 WHERE harvest_id = ? AND grade = ?";
    $stockStmt = mysqli_prepare($conn, $stockSql);
    mysqli_stmt_bind_param($stockStmt, "is", $harvestId, $grade);
    mysqli_stmt_execute($stockStmt);
    mysqli_stmt_bind_result($stockStmt, $shippedKg);
    mysqli_stmt_fetch($stockStmt);
    mysqli_stmt_close($stockStmt);

    $harvestedKg = $grade === "regular" ? $regularKg : $imperfectKg;
    // 0.01kg 단위의 정수로 바꿔 소수 오차 없이 비교
    $remaining = (int) round($harvestedKg * 100) - (int) round($shippedKg * 100);
    if ((int) round($quantityKg * 100) > $remaining) {
        mysqli_rollback($conn);
        finishShipment("남은 재고를 넘는 출고량이에요. 수량을 다시 확인해 주세요.");
    }

    $insertSql = "INSERT INTO shipment (harvest_id, buyer_id, grade, quantity_kg, shipped_on)
                  VALUES (?, ?, ?, ?, ?)";
    $insertStmt = mysqli_prepare($conn, $insertSql);
    mysqli_stmt_bind_param($insertStmt, "iisds", $harvestId, $buyerId, $grade, $quantityKg, $shippedOn);
    mysqli_stmt_execute($insertStmt);
    mysqli_commit($conn);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($conn);
    error_log($error->getMessage());
    finishShipment("출고를 저장하지 못했어요. 다시 시도해 주세요.");
}

finishShipment("출고를 등록했어요.", false);
