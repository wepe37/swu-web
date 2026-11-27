const favoriteForm = document.querySelector("#favorite-add-form");
const favoriteSelect = document.querySelector("#favorite-crop");
const favoriteButton = favoriteForm.querySelector("button");
const favoriteItems = document.querySelectorAll(".favorite-item");
const favoriteCount = document.querySelector("#favorite-count");
const favoriteEmpty = document.querySelector("#favorite-empty");
const favoriteMessage = document.querySelector("#favorite-message");

// 목록에 표시 중인 예시 작물과 개수를 확인합니다.
function updateFavorites() {
    let count = 0;

    for (const item of favoriteItems) {
        const option = favoriteSelect.querySelector('option[value="' + item.dataset.cropId + '"]');
        option.disabled = !item.hidden;

        if (!item.hidden) {
            count++;
        }
    }

    favoriteCount.textContent = count + "종";
    favoriteEmpty.hidden = count !== 0;

    const allAdded = count === favoriteItems.length;
    favoriteSelect.disabled = allAdded;
    favoriteButton.disabled = allAdded;
    favoriteSelect.options[0].textContent = allAdded
        ? "추가할 작물이 없어요"
        : "작물을 선택하세요";
}

// 선택한 작물을 예시 목록에 표시합니다.
favoriteForm.addEventListener("submit", function (event) {
    event.preventDefault();

    for (const item of favoriteItems) {
        if (item.dataset.cropId === favoriteSelect.value && item.hidden) {
            item.hidden = false;
            favoriteSelect.value = "";
            updateFavorites();
            favoriteMessage.textContent = item.querySelector(".favorite-name").textContent + "을(를) 추가했어요.";
            break;
        }
    }
});

// 별을 누르면 예시 목록에서 작물을 숨깁니다.
for (const item of favoriteItems) {
    const star = item.querySelector(".favorite-star");
    star.addEventListener("click", function () {
        item.hidden = true;
        item.querySelector(".favorite-details").open = false;
        updateFavorites();
        favoriteMessage.textContent = item.querySelector(".favorite-name").textContent + "을(를) 해제했어요.";
        favoriteSelect.focus();
    });
}

// 즐겨찾기 카드에 해당 작물의 최신 환경 기록을 최대 3건 표시합니다.
for (const item of favoriteItems) {
    const historyList = item.querySelector(".favorite-history-list");
    const recentRecords = sampleRecords
        .filter(function (record) {
            return String(record.cropId) === item.dataset.cropId;
        })
        .sort(function (first, second) {
            return second.measuredAt.localeCompare(first.measuredAt);
        })
        .slice(0, 3);

    if (recentRecords.length === 0) {
        const row = document.createElement("li");
        row.textContent = "아직 환경 기록이 없어요.";
        historyList.append(row);
    }

    for (const record of recentRecords) {
        const row = document.createElement("li");
        const time = document.createElement("time");
        time.dateTime = record.measuredAt;
        time.textContent = record.measuredAt.replace("T", " ");
        row.append(time);

        const values = [
            "온도 " + record.temperature + "°C",
            "습도 " + record.humidity + "%",
            "토양 수분 " + record.soil + "%"
        ];
        for (const value of values) {
            const measurement = document.createElement("span");
            measurement.textContent = value;
            row.append(measurement);
        }
        historyList.append(row);
    }
}
