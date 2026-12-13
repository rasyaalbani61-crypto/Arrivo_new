</main>

<script>
  const side = document.querySelector(".side"), burger = document.querySelector(".burger");
  function menu(buka){
    side.classList.toggle("buka", buka);
    document.body.classList.toggle("buka", buka);
    burger.setAttribute("aria-expanded", buka);
    burger.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
  }
  burger.onclick = () => menu(!side.classList.contains("buka"));
  document.addEventListener("keydown", e => { if (e.key === "Escape" && side.classList.contains("buka")) menu(false); });
</script>
</body>
</html>