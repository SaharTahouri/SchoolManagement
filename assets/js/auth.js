// show & hide password
const toggleButtons = document.querySelectorAll(".toggle-pass");

toggleButtons.forEach((button) => {
    button.addEventListener("click", () => {
        const input = document.getElementById(button.dataset.target);
        const isHidden = input.type === "password";

        input.type = isHidden ? "text" : "password";
        button.querySelector(".eye-on").classList.toggle("d-none", isHidden);
        button.querySelector(".eye-off").classList.toggle("d-none", !isHidden);
    });
});

// password strength checker (only for register page)
const passwordInput = document.getElementById("password");
const rules = document.querySelectorAll(".rules li");
const strengthBar = document.getElementById("strength-bar");

if (passwordInput && rules.length > 0) {
    const checks = {
        length: (value) => value.length >= 8,
        lower: (value) => /[a-z]/.test(value),
        upper: (value) => /[A-Z]/.test(value),
        digit: (value) => /\d/.test(value),
        special: (value) => /[^a-zA-Z\d]/.test(value)
    };

    passwordInput.addEventListener("input", () => {
        let passed = 0;

        rules.forEach((item) => {
            const isOk = checks[item.dataset.rule](passwordInput.value);
            item.classList.toggle("ok", isOk);
            if (isOk) {
                passed++;
            }
        });

        strengthBar.style.width = (passed / rules.length * 100) + "%";
        strengthBar.dataset.level = passed;
    });
}