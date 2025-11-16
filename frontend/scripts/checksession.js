async function checkSession() {
  try {
    const res = await fetch(
      "http://localhost/petcare/backend/routes/check_session.php",
      { credentials: "include" }
    );

    const data = await res.json();

    if (!data.logged_in) {
      alert("Please login first.");
      window.location.href = "login.html";
    }
  } catch (err) {
    console.error("Session check failed:", err);
    window.location.href = "login.html";
  }
}

window.addEventListener("DOMContentLoaded", checkSession);

checkSession();
