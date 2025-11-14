// Dynamically render navbar and attach event handlers

function renderNavbar() {
  const navbar = document.getElementById("navbar");
  if (!navbar) return;

  const ownerId = localStorage.getItem("owner_id");

  if (ownerId) {
    navbar.innerHTML = `
      <a href="index.html#home">Home</a>
      <a href="index.html#about">About</a>
      <a href="appointment_list.html">My Appointments</a>
      <a href="appointment_form.html">Book Appointment</a>
      <a href="update_owner.html">Profile</a>
      <a href="#" id="logoutBtn">Logout</a>
    `;
  } else {
    navbar.innerHTML = `
      <a href="index.html#home">Home</a>
      <a href="index.html#about">About</a>
      <a href="register.html">Sign Up</a>
      <a href="login.html">Login</a>
      <a href="index.html#contact">Contact</a>
    `;
  }
}

// Attach navbar events
document.addEventListener("click", (e) => {
  if (e.target && e.target.id === "logoutBtn") {
    localStorage.removeItem("owner_id");
    alert("You have been logged out.");
    window.location.href = "index.html";
  }
});

renderNavbar();
