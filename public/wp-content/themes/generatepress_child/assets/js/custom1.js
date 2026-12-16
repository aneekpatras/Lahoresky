//mobile view
document.addEventListener("DOMContentLoaded", function () {
  var closeBtn = document.querySelector(".close-btn");
  var menuList = document.getElementById("menu-list");
  var toggleImg = document.querySelector(".toggle-img svg");

  closeBtn.addEventListener("click", function () {
    menuList.style.display = "none";
    toggleImg.style.display = "block";
    closeBtn.style.display = "none";
  });

  toggleImg.addEventListener("click", function () {
    if (menuList.style.display === "none") {
      menuList.style.display = "block";
      toggleImg.style.display = "none";
      closeBtn.style.display = "block";
    } else {
      menuList.style.display = "none";
    }
  });
});

//background color header change
document.addEventListener("DOMContentLoaded", function () {
  var header = document.querySelector(".header");

  window.addEventListener("scroll", function () {
    if (window.scrollY > 100) {
      header.classList.add("headeractive");
    } else {
      header.classList.remove("headeractive");
    }
  });
});

//active nav link
document.addEventListener("DOMContentLoaded", function () {
  var menuLinks = document.querySelectorAll(".custom-menu-class li a");

  menuLinks.forEach(function (link) {
    link.addEventListener("click", function (event) {
      menuLinks.forEach(function (link) {
        link.classList.remove("active");
      });
      this.classList.add("active");
    });

    if (link.href === window.location.href) {
      link.classList.add("active");
    }
  });
});
document.addEventListener("DOMContentLoaded", function () {
    const inventryModal = document.getElementById("modal-property");
    const inventryBtns = document.getElementsByClassName("schedule-property");
    const inventryCloseBtn = document.getElementById("close-btn");
    const bedroomsInput = document.getElementById("modalBedrooms");
    const projectInput = document.getElementById("modalProject");

    console.log("Modal:", inventryModal);
    console.log("Buttons:", inventryBtns);

    function openInventryModal(event) {
        if (!inventryModal) {
            console.error("Modal element not found!");
            return;
        }
        inventryModal.style.display = "block";

        const bedrooms = event.currentTarget.getAttribute("data-bedrooms"); 
        const project = event.currentTarget.getAttribute("data-project");

        console.log("Bedrooms:", bedrooms);
        console.log("Project:", project);

        bedroomsInput.value = bedrooms || "N/A";
        projectInput.value = project || "N/A";
    }

    function closeInventryModal() {
        if (inventryModal) {
            inventryModal.style.display = "none";
        }
    }

    if (inventryBtns.length > 0) {
        for (let i = 0; i < inventryBtns.length; i++) {
            inventryBtns[i].addEventListener("click", openInventryModal);
        }
    } else {
        console.error("No buttons found with class 'schedule-property'");
    }

    if (inventryCloseBtn) {
        inventryCloseBtn.addEventListener("click", closeInventryModal);
    }

    window.addEventListener("click", function (event) {
        if (event.target === inventryModal) {
            closeInventryModal();
        }
    });
});
