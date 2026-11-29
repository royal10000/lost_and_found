async function updateStatus(element, options = {}) {
  const id = element.dataset.id;
  const status = element.value;
  const row = element.closest(options.rowSelector || "tr");

  try {
    const response = await fetch(options.url || window.location.href, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: new URLSearchParams({
        changeReportStatus: 1,
        csrf_token: document.querySelector('meta[name="csrf-token"]').content,
        id: id,
        status: status,
      }),
    });

    if (!response.ok) throw new Error('Request failed');
    const result = await response.json();

    if (result.success) {
      if (options.removeOnSuccess && row) {
        row.remove();
      }

      if (options.onSuccess) {
        options.onSuccess(result, row);
      }
    } else {
      if (options.onFailure) {
        options.onFailure(result, row);
      }
      alert(options.errorMessage || "Update failed");
    }
  } catch (error) {
    alert('Could not update the report. Refresh the page and try again.');
    window.location.reload();
  }
}
