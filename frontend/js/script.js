$(document).ready(function () {
  const API_BASE = "../backend";

  /* =========================
     SESSION HANDLING
  ========================== */

  function getSession() {
    return localStorage.getItem("session");
  }

  function requireSession() {
    const session = getSession();
    if (!session) {
      window.location.href = "login.html";
    }
    return session;
  }

  /* =========================
     LOGIN
  ========================== */

  $("#loginForm").on("submit", function (e) {
    e.preventDefault();

    fetch(`${API_BASE}/login.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        email: $("#email").val(),
        password: $("#password").val(),
      }),
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.success) {
          localStorage.setItem("session", data.session);
          window.location.href = "profile.html";
        } else {
          alert(data.error || "Login failed ❌");
        }
      })
      .catch(() => alert("Server error ❌"));
  });

  /* =========================
     REGISTER
  ========================== */

  $("#registerForm").on("submit", function (e) {
    e.preventDefault();

    fetch(`${API_BASE}/register.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        name: $("#name").val(),
        email: $("#email").val(),
        password: $("#password").val(),
        age: $("#age").val(),
        dob: $("#dob").val(),
        contact: $("#contact").val(),
      }),
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.success) {
          alert("Registration successful ✅");
          window.location.href = "login.html";
        } else {
          alert(data.error || "Registration failed ❌");
        }
      })
      .catch(() => alert("Server error ❌"));
  });

  /* =========================
     PROFILE FETCH
  ========================== */

  if ($("#profileForm").length) {
    const session = requireSession();

    fetch(`${API_BASE}/profile-get.php?session=${session}`)
      .then((res) => res.json())
      .then((data) => {
        if (!data.success) {
          alert("Session expired ❌");
          localStorage.removeItem("session");
          window.location.href = "login.html";
          return;
        }

        $("#p_email").text(data.data.email || "");
        $("#p_name").val(data.data.name || "");
        $("#p_age").val(data.data.age || "");
        $("#p_dob").val(data.data.dob || "");
        $("#p_contact").val(data.data.contact || "");
      })
      .catch(() => alert("Failed to load profile ❌"));
  }

  /* =========================
     PROFILE UPDATE (FIXED)
  ========================== */

  $("#profileForm").on("submit", function (e) {
    e.preventDefault();

    fetch(`${API_BASE}/profile-update.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        session: getSession(),
        name: $("#p_name").val(),
        age: $("#p_age").val(),
        dob: $("#p_dob").val(),
        contact: $("#p_contact").val(),
      }),
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.success) {
          alert("Profile updated successfully ✅");
        } else {
          alert("Update failed ❌: " + (data.message || "Unknown error"));
        }
      })
      .catch(() => alert("Server error ❌"));
  });

  /* =========================
     LOGOUT
  ========================== */

  $("#logoutBtn").on("click", function () {
    localStorage.removeItem("session");
    window.location.href = "login.html";
  });
});
