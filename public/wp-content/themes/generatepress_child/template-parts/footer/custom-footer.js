document.addEventListener("DOMContentLoaded", function () {
  var modal = document.getElementById("modalopen");
  var overlay = document.querySelector(".overlay-banner");
  var img = modal.querySelector("img");
  var span = modal.querySelector(".closebannerslide");
  var flipper = modal.querySelector(".flipper");
  var rotationInterval;

  setTimeout(function () {
    modal.style.display = "block";
    AOS.init();
    rotationInterval = setInterval(function () {
      flipper.style.transform = "rotateY(180deg)";
      setTimeout(function () {
        flipper.style.transform = "rotateY(0deg)";
      }, 4000); // Adjust this delay to control how long the back image stays visible
    }, 8000); // Adjust this interval to control the flip frequency
  }, 500);

  span.onclick = function () {
    modal.style.display = "none";
    overlay.style.display = "none";
    clearInterval(rotationInterval); // Clear interval when modal is closed
  };

  overlay.onclick = function (event) {
    if (event.target === overlay) {
      modal.style.display = "none";
      overlay.style.display = "none";
      clearInterval(rotationInterval); // Clear interval when modal is closed
    }
  };

  img.addEventListener("mouseenter", function () {
    clearInterval(rotationInterval); // Stop rotation on hover
  });

  img.addEventListener("mouseleave", function () {
    // Resume rotation after hover
    rotationInterval = setInterval(function () {
      flipper.style.transform = "rotateY(180deg)";
      setTimeout(function () {
        flipper.style.transform = "rotateY(0deg)";
      }, 4000); // Adjust this delay to control how long the back image stays visible
    }, 8000); // Adjust this interval to control the flip frequency
  });
});

