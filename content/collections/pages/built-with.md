---
id: e90bd653-bcab-43f9-bd63-6e03a8970963
title: 'Built with Statamic'
blueprint: page
template: built-with/index
standfirst: 'A fictional pub, a real Statamic site, and the assistant that planned and built it.'
meta_description: 'Explore a Statamic demo built by MultiVac for PinkCrab, with its real collections, blueprints, Bard sets and publishing workflow explained.'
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
              href: 'https://in-a-box.online/?utm_source=pinkpincer&utm_medium=referral&utm_campaign=statamic-demo'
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
              href: 'https://pinkcrab.co.uk/?utm_source=pinkpincer&utm_medium=referral&utm_campaign=statamic-demo'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ', a Nottinghamshire team of web developers, engineers and sysadmins, is the company behind the box and this demo.'
  -
    type: paragraph
    content:
      -
        type: text
        text: "This Statamic demonstration site was built by PinkCrab. For a plain account of the builder and the tools behind it, see "
      -
        type: text
        text: "PinkCrab’s Statamic site builder"
        marks:
          -
            type: link
            attrs:
              href: 'https://in-a-box.online/webdev/sites/statamic/'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ". The Pink Pincer remains a fictional pub with no real bookings."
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
        text: 'What MultiVac did on this site'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'Everything in this list was done for the Pincer by the assistant, on the box, with each step tracked as a task on the box’s own board.'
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
                text: 'The supplied pub designs were inventoried artboard by artboard. They became a plan in Planning (Trilium Notes on the box), with a page map, a content model, a build order and acceptance tests, before any code was written.'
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
                text: 'Statamic collections and blueprints for menus, events, rooms, people and monthly notes, with Antlers templates and menu dishes as Bard sets. Events can repeat or skip a night, and there’s a demo enquiry form and upload rules for the photographs. It all sits on a feature branch with automated tests.'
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
                text: 'Pages were loaded in a browser at desktop and phone widths, the application logs were read afterwards, and the work was scored against PinkCrab’s written site rules. The problems those reviews found were fixed on the same branch.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Writing. '
              -
                type: text
                text: 'The copy on this page was checked against PinkCrab’s house voice rules, and each claim on it against the site’s code and the box’s own tools.'
  -
    type: heading
    attrs:
      level: 2
    content:
      -
        type: text
        text: 'What the box does for a real site'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'The Pincer stops at the dev box because it’s a demo. On a client’s real site the same assistant carries on past the build, into launch, upkeep, search and marketing, and the owner approves anything that goes out.'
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
                text: 'Launching. '
              -
                type: text
                text: 'It deploys to the client’s own host by rsync, SFTP or git, only after a passing dry run of the same release. Before an rsync or SFTP deploy to production, it backs up the files the deploy will change to the box’s backup storage, and the database too when it can reach the host over ssh. If that backup fails, nothing goes out unless the owner says so. A git deploy copies nothing first, and every deploy can be rolled back.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Looking after it. '
              -
                type: text
                text: 'It pulls updates and runs the site’s own tests, plus the box’s checks for accessibility, broken links, security headers, HTML and Lighthouse. Fixes go on a branch for the owner to approve.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Content. '
              -
                type: text
                text: 'It edits pages and entries through the CMS like any other editor, and drafts copy in the owner’s voice, checked against rules the box learns from their own writing.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Being found. '
              -
                type: text
                text: 'The SEO and GEO tool checks pages, rankings and whether AI search engines cite the site, keeps the results over time and files suggested changes for a person to approve.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Marketing. '
              -
                type: text
                text: 'It drafts email campaigns and schedules social posts through the services the owner connects, such as Mailchimp, Brevo, Facebook, Instagram and LinkedIn. Every email waits for the owner’s approval before it’s sent.'
      -
        type: list_item
        content:
          -
            type: paragraph
            content:
              -
                type: text
                text: 'Measuring. '
              -
                type: text
                text: 'It reads Search Console and Google Analytics or Umami next to the SEO results, so a change can be judged by what visitors actually did.'
  -
    type: paragraph
    content:
      -
        type: text
        text: 'MultiVac edited the Pincer’s pages and entries through the CMS, wrote the made-up talk listing as an event entry and tested the pages on the dev box, as the list above says. Its dev site has a backup too. The box backs a dev site up whenever the owner asks, and can do it automatically every night and after a big change. The '
      -
        type: text
        text: 'made-up talk night in the pub diary'
        marks:
          -
            type: link
            attrs:
              href: 'statamic://entry::584d920f-06c2-46ac-8f08-e9ab54d0f961'
              rel: null
              target: null
              title: null
      -
        type: text
        text: ' tells the same story as a pub listing.'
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
updated_at: 1796587956
---
