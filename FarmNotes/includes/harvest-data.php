<?php
// 수확·선별과 재고·출고에서 함께 쓰는 회원별 작물과 수확분
function getHarvestData($conn, $memberId)
{
    $cropSql = "SELECT crop_id, crop_name FROM crop WHERE member_id = ? ORDER BY crop_id";
    $cropStmt = mysqli_prepare($conn, $cropSql);
    mysqli_stmt_bind_param($cropStmt, "i", $memberId);
    mysqli_stmt_execute($cropStmt);
    mysqli_stmt_bind_result($cropStmt, $cropId, $cropName);

    $crops = [];
    while (mysqli_stmt_fetch($cropStmt)) {
        $crops[] = ["id" => $cropId, "name" => $cropName];
    }
    mysqli_stmt_close($cropStmt);

    $harvestSql = "SELECT h.harvest_id, c.crop_id, c.crop_name, h.harvested_on,
                          h.regular_kg, h.imperfect_kg, h.sort_note
                   FROM harvest AS h
                   JOIN crop AS c ON c.crop_id = h.crop_id
                   WHERE c.member_id = ?
                   ORDER BY h.harvested_on DESC, h.harvest_id DESC";
    $harvestStmt = mysqli_prepare($conn, $harvestSql);
    mysqli_stmt_bind_param($harvestStmt, "i", $memberId);
    mysqli_stmt_execute($harvestStmt);
    mysqli_stmt_bind_result($harvestStmt, $harvestId, $cropId, $cropName,
                           $harvestedOn, $regularKg, $imperfectKg, $sortNote);

    $harvests = [];
    while (mysqli_stmt_fetch($harvestStmt)) {
        $harvests[] = [
            "id" => $harvestId,
            "cropId" => $cropId,
            "crop" => $cropName,
            "harvestedOn" => $harvestedOn,
            "regularKg" => $regularKg,
            "imperfectKg" => $imperfectKg,
            "note" => $sortNote ?? ""
        ];
    }
    mysqli_stmt_close($harvestStmt);

    return [$crops, $harvests];
}
