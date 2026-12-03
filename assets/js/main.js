const eventSearch = document.querySelector("#event-search");
    const eventCategory = document.querySelector("#event-category");
    const eventFee = document.querySelector("#event-fee");
    const eventCount = document.querySelector("#event-count");
    const eventCards = [...document.querySelectorAll(".event-card")];

    function filterEvents() {
      const query = eventSearch.value.trim().toLowerCase();
      const category = eventCategory.value;
      const fee = eventFee.value;
      let visible = 0;

      eventCards.forEach((card) => {
        const matchesQuery = !query || card.textContent.toLowerCase().includes(query) || card.dataset.event.toLowerCase().includes(query);
        const matchesCategory = category === "all" || card.dataset.category.toLowerCase() === category;
        const isFree = /^free/i.test(card.dataset.fee.trim());
        const matchesFee = fee === "all" || (fee === "free" ? isFree : !isFree);
        card.hidden = !(matchesQuery && matchesCategory && matchesFee);
        if (!card.hidden) visible += 1;
      });

      document.querySelectorAll(".event-group").forEach((group) => {
        group.hidden = !group.querySelector(".event-card:not([hidden])");
      });
      eventCount.textContent = `${String(visible).padStart(2, "0")} OF ${String(eventCards.length).padStart(2, "0")} EVENTS`;
    }

    eventSearch.addEventListener("input", filterEvents);
    eventCategory.addEventListener("change", filterEvents);
    eventFee.addEventListener("change", filterEvents);

    const dialog = document.querySelector("#registration-dialog");
    const registrationForm = document.querySelector("#registration-form");
    const successState = document.querySelector("#registration-success");
    const dialogTitle = document.querySelector("#dialog-title");
    const dialogCategory = document.querySelector("#dialog-category");
    const dialogDetails = document.querySelector("#dialog-details");
    const successCopy = document.querySelector("#success-copy");
    let selectedEvent = "";

    document.querySelectorAll(".event-card").forEach((card) => {
      card.addEventListener("click", () => {
        selectedEvent = card.dataset.event;
        dialogTitle.textContent = selectedEvent;
        dialogCategory.textContent = card.dataset.category + " registration";
        dialogDetails.textContent = "Sample schedule: " + card.dataset.format + " · " + card.dataset.date + " · " + card.dataset.time + " · " + card.dataset.venue + " · Entry fee: " + card.dataset.fee + ". Tell us who's playing.";
        registrationForm.hidden = false;
        successState.hidden = true;
        registrationForm.reset();
        dialog.showModal();
      });
    });

    document.querySelector(".close-dialog").addEventListener("click", () => dialog.close());
    dialog.addEventListener("click", (event) => {
      if (event.target === dialog) dialog.close();
    });
    registrationForm.addEventListener("submit", (event) => {
      event.preventDefault();
      if (!registrationForm.reportValidity()) return;
      const name = new FormData(registrationForm).get("name").toString().trim();
      registrationForm.hidden = true;
      successState.hidden = false;
      successCopy.textContent = "Thanks, " + name + "! Your " + selectedEvent + " registration is ready for the event team. This demo has not sent your details.";
    });
