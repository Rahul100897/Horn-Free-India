(function () {
  "use strict";
  var form = document.getElementById("crm-test-form");
  if (!form) return;
  var attempted = false;
  var busy = false;
  var production = !!hfiCrmTest.isProduction;
  var submitLabel = production ? "Join the movement" : "Submit test & send emails";
  var uncertainMessage = "We could not confirm your submission. Please check your inbox before trying again.";
  // A cached homepage must not share a submission ID between visitors.
  var requestId = form.elements.namedItem("request_id");
  if (requestId && window.crypto && window.crypto.randomUUID) {
    requestId.value = window.crypto.randomUUID();
  }
  var state = form.elements.namedItem("state");
  var country = form.elements.namedItem("country");
  var email = form.elements.namedItem("email");
  email.addEventListener("input", function () {
    email.removeAttribute("aria-invalid");
    email.removeAttribute("aria-describedby");
  });
  var locationStatus = document.getElementById("crm-location-status");
  var stateTouched = false;
  state.addEventListener("change", function () {
    stateTouched = true;
    if (locationStatus) locationStatus.textContent = "Your selected state will be used.";
  });

  async function suggestLocation() {
    if (!state || state.disabled) return;
    try {
      var controller = new AbortController();
      var timer = setTimeout(function () { controller.abort(); }, 6500);
      var response;
      try {
        response = await fetch(hfiCrmTest.ajaxUrl, {
          method: "POST", credentials: "same-origin", signal: controller.signal,
          body: new URLSearchParams({ action: "hfi_crm_test_location", nonce: form.elements.namedItem("nonce").value })
        });
        var result = await response.json();
      } finally {
        clearTimeout(timer);
      }
      // Never override a visitor choice, browser-restored selection or submitted form.
      if (stateTouched || state.value || attempted || busy) return;
      if (!response.ok || !result.success || !result.data) throw new Error("Location unavailable");
      if (result.data.country_code === "IN" && result.data.state) {
        var match = Array.prototype.some.call(state.options, function (option) { return option.value === result.data.state; });
        if (match) {
          country.value = "India";
          state.value = result.data.state;
          if (locationStatus) locationStatus.textContent = "State suggested from your location. Please confirm or change it.";
          return;
        }
      }
      if (locationStatus) locationStatus.textContent = "";
    } catch (error) {
      if (!stateTouched && !state.value && locationStatus) locationStatus.textContent = "";
    }
  }
  suggestLocation();

  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    if (attempted || busy || !form.reportValidity()) return;
    busy = true;
    var button = form.querySelector('[type="submit"]');
    var status = document.getElementById("crm-test-status");
    var duplicateEmail = false;
    button.disabled = true;
    button.textContent = "Submitting…";
    status.textContent = "Please wait. Submit only once.";
    form.setAttribute("aria-busy", "true");
    try {
      var response = await fetch(hfiCrmTest.ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        body: new FormData(form)
      });
      var result = await response.json();
      attempted = result.success || !!(result.data && result.data.attempted);
      if (!response.ok || !result.success) {
        duplicateEmail = !!(result.data && result.data.code === "email_exists");
        if (duplicateEmail) {
          email.setAttribute("aria-invalid", "true");
          email.setAttribute("aria-describedby", "crm-test-status");
        }
        throw new Error(result.data && result.data.message ? result.data.message : uncertainMessage);
      }
      status.textContent = result.data.message;
      button.textContent = "Submitted";
      window.location.assign(hfiCrmTest.thankYouUrl);
    } catch (error) {
      // A lost response is ambiguous: do not automatically resend an email-triggering POST.
      if (!(error instanceof Error) || !error.message) attempted = true;
      if (error instanceof TypeError || error instanceof SyntaxError) attempted = true;
      status.textContent = attempted ? uncertainMessage : (error.message || "Please check your details and try again.");
      button.textContent = attempted ? "Please check your inbox" : submitLabel;
    } finally {
      busy = false;
      form.removeAttribute("aria-busy");
      button.disabled = attempted;
      if (duplicateEmail) email.focus();
      else status.focus();
    }
  });
})();
