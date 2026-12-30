// زنگ بالای صفحه: با کلیک تکان می‌خورد و صدا می‌دهد
const bell = document.querySelector(".ring-bell");

if (bell) {
    let audio;
    bell.addEventListener("click", () => {
        bell.classList.remove("ringing");
        void bell.offsetWidth; // انیمیشن از اول شروع شود
        bell.classList.add("ringing");

        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        audio = audio || new Ctx();
        [0, 0.22, 0.44].forEach((delay) => {
            [1320, 1980].forEach((freq) => {
                const osc = audio.createOscillator();
                const gain = audio.createGain();
                const start = audio.currentTime + delay;
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(0.08, start);
                gain.gain.exponentialRampToValueAtTime(0.001, start + 0.5);
                osc.connect(gain).connect(audio.destination);
                osc.start(start);
                osc.stop(start + 0.5);
            });
        });
    });
}

// کارت دانش‌آموزی در صفحه ثبت‌نام همزمان با تایپ پر می‌شود
document.querySelectorAll(".id-card dd[data-from]").forEach((field) => {
    const inputs = field.dataset.from.split(" ").map((id) => document.getElementById(id));
    const update = () => {
        const text = inputs.map((input) => input.value.trim()).join(" ").trim();
        field.textContent = text || "……";
        if (field.dataset.from.startsWith("first-name")) {
            document.querySelector(".id-photo").dataset.initial = text.charAt(0) || "؟";
        }
    };
    inputs.forEach((input) => input.addEventListener("input", update));
    update();
});
