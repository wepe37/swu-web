// 로그인한 회원의 수확분, 판매처, 출고 내역을 가져옵니다.
const shipmentDataElement = document.querySelector("#shipment-data");
const shipmentData = shipmentDataElement ? JSON.parse(shipmentDataElement.textContent) : null;
const shipmentCrops = shipmentData ? sortHarvestCrops(shipmentData.crops) : sortedCrops;
const allHarvests = shipmentData ? shipmentData.harvests : sampleHarvests;
const availableBuyers = shipmentData ? shipmentData.buyers : sampleBuyers;
const shipments = shipmentData ? shipmentData.shipments : sampleShipments.slice();
const buyerNames = Object.fromEntries(availableBuyers.map(function (buyer) {
    return [buyer.id, buyer.name];
}));
const gradeNames = { regular: "일반 상품", imperfect: "못난이 상품" };

const shipmentForm = document.querySelector("#shipment-form");
const shipmentCrop = document.querySelector("#shipment-crop");
const shipmentYear = document.querySelector("#shipment-year");
const harvestSelect = document.querySelector("#shipment-harvest");
const gradeSelect = document.querySelector("#shipment-grade");
const buyerSelect = document.querySelector("#shipment-buyer");
const shippedOn = document.querySelector("#shipped-on");
const quantity = document.querySelector("#shipment-quantity");
const availableStock = document.querySelector("#available-stock");
const message = document.querySelector("#shipment-message");
const stockRows = document.querySelector("#stock-rows");
const stockCount = document.querySelector("#stock-count");
const shipmentRows = document.querySelector("#shipment-rows");
const shipmentCount = document.querySelector("#shipment-count");
const kgFormat = new Intl.NumberFormat("ko-KR", { maximumFractionDigits: 2 });

// 등록 작물과 판매처를 입력 폼의 선택 목록에 넣습니다.
for (const crop of shipmentCrops) {
    shipmentCrop.append(new Option(crop.name, String(crop.id)));
}

for (const buyerId of Object.keys(buyerNames)) {
    const option = document.createElement("option");
    option.value = buyerId;
    option.textContent = buyerNames[buyerId];
    buyerSelect.append(option);
}

// 수확분과 등급이 같은 출고량을 합산합니다.
// 0.01kg 단위의 정수로 더한 뒤 kg으로 바꿉니다.
function getStock(harvest, grade) {
    const harvestedKg = grade === "regular" ? harvest.regularKg : harvest.imperfectKg;
    let shippedHundredths = 0;

    for (const shipment of shipments) {
        if (shipment.harvestId === harvest.id && shipment.grade === grade) {
            shippedHundredths += Math.round(shipment.quantityKg * 100);
        }
    }

    return {
        harvestedKg: harvestedKg,
        shippedKg: shippedHundredths / 100,
        remainingKg: (Math.round(harvestedKg * 100) - shippedHundredths) / 100
    };
}

function getSelectedHarvest() {
    return allHarvests.find(function (harvest) {
        return String(harvest.id) === harvestSelect.value;
    });
}

// 고른 작물의 수확분에서 연도를 구합니다.
function getShipmentCropHarvests() {
    return allHarvests.filter(function (harvest) {
        return String(harvest.cropId) === shipmentCrop.value;
    });
}

function showShipmentYears() {
    const years = getHarvestYears(getShipmentCropHarvests());

    if (years.length === 0) {
        const placeholder = shipmentCrop.value ? "수확 기록이 없어요" : "작물을 먼저 선택하세요";
        shipmentYear.replaceChildren(new Option(placeholder, ""));
        shipmentYear.disabled = true;
        return;
    }

    shipmentYear.replaceChildren(new Option("전체 연도", ""));
    for (const year of years) {
        shipmentYear.append(new Option(year + "년", year));
    }
    shipmentYear.value = years[0];
    shipmentYear.disabled = false;
}

// 작물과 연도에 맞는 수확분을 최신순으로 보여 주고, 각 등급의 남은 재고를 표시합니다.
function showShipmentHarvests(selectedHarvestId = "") {
    const year = shipmentYear.value;
    const harvests = getShipmentCropHarvests()
        .filter(function (harvest) {
            return !year || harvest.harvestedOn.slice(0, 4) === year;
        })
        .sort(function (first, second) {
            return second.harvestedOn.localeCompare(first.harvestedOn);
        });

    let placeholder = "수확분을 선택하세요";
    if (harvests.length === 0) {
        placeholder = shipmentCrop.value ? "선택할 수확분이 없어요" : "작물을 먼저 선택하세요";
    }
    harvestSelect.replaceChildren(new Option(placeholder, ""));

    for (const harvest of harvests) {
        const regular = kgFormat.format(getStock(harvest, "regular").remainingKg);
        const imperfect = kgFormat.format(getStock(harvest, "imperfect").remainingKg);
        const label = harvest.harvestedOn + " · 일반 " + regular + "kg / 못난이 " + imperfect + "kg";
        harvestSelect.append(new Option(label, String(harvest.id)));
    }

    harvestSelect.value = selectedHarvestId;
    if (harvestSelect.selectedIndex === -1) {
        harvestSelect.value = "";
    }
    harvestSelect.disabled = harvests.length === 0;
    showAvailableStock();
}

