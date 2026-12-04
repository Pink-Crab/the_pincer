---
id: e90bd653-bcab-43f9-bd63-6e03a8970963
title: 'Built with Statamic'
blueprint: page
template: built-with/index
eyebrow: 'How this demo was made'
standfirst: 'A fictional pub, a real Statamic site, and the assistant that planned and built it.'
meta_description: 'A Statamic example site: a fictional pub planned and built by MultiVac, the AI assistant in the in-a-box.online box, with its real collections, blueprints and Bard sets explained.'
content:
  -
    type: heading
    attrs:
      level: 2
    content:
      -
        type: text
        text: 'A pub that does not exist, on a Statamic site that does'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'The Pink Pincer is made up: the pub, the people, the menus and the Thursday quiz. The website is real. It is a '
      -
        type: text
        text: Statamic
        marks:
          -
            type: link
            attrs:
              href: 'https://statamic.com'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ' site that was planned and built by MultiVac, the AI assistant in the '
      -
        type: text
        text: in-a-box.online
        marks:
          -
            type: link
            attrs:
              href: 'https://in-a-box.online'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ' box, using the same web development tools the box gives to anyone who runs one. '
      -
        type: text
        text: PinkCrab
        marks:
          -
            type: link
            attrs:
              href: 'https://pinkcrab.co.uk'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ' is the company behind the box and this demo.'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'Everything in the build notes further down is read from the site as it stands, so if an editor adds a field, a collection or a page, those notes change with it. You can also wander back to the '
      -
        type: text
        text: menus
        marks:
          -
            type: link
            attrs:
              href: 'statamic://entry::d3ef0fec-67bd-40b9-a2b2-d73ff596ce01'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ', the '
      -
        type: text
        text: 'what’s on list'
        marks:
          -
            type: link
            attrs:
              href: 'statamic://entry::fc0ec227-f814-4f6c-b5ce-fb3e1dc1680a'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ' or the '
      -
        type: text
        text: rooms
        marks:
          -
            type: link
            attrs:
              href: 'statamic://entry::2be50722-c4ea-49e1-a558-993d2e7d6847'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ' to see the same content as a visitor would.'
  -
    type: heading
    attrs:
      level: 2
    content:
      -
        type: text
        text: 'What was actually done here'
  -
    type: bullet_list
    content:
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Planning. '
              -
                type: text
                text: 'The supplied pub designs were inventoried and turned into a page-by-page plan before any code was written.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Building. '
              -
                type: text
                text: 'Statamic collections and blueprints for menus, events, rooms, people and monthly notes; Antlers templates; menu dishes as Bard sets; events that repeat; and upload rules for the photographs. The work sits on a feature branch and is covered by automated tests.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Checking. '
              -
                type: text
                text: 'Pages were loaded in a browser at desktop and phone widths, the application logs were read afterwards, and the work was scored against PinkCrab’s written site rules.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Editing safely. '
              -
                type: text
                text: 'Statamic’s live preview shows an editor a changed entry as a visitor would see it, while the public page stays as it was. Revisions keep a draft working copy apart from the published entry.'
  -
    type: heading
    attrs:
      level: 2
    content:
      -
        type: text
        text: 'What the box can also do, not yet done for this demo'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'These are things the box can do for a site it looks after. None of them has been done for the Pincer, and nothing here claims otherwise.'
  -
    type: bullet_list
    content:
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Backups. '
              -
                type: text
                text: 'Backups are a feature of the box, but this box has no backup storage set up and no recorded backup, so no backup of this demo has been taken and none is promised.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Support and updates. '
              -
                type: text
                text: 'It can pull changes, run a site’s tests and check security headers and files that should not be public. Beyond the build itself, no maintenance has been carried out on this site.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Optimising. '
              -
                type: text
                text: 'It can run accessibility and search checks and suggest changes for an owner to approve. Image sizes here come from Statamic’s Glide presets; no search tuning has been done.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Going public. '
              -
                type: text
                text: 'Moving a site to staging or a live host is always the owner’s decision. This page makes no claim that the demo has been deployed.'
  -
    type: heading
    attrs:
      level: 2
    content:
      -
        type: text
        text: 'The real structures, read from the site'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'Each build note below opens one part of the site and shows its route, its collection tree, the blueprint field handles and any Bard sets, all read from Statamic when the page loads.'
---
