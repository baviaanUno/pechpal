document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector("#close-call-form");
    if (!form) {
        return;
    }

    const pictureInput = document.querySelector("#closure-picture");
    const pictureName = document.querySelector("#closure-picture-name");
    const canvas = document.querySelector("#signature-pad");
    const signatureInput = document.querySelector("#signature-data");
    const signatureStatus = document.querySelector("#signature-status");
    const clearButton = document.querySelector("#clear-signature");
    const context = canvas.getContext("2d");

    if (context === null) {
        signatureStatus.textContent = "Handtekening tekenen wordt niet ondersteund in deze browser.";
        form.querySelector('button[type="submit"]').disabled = true;
        return;
    }

    context.strokeStyle = "#0F1B2D";
    context.fillStyle = "#0F1B2D";
    context.lineWidth = 5;
    context.lineCap = "round";
    context.lineJoin = "round";

    let drawing = false;
    let hasSignature = false;

    pictureInput.addEventListener("change", () => {
        const file = pictureInput.files[0];
        pictureName.textContent = file ? file.name : "Nog geen foto gekozen";
    });

    canvas.addEventListener("pointerdown", (event) => {
        if (event.pointerType === "mouse" && event.button !== 0) {
            return;
        }
        event.preventDefault();
        canvas.setPointerCapture(event.pointerId);
        const point = getCanvasPoint(event);
        context.beginPath();
        context.arc(point.x, point.y, context.lineWidth / 2, 0, Math.PI * 2);
        context.fill();
        context.beginPath();
        context.moveTo(point.x, point.y);
        drawing = true;
        hasSignature = true;
        signatureStatus.textContent = "Handtekening toegevoegd.";
    });

    canvas.addEventListener("pointermove", (event) => {
        if (!drawing) {
            return;
        }
        event.preventDefault();
        const point = getCanvasPoint(event);
        context.lineTo(point.x, point.y);
        context.stroke();
    });

    ["pointerup", "pointercancel", "lostpointercapture"].forEach((eventName) => {
        canvas.addEventListener(eventName, () => {
            drawing = false;
            context.closePath();
        });
    });

    clearButton.addEventListener("click", () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        signatureInput.value = "";
        hasSignature = false;
        signatureStatus.textContent = "Teken een handtekening in het vak.";
        canvas.focus();
    });

    form.addEventListener("submit", (event) => {
        if (!hasSignature) {
            event.preventDefault();
            signatureStatus.textContent = "Teken eerst een handtekening.";
            canvas.focus();
            return;
        }

        signatureInput.value = canvas.toDataURL("image/png");
        if (!window.confirm("Weet je zeker dat je deze oproep wilt afsluiten?")) {
            event.preventDefault();
        }
    });

    function getCanvasPoint(event) {
        const bounds = canvas.getBoundingClientRect();
        return {
            x: Math.max(0, Math.min(canvas.width, (event.clientX - bounds.left) * canvas.width / bounds.width)),
            y: Math.max(0, Math.min(canvas.height, (event.clientY - bounds.top) * canvas.height / bounds.height)),
        };
    }
});
