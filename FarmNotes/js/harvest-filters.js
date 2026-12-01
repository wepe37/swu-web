// 등록 작물 이름을 가나다순으로 정렬합니다.
function sortHarvestCrops(crops) {
    return crops.slice().sort(function (first, second) {
        return first.name.localeCompare(second.name, "ko");
    });
}

// 미리보기와 예시 출고 화면에서 공유하는 작물 목록입니다.
const sortedCrops = typeof sampleCrops === "undefined" ? [] : sortHarvestCrops(sampleCrops);

// 수확분 목록에서 중복 없는 연도를 최신순으로 구합니다.
function getHarvestYears(harvests) {
    return [...new Set(harvests.map(function (harvest) {
        return harvest.harvestedOn.slice(0, 4);
    }))].sort().reverse();
}

// 수확 기록과 재고 표에서 공통으로 쓰는 작물·수확 연도 필터
function setupHarvestFilters(showList, crops = sortedCrops, allHarvests = sampleHarvests) {
    const cropFilter = document.querySelector("#harvest-filter-crops");
    const yearFilter = document.querySelector("#harvest-filter-year");
    let selectedCropId = "";

    // 등록 작물 이름으로 필터 버튼을 만듭니다.
    for (const crop of crops) {
        const button = document.createElement("button");
        button.type = "button";
        button.dataset.cropId = String(crop.id);
        button.textContent = crop.name;
        button.setAttribute("aria-pressed", "false");
        cropFilter.append(button);
    }

    // 수확일에서 연도를 모아서 가장 최근 연도를 먼저 선택합니다.
    const years = getHarvestYears(allHarvests);
    for (const year of years) {
        const option = document.createElement("option");
        option.value = year;
        option.textContent = year + "년";
        yearFilter.append(option);
    }
    yearFilter.value = years[0] || "";

    // 작물과 연도에 모두 맞는 수확분만 표에 넘겨줍니다.
    function applyFilters() {
        const year = yearFilter.value;
        const harvests = allHarvests.filter(function (harvest) {
            const matchesCrop = !selectedCropId || String(harvest.cropId) === selectedCropId;
            const matchesYear = !year || harvest.harvestedOn.slice(0, 4) === year;
            return matchesCrop && matchesYear;
        });
        showList(harvests);
    }

    const cropButtons = cropFilter.querySelectorAll("button");
    for (const button of cropButtons) {
        button.addEventListener("click", function () {
            selectedCropId = button.dataset.cropId;
            for (const cropButton of cropButtons) {
                cropButton.setAttribute("aria-pressed", String(cropButton === button));
            }
            applyFilters();
        });
    }
    yearFilter.addEventListener("change", applyFilters);
    applyFilters();

    return applyFilters;
}
