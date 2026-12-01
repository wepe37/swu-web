const buyerForm = document.querySelector("#buyer-form");
const buyerId = document.querySelector("#buyer-id");
const buyerRegistrationAction = buyerForm.getAttribute("action");
const buyerTitle = document.querySelector("#buyer-form-title");
const buyerName = document.querySelector("#buyer-name");
const buyerNote = document.querySelector("#buyer-note");
const buyerSubmit = document.querySelector("#buyer-submit");
const buyerCancel = document.querySelector("#buyer-cancel");
const formMessage = document.querySelector("#buyer-form-message");
const buyerRows = document.querySelector("#buyer-rows");

let editingBuyer = null;

// 판매처 메모를 수정할 때는 같은 입력 양식을 사용합니다.
function editBuyerNote(buyer) {
    editingBuyer = buyer;
    if (buyerId) {
        buyerId.value = editingBuyer.id;
        buyerForm.setAttribute("action", "buyer_update.php");
    }
    buyerTitle.textContent = "판매처 메모 수정";
    buyerName.value = buyer.name;
    buyerName.readOnly = true;
    buyerNote.value = buyer.note;
    buyerSubmit.textContent = "메모 저장";
    buyerCancel.hidden = false;
    formMessage.textContent = "";
    buyerNote.focus();
}

function resetBuyerForm() {
    editingBuyer = null;
    buyerForm.reset();
    if (buyerId) {
        buyerId.value = "";
        buyerForm.setAttribute("action", buyerRegistrationAction);
    }
    buyerName.readOnly = false;
    buyerTitle.textContent = "판매처 등록";
    buyerSubmit.textContent = "판매처 등록";
    buyerCancel.hidden = true;
}

if (buyerId) {
    // 실제 판매처를 삭제하기 전에 확인합니다.
    for (const form of buyerRows.querySelectorAll("[data-buyer-delete]")) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.dataset.buyerDelete + " 판매처를 삭제할까요?")) {
                event.preventDefault();
            }
        });
    }

    // DB에서 표시한 판매처의 메모를 기존 입력 양식으로 불러옵니다.
    for (const button of buyerRows.querySelectorAll("[data-buyer-id]")) {
        button.addEventListener("click", function () {
            const row = button.closest("tr");
            editBuyerNote({
                id: button.dataset.buyerId,
                name: row.querySelector("th").textContent,
                note: row.querySelector(".buyer-note-text").textContent
            });
        });
    }
} else {
    const listMessage = document.querySelector("#buyer-list-message");
    const buyerCount = document.querySelector("#buyer-count");

    let buyers = sampleBuyers.map(function (buyer) {
        return { ...buyer };
    });
    let nextBuyerId = Math.max(0, ...buyers.map(function (buyer) {
        return Number(buyer.id);
    })) + 1;

    // 출고 이력이 연결된 판매처는 보존합니다.
    function deleteBuyer(buyer) {
        const hasShipments = sampleShipments.some(function (shipment) {
            return shipment.buyerId === buyer.id;
        });

        if (hasShipments) {
            listMessage.textContent = "출고 내역이 있는 판매처는 삭제할 수 없어요. 메모는 수정할 수 있어요.";
            return;
        }

        if (window.confirm(buyer.name + " 판매처를 삭제할까요?")) {
            buyers = buyers.filter(function (item) {
                return item.id !== buyer.id;
            });

            if (editingBuyer === buyer) {
                resetBuyerForm();
                formMessage.textContent = "";
            }

            showBuyers();
            listMessage.textContent = "판매처 삭제 · " + buyer.name;
        }
    }

    // 등록된 판매처와 메모, 관리 버튼을 표에 표시합니다.
    function showBuyers() {
        buyerRows.replaceChildren();
        buyerCount.textContent = "예시 판매처 " + buyers.length + "곳";

        if (buyers.length === 0) {
            const cell = buyerRows.insertRow().insertCell();
            cell.colSpan = 3;
            cell.textContent = "등록된 판매처가 없어요.";
        }

        for (const buyer of buyers) {
            const row = buyerRows.insertRow();
            const name = document.createElement("th");
            name.scope = "row";
            name.textContent = buyer.name;
            row.append(name);

            const note = row.insertCell();
            note.className = "buyer-note-text";
            note.textContent = buyer.note || "메모 없음";

            const actions = document.createElement("div");
            actions.className = "buyer-row-actions";
            row.insertCell().append(actions);

            const edit = document.createElement("button");
            edit.type = "button";
            edit.className = "buyer-row-button";
            edit.textContent = "메모 수정";
            edit.setAttribute("aria-label", buyer.name + " 메모 수정");
            edit.addEventListener("click", function () {
                editBuyerNote(buyer);
            });
            actions.append(edit);

            const remove = document.createElement("button");
            remove.type = "button";
            remove.className = "buyer-row-button buyer-remove";
            remove.textContent = "삭제";
            remove.setAttribute("aria-label", buyer.name + " 판매처 삭제");
            remove.addEventListener("click", function () {
                deleteBuyer(buyer);
            });
            actions.append(remove);
        }
    }

    // 미리보기에서 판매처 추가 또는 메모 수정을 반영합니다.
    buyerForm.addEventListener("submit", function (event) {
        event.preventDefault();
        const name = buyerName.value.trim();
        const note = buyerNote.value.trim();

        if (name === "") {
            formMessage.textContent = "판매처 이름을 입력해 주세요.";
            buyerName.focus();
            return;
        }

        if (editingBuyer) {
            editingBuyer.note = note;
            formMessage.textContent = "메모 수정 · " + name;
        } else {
            buyers.push({ id: String(nextBuyerId), name: name, note: note });
            nextBuyerId++;
            formMessage.textContent = "판매처 추가 · " + name;
        }

        resetBuyerForm();
        showBuyers();
    });

    showBuyers();
}

buyerCancel.addEventListener("click", function () {
    resetBuyerForm();
    formMessage.textContent = "";
    buyerName.focus();
});
