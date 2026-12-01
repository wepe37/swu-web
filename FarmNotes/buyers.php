<?php
// 로그인한 회원만 판매처 관리 화면 보기
session_start();

if (!isset($_SESSION["member_id"])) {
    header("Location: login.html");
    exit;
}

// 로그인한 회원이 등록한 판매처 조회
require_once "db.php";
$memberId = $_SESSION["member_id"];

$sql = "SELECT buyer_id, buyer_name, buyer_note
        FROM buyer
        WHERE member_id = ?
        ORDER BY buyer_id";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $memberId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $buyerId, $buyerName, $buyerNote);

// 판매처 이름과 메모를 한 행씩 배열에 담기
$buyers = [];

while (mysqli_stmt_fetch($stmt)) {
    $buyers[] = ["id" => $buyerId, "name" => $buyerName, "note" => $buyerNote];
}

// 판매처 등록·삭제 결과 표시
$buyerMessage = $_SESSION["buyer_message"] ?? "";
unset($_SESSION["buyer_message"]);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>판매처 관리 | 농장노트</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/harvest.css">
    <link rel="stylesheet" href="css/buyers.css">
    <script src="js/buyers.js?v=3" defer></script>
</head>
<body class="harvest-page">
    <?php $activePage = "shipments.php"; include __DIR__ . "/includes/site-header.php"; ?>

    <main class="container harvest-main">
        <!-- 판매처 관리 제목과 출고 화면으로 돌아가기 -->
        <div class="harvest-heading">
            <div>
                <h1 class="heading-with-icon"><span class="heading-icon" aria-hidden="true">🏪</span>판매처 관리</h1>
                <p>출고할 마트나 장터를 등록하고, 판매처마다 알아둘 점을 적어두세요.</p>
            </div>
            <a class="button" href="shipments.php#shipment-entry"><span aria-hidden="true">←</span> 출고 등록으로</a>
        </div>

        <!-- 판매처 이름과 특징 메모 입력 -->
        <section class="harvest-panel" id="buyer-entry" aria-labelledby="buyer-form-title">
            <div class="section-header">
                <h2 id="buyer-form-title">판매처 등록</h2>
            </div>
            <form class="harvest-form" id="buyer-form" action="buyer_process.php" method="post">
                <input type="hidden" id="buyer-id" name="buyer_id">
                <div class="harvest-field">
                    <label for="buyer-name">판매처 이름</label>
                    <input type="text" id="buyer-name" name="buyer_name" placeholder="예: A마트" maxlength="80" required>
                </div>
                <div class="harvest-field">
                    <label for="buyer-note">특징 메모 <span class="optional-label">(선택)</span></label>
                    <textarea id="buyer-note" name="buyer_note" rows="2" maxlength="150" placeholder="예: 오전 10시 전 납품, 못난이 상품도 받음"></textarea>
                </div>

                <!-- 판매처 등록과 메모 저장 -->
                <div class="harvest-actions">
                    <button class="button" type="submit" id="buyer-submit">판매처 등록</button>
                    <button class="button harvest-reset" type="button" id="buyer-cancel" hidden>수정 취소</button>
                </div>
                <p id="buyer-form-message" class="optional-label" role="status"></p>
            </form>
        </section>

        <!-- 등록된 판매처와 판매처별 특징 메모 -->
        <section class="harvest-list" aria-labelledby="buyer-list-title">
            <div class="section-header">
                <h2 id="buyer-list-title">등록된 판매처</h2>
                <p id="buyer-count" role="status"><?php echo count($buyers ?? []); ?>곳</p>
            </div>
            <div class="table-wrap" role="region" aria-label="등록된 판매처 표" tabindex="0">
                <table class="buyer-table">
                    <thead>
                        <tr>
                            <th scope="col">판매처 이름</th>
                            <th scope="col">특징 메모</th>
                            <th scope="col">관리</th>
                        </tr>
                    </thead>
                    <tbody id="buyer-rows">
                        <?php if (empty($buyers)) { ?>
                            <tr><td colspan="3">아직 등록한 판매처가 없어요.</td></tr>
                        <?php } ?>
                        <?php foreach (($buyers ?? []) as $buyer) { ?>
                            <tr>
                                <th scope="row"><?php echo htmlspecialchars($buyer["name"], ENT_QUOTES, "UTF-8"); ?></th>
                                <td class="buyer-note-text"><?php echo htmlspecialchars($buyer["note"] ?? "", ENT_QUOTES, "UTF-8"); ?></td>
                                <td>
                                    <div class="buyer-row-actions">
                                        <button type="button" class="buyer-row-button" data-buyer-id="<?php echo (int) $buyer["id"]; ?>" aria-label="<?php echo htmlspecialchars($buyer["name"], ENT_QUOTES, "UTF-8"); ?> 메모 수정">메모 수정</button>
                                        <form action="buyer_delete.php" method="post" data-buyer-delete="<?php echo htmlspecialchars($buyer["name"], ENT_QUOTES, "UTF-8"); ?>">
                                            <input type="hidden" name="buyer_id" value="<?php echo (int) $buyer["id"]; ?>">
                                            <button class="buyer-row-button buyer-remove" type="submit" aria-label="<?php echo htmlspecialchars($buyer["name"], ENT_QUOTES, "UTF-8"); ?> 판매처 삭제">삭제</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="buyer-list-message" id="buyer-list-message" role="status"><?php echo htmlspecialchars($buyerMessage, ENT_QUOTES, "UTF-8"); ?></p>
        </section>
    </main>

    <!-- 바닥글 -->
    <?php include __DIR__ . "/includes/site-footer.php"; ?>
</body>
</html>
