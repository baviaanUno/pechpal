document.addEventListener("DOMContentLoaded", () => {
    const canvas = document.querySelector("#signature-canvas");
    const form = document.querySelector("#close-call-form");
    const signatureFile = document.querySelector("#signature-file");
    const signatureError = document.querySelector("#signature-error");
    const clearButton = document.querySelector("#clear-signature");
    const submitButton = document.querySelector("#close-call-submit");
    const context = canvas.getContext("2d");
    let drawing = false;
    let hasSignature = false;

    if (context === null) {
        signatureError.textContent = "Het handtekeningveld wordt niet ondersteund door deze browser.";
        signatureError.hidden = false;
        submitButton.disabled = true;
        return;
    }

    context.strokeStyle = "#0F1B2D";
    context.lineWidth = 3;
    context.lineCap = "round";
    context.lineJoin = "round";

    function point(event) {
        const bounds = canvas.getBoundingClientRect();
        return {
            x: (event.clientX - bounds.left) * canvas.width / bounds.width,
            y: (event.clientY - bounds.top) * canvas.height / bounds.height,
        };
    }

    function showError(text) {
        signatureError.textContent = text;
        signatureError.hidden = false;
        submitButton.disabled = false;
    }

    canvas.addEventListener("pointerdown", (event) => {
        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        const position = point(event);
        context.beginPath();
        context.arc(position.x, position.y, 1.5, 0, Math.PI * 2);
        context.fill();
        context.beginPath();
        context.moveTo(position.x, position.y);
        hasSignature = true;
        signatureError.hidden = true;
    });

    canvas.addEventListener("pointermove", (event) => {
        if (!drawing) {
            return;
        }
        const position = point(event);
        context.lineTo(position.x, position.y);
        context.stroke();
    });

    canvas.addEventListener("pointerup", () => { drawing = false; });
    canvas.addEventListener("pointercancel", () => { drawing = false; });

    clearButton.addEventListener("click", () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        hasSignature = false;
        signatureFile.value = "";
        signatureError.hidden = true;
    });

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        if (!hasSignature) {
            showError("Teken eerst je handtekening.");
            return;
        }

        submitButton.disabled = true;
        canvas.toBlob((blob) => {
            if (blob === null) {
                showError("De handtekening kon niet worden verwerkt. Probeer opnieuw.");
                return;
            }

            try {
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], "signature.png", { type: "image/png" }));
                signatureFile.files = transfer.files;
                form.submit();
            } catch (error) {
                showError("De handtekening kon niet worden verwerkt. Probeer opnieuw.");
            }
        }, "image/png");
    });
});
