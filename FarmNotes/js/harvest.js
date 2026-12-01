const harvestForm = document.querySelector("#harvest-form");
const harvestDataElement = document.querySelector("#harvest-data");
const harvestData = harvestDataElement ? JSON.parse(harvestDataElement.textContent) : null;
const regularInput = document.querySelector("#regular-kg");
const imperfectInput = document.querySelector("#imperfect-kg");
const harvestTotal = document.querySelector("#harvest-total");
const harvestMessage = document.querySelector("#harvest-message");
const weightFormat = new Intl.NumberFormat("ko-KR", { maximumFractionDigits: 2 });

// 일반 상품과 못난이 상품의 중량을 합합니다.
function getHarvestWeight() {
    return Number(regularInput.value) + Number(imperfectInput.value);
}

// 중량이 바뀔 때마다 화면에 총 수확량을 표시합니다.
function showHarvestWeight() {
    harvestTotal.value = weightFormat.format(getHarvestWeight()) + " kg";
    harvestMessage.textContent = "";
}

regularInput.addEventListener("input", showHarvestWeight);
imperfectInput.addEventListener("input", showHarvestWeight);
showHarvestWeight();

// 중량을 확인하고, 미리보기 양식에서는 저장 안내를 표시합니다.
harvestForm.addEventListener("submit", function (event) {
    if (getHarvestWeight() <= 0) {
        event.preventDefault();
        harvestMessage.textContent = "일반 상품이나 못난이 상품의 중량을 입력해 주세요.";
        return;
    }

    if (!harvestForm.hasAttribute("action")) {
        event.preventDefault();
        harvestMessage.textContent = "수확 기록 저장은 PHP 연결 후 사용할 수 있어요.";
    }
});

// 폼을 비우면 총 수확량과 안내도 초기화합니다.
harvestForm.addEventListener("reset", function () {
    harvestTotal.value = "0 kg";
    harvestMessage.textContent = "";
});

// 선택한 작물과 연도의 수확 기록을 표에 표시합니다.
const harvestRows = document.querySelector("#harvest-rows");
const harvestCount = document.querySelector("#harvest-record-count");

function showHarvestRecords(harvests) {
    harvestRows.replaceChildren();
    harvestCount.textContent = (harvestData ? "기록 " : "예시 기록 ") + harvests.length + "건";

    if (harvests.length === 0) {
        const cell = harvestRows.insertRow().insertCell();
        cell.colSpan = 6;
        cell.className = "harvest-empty";
        cell.textContent = "선택한 작물과 연도에 해당하는 수확 기록이 없어요.";
    }

    for (const harvest of harvests) {
        const row = harvestRows.insertRow();
        const crop = document.createElement("th");
        crop.scope = "row";
        crop.textContent = harvest.crop;
        row.append(crop);

        const time = document.createElement("time");
        time.dateTime = harvest.harvestedOn;
        time.textContent = harvest.harvestedOn.replaceAll("-", ".");
        row.insertCell().append(time);

        row.insertCell().textContent = weightFormat.format(harvest.regularKg);
        row.insertCell().textContent = weightFormat.format(harvest.imperfectKg);

        const total = document.createElement("strong");
        total.textContent = weightFormat.format(Number(harvest.regularKg) + Number(harvest.imperfectKg));
        row.insertCell().append(total);
        row.insertCell().textContent = harvest.note;
    }
}

if (harvestData) {
    setupHarvestFilters(showHarvestRecords, sortHarvestCrops(harvestData.crops), harvestData.harvests);
} else {
    setupHarvestFilters(showHarvestRecords);
}
