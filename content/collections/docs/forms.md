---
id: 6db7a444-d1ed-40e1-98cc-985aa2cc3450
title: Forms
blueprint: built_with_topic
slug: forms
position: 5
standfirst: The local demo enquiry has labelled fields, server-side validation and a local-host gate.
show_form_routes: true
notes:
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "A form used for demonstration"
  - type: paragraph
    content:
    - type: text
      text: "The Pink Pincer is a fictional pub, and its enquiry journey is a site demonstration. The form shows how a visitor might describe a room, event or general question, but submitting it cannot create a real reservation or confirm that anyone is available. The visible fields and response screen are part of the example workflow. This build note explains the structure behind that workflow so a reviewer can see what the site checks, where the route lives and why a form needs more than a button that appears to work."
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "What a visitor can enter"
  - type: paragraph
    content:
    - type: text
      text: "The demo asks for an enquiry type, a name, an email address and a message. A preferred date can be supplied, but it is optional. The message gives room for context without requiring a visitor to place private details in a rigid set of fields. A link from a sample room or event can select a relevant type in the form, yet the visitor still sees and can review the choice. These fields are examples of a concise enquiry, not a claim that the fictional pub accepts bookings, sells tickets or has staff assigned to respond."
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "Labels and errors in the page"
  - type: paragraph
    content:
    - type: text
      text: "Each visible control has a label so its purpose is understandable while reading or using assistive technology. When a submitted value fails a check, the page places the error with the field so the visitor can correct it. The form keeps the information already entered where appropriate, reducing the need to start again. These details matter because a form is a sequence of decisions, not simply a set of boxes. A real service should also test that wording, keyboard order, focus and error messages work for the people who will use it."
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "Checks on the server"
  - type: paragraph
    content:
    - type: text
      text: "The handler checks the submitted values again after the browser sends them. It requires an allowed enquiry type, a name, a valid email address and a message of reasonable length; if a date is present, it checks the date format and that it is not in the past. Browser hints can help someone fill in a form, but they cannot be the final authority because a request can be sent without using the page. The server-side checks make the example route predictable and give the page specific errors to show when a value needs attention."
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "Limiting automated requests"
  - type: paragraph
    content:
    - type: text
      text: "The demonstration includes several checks around a submission: a hidden honeypot field, a request limit, a one-use form nonce and a configured Turnstile verification. These measures are there to reduce simple automated or repeated posts, not to promise that every unwanted message can be stopped. The route refuses requests when its local-host gate or required verification setup is unavailable. The page should therefore be read as an implementation example rather than a public contact service whose delivery is guaranteed. Security checks can also fail for legitimate visitors, so the error path matters."
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "What happens after submit"
  - type: paragraph
    content:
    - type: text
      text: "A valid demo request receives a reference and returns to the enquiry page with a success state. The controller attempts to send an email to its configured recipient, and records a mail failure in the application log. A success state in this demonstration does not prove that a real venue received a request or will act on it. It certainly does not confirm a booking. Before a live business could rely on a similar flow, it would need an agreed recipient, tested delivery, a response process and clear wording about what the visitor should expect next."
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "Why this note shows a route"
  - type: paragraph
    content:
    - type: text
      text: "The route list on this page is read from the application, so the displayed POST path and handler describe the current code rather than a copied diagram. It identifies where the request enters the site; it does not display submitted names, messages or server settings. The form page, handler and tests each have a different role: the page guides a visitor, the handler checks and processes input, and the tests exercise expected success and failure cases. Keeping that boundary visible helps an editor understand what can be changed as content and what needs development review."
  - type: heading
    attrs:
      level: 2
    content:
    - type: text
      text: "No real bookings"
  - type: paragraph
    content:
    - type: text
      text: "This forms note and the enquiry page belong to a fictional demonstration. The Pink Pincer has no real tables, events or staff to allocate, and the form is not a booking channel. If the example were adapted for a real venue, its copy, recipient, privacy information, delivery, spam controls and operational handoff would all need checking against that venue. Here the useful result is a readable example of a guarded form route and its surrounding content. Visitors should not rely on any submitted date or message as an arrangement with a pub."
updated_at: 1796587956
---