// 재고표와 출고 내역 표에 값을 한 줄씩 넣습니다.
function addTableRow(tableBody, values) {
    const row = tableBody.insertRow();
    for (const value of values) {
        row.insertCell().textContent = value;
    }
}

// 선택한 작물과 수확 연도가 맞는 재고 기록을 표시합니다.
function showStockTable(harvests) {
    stockRows.replaceChildren();

    for (const harvest of harvests) {
        for (const grade of Object.keys(gradeNames)) {
            const stock = getStock(harvest, grade);
            addTableRow(stockRows, [
                harvest.crop, harvest.harvestedOn, gradeNames[grade],
                kgFormat.format(stock.harvestedKg),
                kgFormat.format(stock.shippedKg),
                kgFormat.format(stock.remainingKg)
            ]);
        }
    }

    stockCount.textContent = (shipmentData ? "수확분 " : "예시 수확분 ") + harvests.length + "건";
    if (harvests.length === 0) {
        const row = stockRows.insertRow();
        const cell = row.insertCell();
        cell.colSpan = 6;
        cell.className = "stock-empty";
        cell.textContent = "선택한 작물과 연도에 해당하는 수확 기록이 없어요.";
    }
}

// 출고 내역을 출고일 최신순으로 표시합니다.
function showShipmentHistory() {
    shipmentRows.replaceChildren();

    const latestFirst = shipments.slice().sort(function (first, second) {
        return second.shippedOn.localeCompare(first.shippedOn);
    });
    for (const shipment of latestFirst) {
        const harvest = allHarvests.find(function (item) {
            return item.id === shipment.harvestId;
        });
        addTableRow(shipmentRows, [
            shipment.shippedOn, buyerNames[shipment.buyerId],
            harvest.crop + " · " + harvest.harvestedOn,
            gradeNames[shipment.grade], kgFormat.format(shipment.quantityKg)
        ]);
    }

    shipmentCount.textContent = (shipmentData ? "출고 " : "예시 출고 ") + shipments.length + "건";
    if (shipments.length === 0) {
        const cell = shipmentRows.insertRow().insertCell();
        cell.colSpan = 5;
        cell.textContent = "아직 등록한 출고가 없어요.";
    }
}

// 수확분과 등급을 선택하면 해당 재고를 바로 보여 줍니다.
function showAvailableStock() {
    const harvest = getSelectedHarvest();
    shippedOn.min = harvest ? harvest.harvestedOn : "";

    if (!harvest || !gradeSelect.value) {
        availableStock.value = "수확분과 등급을 선택하세요.";
        return;
    }

    const stock = getStock(harvest, gradeSelect.value);
    availableStock.value = kgFormat.format(stock.remainingKg) + " kg";
}

function showMessage(text, isError) {
    message.textContent = text;
    message.classList.toggle("is-error", isError);
}

// 상위 선택이 바뀌면 하위 선택지를 다시 만듭니다.
shipmentCrop.addEventListener("change", function () {
    showShipmentYears();
    showShipmentHarvests();
    showMessage("", false);
});
shipmentYear.addEventListener("change", function () {
    showShipmentHarvests();
    showMessage("", false);
});
harvestSelect.addEventListener("change", showAvailableStock);
gradeSelect.addEventListener("change", showAvailableStock);

// 출고량이 해당 등급의 남은 재고를 넘는지 검사합니다.
shipmentForm.addEventListener("submit", function (event) {

    const harvest = getSelectedHarvest();
    const grade = gradeSelect.value;
    const buyerId = buyerSelect.value;
    const quantityKg = Number(quantity.value);

    if (!harvest || !gradeNames[grade] || !buyerNames[buyerId] || !shippedOn.value || quantityKg <= 0) {
        event.preventDefault();
        showMessage("출고에 필요한 항목과 중량을 입력해 주세요.", true);
        return;
    }

    if (shippedOn.value < harvest.harvestedOn) {
        event.preventDefault();
        showMessage("출고일은 수확일과 같거나 이후여야 해요.", true);
        return;
    }

    const stock = getStock(harvest, grade);
    if (quantityKg > stock.remainingKg) {
        event.preventDefault();
        showMessage("남은 재고 " + kgFormat.format(stock.remainingKg) + " kg을(를) 초과할 수 없어요.", true);
        return;
    }

    // 실제 출고는 PHP에서 남은 재고를 다시 확인한 뒤 저장합니다.
    if (shipmentData) {
        return;
    }
    event.preventDefault();
    // 입력한 출고를 현재 화면의 예시 목록과 재고에 반영합니다.
    shipments.unshift({
        harvestId: harvest.id,
        buyerId: buyerId,
        grade: grade,
        quantityKg: quantityKg,
        shippedOn: shippedOn.value
    });

    quantity.value = "";
    updateStockTable();
    showShipmentHistory();
    showShipmentHarvests(harvestSelect.value);
    showMessage("예시 출고를 반영했어요.", false);
});

const updateStockTable = setupHarvestFilters(showStockTable, shipmentCrops, allHarvests);
showShipmentHistory();
showShipmentYears();
showShipmentHarvests();
