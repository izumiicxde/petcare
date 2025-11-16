// Dynamically render navbar using PHP session
async function renderNavbar() {
  const navbar = document.getElementById("navbar");
  if (!navbar) return;

  const res = await fetch(
    "http://localhost/petcare/backend/routes/check_session.php",
    { credentials: "include" }
  );

  const data = await res.json();
  console.log(data);

  // Logged-in user
  if (data.logged_in === true) {
    navbar.innerHTML = `
      <a href="index.html#home">Home</a>
      <a href="index.html#about">About</a>
      <a href="appointment_list.html">View My Appointments</a>
      <a href="appointment_form.html">Book Appointment</a>
      <a href="update_owner.html">Profile</a>
      ${
        data.role === "admin"
          ? `<a href="admin_dashboard.html">Admin Dashboard</a>`
          : ""
      }
      <a href="#" id="logoutBtn">Logout</a>
    `;
  }

  // Not logged-in
  else {
    navbar.innerHTML = `
      <a href="index.html#home">Home</a>
      <a href="index.html#about">About</a>
      <a href="register.html">Sign Up</a>
      <a href="login.html">Login</a>
      <a href="index.html#contact">Contact</a>
    `;
  }
}

// Logout handler (session-based)
document.addEventListener("click", async (e) => {
  if (e.target && e.target.id === "logoutBtn") {
    await fetch("http://localhost/petcare/backend/routes/logout.php", {
      credentials: "include",
    });

    // Redirect after clearing session
    window.location.href = "index.html";
  }
});

// Render navbar on page load
renderNavbar();
