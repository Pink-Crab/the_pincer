---
id: 584d920f-06c2-46ac-8f08-e9ab54d0f961
blueprint: event
title: 'Q&A with Glynn Quelch'
eyebrow: 'Pub diary / Fictional Q&A'
summary: 'A made-up Q&A on a fictional date about how the box took this site from plan to build. Nobody can attend.'
starts_at: '2027-02-10 19:30'
repeats: none
room: 086a4678-2684-46fb-a0d2-cb382427c21b
image: the-snug-fireside.jpg
practical_heading: 'Questions, answered from the build record.'
practical_details:
  -
    type: paragraph
    content:
      -
        type: text
        text: 'This Q&A never happens. The date above is made up, there are no tickets and nobody can turn up. Glynn Quelch of PinkCrab has not said any of the answers below. Each one comes from the record of how this site was actually made.'
  -
    type: heading
    attrs:
      level: 3
    content:
      -
        type: text
        text: 'Who planned the site?'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'MultiVac, the AI assistant in the in-a-box.online box. It went through the supplied pub designs artboard by artboard, then wrote the plan in Planning (the box runs Trilium Notes for that) before any code. The plan covers the page map, the content model, the build order and the tests the work had to pass.'
  -
    type: heading
    attrs:
      level: 3
    content:
      -
        type: text
        text: 'Who built it?'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'MultiVac again, on the box’s own dev server. It made the Statamic collections, blueprints and templates on a feature branch, with automated tests for repeating event dates, the enquiry form, image uploads and security headers.'
  -
    type: heading
    attrs:
      level: 3
    content:
      -
        type: text
        text: 'Can the pub staff change it?'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'Yes. Every menu, event and room is an entry in Statamic’s control panel, and live preview shows a change before it goes public. This Q&A is one of those entries, so an editor can move it, rename it or take it down.'
  -
    type: heading
    attrs:
      level: 3
    content:
      -
        type: text
        text: 'How was it checked?'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'Pages were opened in a browser at desktop and phone widths, the logs were read after each pass, and the code was scored against PinkCrab’s written site rules. What the reviews found was fixed on the same branch.'
  -
    type: heading
    attrs:
      level: 3
    content:
      -
        type: text
        text: 'What would the box do for a real pub?'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'Carry on past the build. It can deploy to the pub’s host after a dry run. Before an rsync or SFTP deploy to production it backs up what’s about to change, and if that backup fails nothing goes out unless the owner says so. It can run search and AI search checks over time, and draft emails and social posts. Nothing goes live and no email goes out until the owner says yes.'
  -
    type: heading
    attrs:
      level: 3
    content:
      -
        type: text
        text: 'And what hasn’t happened here?'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'The Pincer has never left the dev box. There is no host, no mailing list and no calendar behind it, because it’s a demo. Its only backup is one copy of the dev site, taken by hand. The '
      -
        type: text
        marks:
          -
            type: link
            attrs:
              href: 'statamic://entry::e90bd653-bcab-43f9-bd63-6e03a8970963'
              rel: null
              target: null
              title: null
        text: 'Built with Statamic page'
      -
        type: text
        text: ' has the fuller story, with the parts of the site you can open.'
cta_heading: 'Questions of your own?'
cta_text: 'This Q&A is fictional and isn’t bookable. The demo form shows how a real enquiry would work.'
---
