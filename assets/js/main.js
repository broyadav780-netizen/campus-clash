(() => {
  const storageKey = 'campus-clash-demo-rsvps-v1'
  const eventSearch = document.querySelector('#event-search')
  const eventCategory = document.querySelector('#event-category')
  const eventFee = document.querySelector('#event-fee')
  const eventCount = document.querySelector('#event-count')
  const eventCards = [...document.querySelectorAll('.event-card')]
  const knownEvents = new Set(eventCards.map(card => card.dataset.event))
  const dialog = document.querySelector('#registration-dialog')
  const registrationForm = document.querySelector('#registration-form')
  const successState = document.querySelector('#registration-success')
  const dialogTitle = document.querySelector('#dialog-title')
  const dialogCategory = document.querySelector('#dialog-category')
  const dialogDetails = document.querySelector('#dialog-details')
  const successCopy = document.querySelector('#success-copy')
  const rsvpList = document.querySelector('#rsvp-list')
  const clearButton = document.querySelector('#clear-rsvps')
  let selectedEvent = ''
  let registrations = loadRegistrations()

  function loadRegistrations() {
    try {
      const value = JSON.parse(localStorage.getItem(storageKey) || '[]')
      return Array.isArray(value) ? [...new Set(value.filter(event => typeof event === 'string' && knownEvents.has(event)))] : []
    } catch {
      return []
    }
  }

  function saveRegistrations() {
    try {
      localStorage.setItem(storageKey, JSON.stringify(registrations))
      return true
    } catch {
      return false
    }
  }

  function renderRegistrations() {
    rsvpList.replaceChildren()
    clearButton.hidden = registrations.length === 0
    if (!registrations.length) {
      const empty = document.createElement('p')
      empty.className = 'roster-empty'
      empty.textContent = 'No demo RSVPs saved. Choose an event to try the registration flow.'
      rsvpList.append(empty)
      return
    }

    for (const eventName of registrations) {
      const card = eventCards.find(item => item.dataset.event === eventName)
      const entry = document.createElement('article')
      entry.className = 'rsvp-card'
      const title = document.createElement('strong')
      title.textContent = eventName
      const details = document.createElement('p')
      details.textContent = `Demo RSVP · ${card?.dataset.date || 'Sample schedule'}`
      const remove = document.createElement('button')
      remove.type = 'button'
      remove.className = 'cancel-rsvp'
      remove.textContent = 'Remove'
      remove.setAttribute('aria-label', `Remove demo RSVP for ${eventName}`)
      remove.addEventListener('click', () => {
        const previous = registrations
        registrations = registrations.filter(item => item !== eventName)
        if (saveRegistrations()) renderRegistrations()
        else { registrations = previous; alert('Your browser could not update this local demo list. Check its storage settings and try again.') }
      })
      entry.append(title, details, remove)
      rsvpList.append(entry)
    }
  }

  function filterEvents() {
    const query = eventSearch.value.trim().toLowerCase()
    const category = eventCategory.value
    const fee = eventFee.value
    let visible = 0

    eventCards.forEach(card => {
      const matchesQuery = !query || card.textContent.toLowerCase().includes(query) || card.dataset.event.toLowerCase().includes(query)
      const matchesCategory = category === 'all' || card.dataset.category.toLowerCase() === category
      const isFree = /^free/i.test(card.dataset.fee.trim())
      const matchesFee = fee === 'all' || (fee === 'free' ? isFree : !isFree)
      card.hidden = !(matchesQuery && matchesCategory && matchesFee)
      if (!card.hidden) visible += 1
    })

    document.querySelectorAll('.event-group').forEach(group => {
      group.hidden = !group.querySelector('.event-card:not([hidden])')
    })
    eventCount.textContent = `${String(visible).padStart(2, '0')} OF ${String(eventCards.length).padStart(2, '0')} EVENTS`
  }

  eventSearch.addEventListener('input', filterEvents)
  eventCategory.addEventListener('change', filterEvents)
  eventFee.addEventListener('change', filterEvents)

  eventCards.forEach(card => {
    card.addEventListener('click', () => {
      selectedEvent = card.dataset.event
      dialogTitle.textContent = selectedEvent
      dialogCategory.textContent = `${card.dataset.category} demo RSVP`
      dialogDetails.textContent = `Sample schedule: ${card.dataset.format} · ${card.dataset.date} · ${card.dataset.time} · ${card.dataset.venue} · Entry fee: ${card.dataset.fee}. Use example details only.`
      registrationForm.hidden = false
      successState.hidden = true
      registrationForm.reset()
      dialog.showModal()
    })
  })

  document.querySelector('.close-dialog').addEventListener('click', () => dialog.close())
  dialog.addEventListener('close', () => registrationForm.reset())
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close() })
  registrationForm.addEventListener('submit', event => {
    event.preventDefault()
    if (!registrationForm.reportValidity()) return

    const name = new FormData(registrationForm).get('name').toString().trim()
    registrationForm.reset()
    if (registrations.includes(selectedEvent)) {
      successCopy.textContent = `${selectedEvent} is already saved to this browser's demo RSVP list. No personal details are stored or sent.`
    } else {
      registrations = [...registrations, selectedEvent]
      if (!saveRegistrations()) {
        registrations = registrations.filter(item => item !== selectedEvent)
        alert('Your browser could not save this demo RSVP. Check its storage settings and try again.')
        return
      }
      successCopy.textContent = `Thanks, ${name}. A demo RSVP for ${selectedEvent} was saved on this device. It was not sent to event organizers.`
    }
    registrationForm.hidden = true
    successState.hidden = false
    renderRegistrations()
  })

  clearButton.addEventListener('click', () => {
    const previous = registrations
    registrations = []
    if (saveRegistrations()) renderRegistrations()
    else { registrations = previous; alert('Your browser could not clear the local demo list. Try clearing this site’s storage in browser settings.') }
  })

  window.addEventListener('storage', event => {
    if (event.key === storageKey) {
      registrations = loadRegistrations()
      renderRegistrations()
    }
  })

  filterEvents()
  renderRegistrations()
})()
