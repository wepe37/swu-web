const searchForm = document.querySelector("#record-search");

// 환경 기록 목록과 검색
if (searchForm) {
    const list = document.querySelector("#record-list");
    const count = document.querySelector("#record-count");
    const message = document.querySelector("#list-message");

    const sortOrder = document.querySelector("#record-sort");
    const searchCrop = document.querySelector("#search-crop");

    // PHP에서 전달한 기록과 등록 작물로 목록과 작물 버튼을 준비합니다.
    const dataElement = document.querySelector("#record-data");
    const recordData = dataElement ? JSON.parse(dataElement.textContent) : null;
    const allRecords = recordData ? recordData.records : sampleRecords;
    if (recordData) {
        const cropFilter = document.querySelector("#record-crop-filter .crop-filter-buttons");
        for (const [cropId, cropName] of Object.entries(recordData.crops)) {
            const button = document.createElement("button");
            button.type = "button";
            button.dataset.cropId = cropId;
            button.setAttribute("aria-pressed", "false");
            button.textContent = cropName;
            cropFilter.append(button);
        }
    }
    const cropButtons = document.querySelectorAll("#record-crop-filter button");
    let matchingRecords = allRecords;

    // 검색 결과를 선택한 순서로 정렬해서 표시합니다.
    function showRecords() {
        const records = matchingRecords.slice().sort(function (first, second) {
            const newestFirst = second.measuredAt.localeCompare(first.measuredAt);

            if (sortOrder.value === "oldest") {
                return -newestFirst;
            }
            return newestFirst;
        });

        list.innerHTML = "";
        count.textContent = (recordData ? "기록 " : "예시 기록 ") + records.length + "건";

        if (records.length === 0) {
            const emptyCell = list.insertRow().insertCell();
            emptyCell.colSpan = 6;
            emptyCell.className = "empty-records";
            emptyCell.textContent = "조건에 맞는 기록이 없어요.";
        }

        for (const record of records) {
            const row = list.insertRow();
            const date = record.measuredAt.replace("T", " ");
            const values = [record.crop, date, record.temperature, record.humidity, record.soil];
            for (const value of values) {
                row.insertCell().textContent = value;
            }

            const actions = row.insertCell();
            if (recordData) {
                // 저장된 기록의 번호를 수정 화면으로 보냅니다.
                const editLink = document.createElement("a");
                editLink.className = "row-action";
                editLink.href = "record-form.php?record_id=" + encodeURIComponent(record.id);
                editLink.textContent = "수정";
                editLink.setAttribute("aria-label", record.crop + " " + date + " 기록 수정");

                // 삭제할 기록 번호는 확인창을 통과한 뒤 POST로 보냅니다.
                const deleteForm = document.createElement("form");
                deleteForm.action = "record_delete.php";
                deleteForm.method = "post";

                const recordId = document.createElement("input");
                recordId.type = "hidden";
                recordId.name = "record_id";
                recordId.value = record.id;

                const deleteButton = document.createElement("button");
                deleteButton.className = "row-action delete-record";
                deleteButton.type = "submit";
                deleteButton.textContent = "삭제";
                deleteButton.setAttribute("aria-label", record.crop + " " + date + " 기록 삭제");
                deleteForm.append(recordId, deleteButton);
                deleteForm.addEventListener("submit", function (event) {
                    if (!window.confirm(record.crop + "의 " + date + " 기록을 삭제할까요?")) {
                        event.preventDefault();
                    }
                });

                const rowTools = document.createElement("div");
                rowTools.className = "row-tools";
                rowTools.append(editLink, deleteForm);
                actions.append(rowTools);
                continue;
            }

            // HTML 미리보기의 수정·삭제 동작을 표시합니다.
            actions.innerHTML =
                '<div class="row-tools">' +
                '<a class="row-action" href="record-form.html?record_id=' + record.id + '">수정</a>' +
                '<button class="row-action delete-record" type="button">삭제</button>' +
                '</div>';

            actions.querySelector(".delete-record").addEventListener("click", function () {
                if (window.confirm(record.crop + "의 " + date + " 기록을 삭제할까요?")) {
                    message.textContent = "예시 화면이에요. 기록 삭제는 PHP 연결 후 사용할 수 있어요.";
                }
            });
        }
    }

    // 선택한 작물 버튼을 표시하고 검색에 보낼 작물 번호를 맞춥니다.
    function selectCrop(cropId) {
        searchCrop.value = cropId;
        for (const button of cropButtons) {
            button.setAttribute("aria-pressed", String(button.dataset.cropId === cropId));
        }
    }

    // 작물과 측정 기간으로 예시 기록을 골라서 보여 줍니다.
    function searchRecords(cropId) {
        const startDate = document.querySelector("#start-date").value;
        const endDate = document.querySelector("#end-date").value;

        if (startDate && endDate && startDate > endDate) {
            message.textContent = "시작 날짜가 종료 날짜보다 늦어요. 날짜 순서를 확인해 주세요.";
            return;
        }

        message.textContent = "";
        selectCrop(cropId);
        const matching = [];
        for (const record of allRecords) {
            const day = record.measuredAt.slice(0, 10);
            if ((!cropId || String(record.cropId) === cropId) &&
                (!startDate || startDate <= day) &&
                (!endDate || day <= endDate)) {
                matching.push(record);
            }
        }
        matchingRecords = matching;
        showRecords();
    }

    searchForm.addEventListener("submit", function (event) {
        event.preventDefault();
        searchRecords(searchCrop.value);
    });

    // 작물 버튼을 누르면 해당 작물의 기록을 바로 표시합니다.
    for (const button of cropButtons) {
        button.addEventListener("click", function () {
            searchRecords(button.dataset.cropId);
        });
    }

    // 선택한 정렬을 현재 검색 결과에 바로 적용합니다.
    sortOrder.addEventListener("change", showRecords);

    // 초기화하면 전체 기록을 다시 최신순으로 표시합니다.
    searchForm.addEventListener("reset", function () {
        message.textContent = "";
        sortOrder.value = "newest";
        selectCrop("");
        matchingRecords = allRecords;
        showRecords();
    });

    // 즐겨찾기에서 전체 기록 보기로 들어오면 해당 작물 버튼을 선택합니다.
    const requestedCrop = new URLSearchParams(window.location.search).get("crop_id");
    const validCrop = Array.from(cropButtons).some(function (button) {
        return button.dataset.cropId === requestedCrop;
    });
    searchRecords(validCrop ? requestedCrop : "");
}

// 공용 양식에서 수정할 예시 기록을 불러옵니다.
const recordForm = document.querySelector("#record-form");
if (recordForm) {
    const params = new URLSearchParams(window.location.search);
    const recordId = params.get("record_id");
    const record = sampleRecords.find(function (item) {
        return String(item.id) === recordId;
    });

    if (record) {
        document.querySelector("#form-title").textContent = "환경 기록 수정";
        document.querySelector("#record-id").value = record.id;
        document.querySelector("#crop-id").value = record.cropId;
        document.querySelector("#measured-at").value = record.measuredAt;
        document.querySelector("#temperature").value = record.temperature;
        document.querySelector("#humidity").value = record.humidity;
        document.querySelector("#soil-moisture").value = record.soil;
    }

    // PHP를 연결하기 전에는 저장 동작 안내만 표시합니다.
    recordForm.addEventListener("submit", function (event) {
        event.preventDefault();
        document.querySelector("#form-message").textContent =
            "예시 화면이에요. 기록 저장은 PHP 연결 후 사용할 수 있어요.";
    });
}
