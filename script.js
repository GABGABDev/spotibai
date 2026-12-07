function tooglePass(inputId, text_btn) {
   let pass = document.getElementById(inputId);
   let btn = document.getElementById(text_btn);

   if (pass.type === "password") {
      pass.type = "text";
      btn.textContent = "hide";
   } else {
      pass.type = "password";
      btn.textContent = "show";
   }
}

const showBtn = document.getElementById("button");
if (showBtn) {
   showBtn.addEventListener("click", () => tooglePass("pass", "button"));
}

const plBtn = document.getElementById("toggle_playlists");
const plList = document.getElementById("playlist_list");

if (plBtn && plList) {
   plBtn.addEventListener("click", () => {
      plList.classList.toggle("hidden");
      plBtn.textContent = plList.classList.contains("hidden") ? "show" : "hide";
   });
}//play 1 onli
document.addEventListener("play", function (e) {
   if (e.target.tagName !== "AUDIO") return;

   document.querySelectorAll("audio").forEach(function (audio) {
      if (audio !== e.target) {
         audio.pause();
      }
   });
}, true);