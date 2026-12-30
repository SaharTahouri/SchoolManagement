// دکمه برگشت به بالا و درصد اسکرول
const toTop = document.querySelector(".to-top");

function updateToTop() {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    toTop.style.setProperty("--p", max > 0 ? (window.scrollY / max) * 100 : 0);
    toTop.classList.toggle("show", window.scrollY > 300);
}

window.addEventListener("scroll", updateToTop, { passive: true });
toTop.addEventListener("click", () => window.scrollTo({ top: 0 }));
updateToTop();
