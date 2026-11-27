const authForm = document.querySelector(".auth-form");
const authMessage = document.querySelector(".auth-message");

// PHP를 연결하기 전에는 입력값을 전송하지 않고 안내만 표시합니다.
authForm.addEventListener("submit", function (event) {
    event.preventDefault();
    authMessage.textContent = "지금은 화면 미리보기예요. 계정 처리는 PHP 연결 후 사용할 수 있어요.";
});
