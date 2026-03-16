/**
 * Clean CRM JS
 * Handles:
 * - Add Note (AJAX)
 * - Stage Update (AJAX)
 */

document.addEventListener("DOMContentLoaded", function () {
    const token = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute("content");

    /*
    |--------------------------------------------------------------------------
    | Add Note
    |--------------------------------------------------------------------------
    */
    document.querySelectorAll(".add-note").forEach((button) => {
        button.addEventListener("click", function () {
            const dealId = this.dataset.id;
            const input = document.querySelector(
                `.note-input[data-id="${dealId}"]`,
            );
            const note = input.value.trim();

            if (!note) {
                showToast("Please enter a note");
                return;
            }

            fetch("/activities", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({
                    deal_id: dealId,
                    note: note,
                }),
            })
                .then((res) => res.json())
                .then((data) => {
                    if (data.success) {
                        input.value = "";
                        showToast("Note added");
                    }
                })
                .catch(() => {
                    showToast("Error adding note");
                });
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Update Stage
    |--------------------------------------------------------------------------
    */
    document.querySelectorAll(".stage-select").forEach((select) => {
        select.addEventListener("change", function () {
            const dealId = this.dataset.id;
            const stage = this.value;

            fetch(`/deals/${dealId}/stage`, {
                method: "PATCH",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({
                    stage: stage,
                }),
            })
                .then((res) => res.json())
                .then((data) => {
                    showToast("Stage updated");
                })
                .catch(() => {
                    showToast("Error updating stage");
                });
        });
    });
});

/*
|--------------------------------------------------------------------------
| Simple Toast (Temporary)
|--------------------------------------------------------------------------
*/
function showToast(message) {
    alert(message); // later upgrade to UI toast
}
