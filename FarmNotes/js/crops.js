const cropAddForm = document.querySelector("#crop-add-form");

// PHP 전송 주소가 없는 미리보기 화면에서만 로그인 화면으로 이동합니다.
if (!cropAddForm.hasAttribute("action")) {
    cropAddForm.addEventListener("submit", function (event) {
        event.preventDefault();
        window.location.href = "login.html";
    });
}

// 예시로 등록된 작물 이름과 개수를 표시합니다.
const cropList = document.querySelector("#sample-crop-list");
for (const crop of sampleCrops) {
    const item = document.createElement("li");
    item.textContent = crop.name;
    cropList.append(item);
}
document.querySelector("#sample-crop-count").textContent = "예시 작물 " + sampleCrops.length + "종";
