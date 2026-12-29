(function () {
  "use strict";
  var form = document.getElementById("crm-test-form");
  if (!form) return;
  var attempted = false;
  var busy = false;
  form.addEventListener("submit", async function (event) {
    event.preventDefault();
    if (attempted || busy || !form.reportValidity()) return;
    busy = true;
    var button = form.querySelector('[type="submit"]');
    var status = document.getElementById("crm-test-status");
    button.disabled = true;
    button.textContent = "Submitting to CRM…";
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
        throw new Error(result.data && result.data.message ? result.data.message : "The request could not be confirmed. Check the CRM before retrying.");
      }
      status.textContent = result.data.message;
      button.textContent = "Test submitted";
    } catch (error) {
      // A lost response is ambiguous: do not automatically resend an email-triggering POST.
      if (!(error instanceof Error) || !error.message) attempted = true;
      if (error instanceof TypeError || error instanceof SyntaxError) attempted = true;
      status.textContent = attempted ? (error.message || "Check the CRM before retrying.") : error.message;
      button.textContent = attempted ? "Check CRM before another test" : "Submit test & send emails";
    } finally {
      busy = false;
      form.removeAttribute("aria-busy");
      button.disabled = attempted;
      status.focus();
    }
  });
})();
