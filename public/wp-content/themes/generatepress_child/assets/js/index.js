// ------------->Floor plan Tabs<--------------
function openTab(evt, tabName) {
  var i, tabContent, tablinks;
  tabContent = document.getElementsByClassName("tab-content");
  for (i = 0; i < tabContent.length; i++) {
    tabContent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("tablink");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].classList.remove("active");
  }

  document.getElementById(tabName).style.display = "block";
  evt.currentTarget.classList.add("active");
}
document.addEventListener("DOMContentLoaded", function () {
  var defaultTab = document.getElementById("tab1");
  var defaultTabLink = document.querySelector(".tablink");

  if (defaultTab && defaultTabLink) {
    defaultTab.style.display = "block";
    defaultTabLink.classList.add("active");
  }
});

// ------------->Floor plan Tabs<--------------
function openApartmentTab(evt, tabName) {
  var i, tabContent, tablinks;
  tabContent = document.getElementsByClassName("tab-content-apartment");
  for (i = 0; i < tabContent.length; i++) {
    tabContent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("tablink-apartment");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].classList.remove("active");
  }

  document.getElementById(tabName).style.display = "block";
  evt.currentTarget.classList.add("active");
}
document.addEventListener("DOMContentLoaded", function () {
  var defaultTab = document.getElementById("tab18");
  var defaultTabLink = document.querySelector(".tablink-apartment");

  if (defaultTab && defaultTabLink) {
    defaultTab.style.display = "block";
    defaultTabLink.classList.add("active");
  }
});

// ------------->Header postion<--------------
$(window).scroll(function () {
  if ($(this).scrollTop() > 120) {
    $(".header").addClass("fixed");
  } else {
    $(".header").removeClass("fixed");
  }
});

// ------------->Poup postion<--------------
jQuery(document).ready(function ($) {
  // Show popup when button is clicked
  $("#popup-btn").click(function (e) {
    e.preventDefault();
    $("#popup-overlay").fadeIn();
  });

  // Close popup when close button or overlay is clicked
  $(".close, #popup-overlay").click(function () {
    $("#popup-overlay").fadeOut();
  });

  // Prevent closing popup when form is clicked
  $("#popup-form").click(function (e) {
    e.stopPropagation();
  });
});

// ------------->Popup Button Modal<--------------
var modal = document.getElementById("myModal");
var btns = document.getElementsByClassName("openModal");
var span = document.getElementsByClassName("close")[0];
var modalTitle = document.querySelector("#myModal h2");

function openModal() {
  modal.style.display = "block";
  var buttonText = this.textContent.trim();
  if (buttonText == "PAYMENT PLAN") {
    modalTitle.textContent = "REGISTER YOUR INTEREST";
  } else {
    modalTitle.textContent = buttonText;
  }
}

function closeModal() {
  modal.style.display = "none";
}

for (var i = 0; i < btns.length; i++) {
  btns[i].onclick = openModal;
}

span.onclick = closeModal;

window.onclick = function (event) {
  if (event.target == modal) {
    closeModal();
  }
};



