<?php
declare(strict_types=1);

return json_decode(<<<'JSON'
[
  {
    "slug": "merge-two-spf-records",
    "category": "Email authentication",
    "title": "How to fix two SPF records on the same domain",
    "intro": "You add a new newsletter service and paste its SPF record into DNS. The record was copied correctly, but mail starts returning an SPF error. Look for another TXT record beginning with v=spf1 at the same name. It may belong to the provider that already handles your company’s everyday mail.",
    "sections": [
      [
        "Decide which name you’re fixing",
        "Start with the domain used for the envelope sender on a real test message. A setup sheet might tell you to add something at the root, while the provider actually sends mail with a bounce address on a subdomain. A record for example.com and a record for bounce.example.com can coexist. The problem is two SPF policies at the exact name being evaluated.",
        "Open the DNS editor and export or copy the current values. TXT records for domain ownership, email services, and unrelated applications may appear next to SPF. Leave those alone. Collect all the entries starting with v=spf1 and identify what currently depends on each one before you edit."
      ],
      [
        "Build one policy that still serves both senders",
        "Suppose the existing policy authorizes the office mail provider and the new one adds the newsletter platform. Take the authorized mechanisms from the services you actually use, put them into a single policy, and keep the ending qualifier your organization intends. Do not simply concatenate the two full records. The version belongs at the beginning, and mechanisms after a matching all will never be reached.",
        "Watch for settings that are harder to combine, especially redirect or existing exclusions. If two provider instructions conflict, confirm which service needs that identity. Sometimes the clean solution is to use a dedicated bounce subdomain for the newsletter, with its own policy and the provider’s supported setup."
      ],
      [
        "A before-and-after example",
        "Suppose example.com has one record for the office provider and a second for a campaign provider, both ending in ~all. Put the two providers’ authorized includes into the intended single policy and keep one final ~all while you test. If either provider asks you to use redirect instead of include, stop and review how it expects the domain to be configured. The two instructions are not interchangeable."
      ],
      [
        "Verify with DNS and a real message",
        "After saving, look up the exact domain again and wait for cached records to age out if a resolver still returns the old answer. Send one ordinary test from each authorized source to an inbox you control. Read its authentication results and compare the evaluated domain with the name you changed. Save the before and after values alongside the two test results so the person who adds the next service can see why each authorization exists."
      ]
    ],
    "related": "/free-tools/spf-record-checker/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 7208 · Sender Policy Framework",
        "https://www.rfc-editor.org/rfc/rfc7208.html"
      ]
    ]
  },
  {
    "slug": "spf-dns-lookup-budget",
    "category": "Email authentication",
    "title": "Why an SPF record can hit the DNS lookup limit",
    "intro": "An SPF record can be short and still spend its DNS lookup budget. A single include may lead to several other policies, each with its own mechanisms. The number of characters in the record tells you little about how much work a receiver has to do when it evaluates a message.",
    "sections": [
      [
        "Trace the policy in the order SPF evaluates it",
        "Use the envelope sender domain from the failing message. Find its policy and list the mechanisms that trigger additional DNS work, including include, a, mx, exists, ptr, and redirect. Look through nested includes too. The SPF specification caps evaluated DNS-querying terms at ten. Terms such as ip4 and ip6 do not add to this particular limit.",
        "Evaluation order matters. A send that matches an early mechanism may finish before it reaches a chain of includes. A different source can walk farther through the same policy and fail. If two services disagree about whether SPF passes, note which source IP and envelope domain each test used."
      ],
      [
        "Take out yesterday’s providers before flattening anything",
        "Ask the team which systems still send mail for the domain. A retired ticketing system or an old invoicing vendor can leave a long chain behind. Removing a verified obsolete authorization makes the policy easier to understand. A provider may also support a dedicated bounce domain, which lets you keep two active services on separate SPF identities.",
        "Replacing vendor includes with IP addresses can make lookups cheaper at first. The trade-off is maintenance when vendors add or retire IPs. Only manage static entries you can keep accurate, and put the owner and update procedure in the same place as the configuration."
      ],
      [
        "A short record with an expensive path",
        "Consider a top-level policy with two includes. The first vendor’s policy leads to two more domains, and the second leads to four. Once you count what those policies evaluate in turn, the budget can disappear quickly. Give the owner of each provider a copy of the dependency list. They can often say which of those domains are still necessary, saving you from guesswork at the DNS editor."
      ],
      [
        "Check the route that actually failed",
        "Run another test from the source that produced the error and inspect both the SPF result and the evaluated identity. A lookup against the root domain alone won’t tell you whether a third-party bounce domain passed. If the test still fails, bring the exact result, sending service, and policy chain to the administrator. That gives them something precise to fix instead of encouraging a series of changes to an unrelated record.",
        "Keep a list of which policy was evaluated for each test IP. This helps the team explain why a regional sending server failed when a test from the main data center still passed the same record."
      ]
    ],
    "related": "/free-tools/spf-record-checker/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 7208 · Sender Policy Framework",
        "https://www.rfc-editor.org/rfc/rfc7208.html"
      ]
    ]
  },
  {
    "slug": "find-dkim-selector",
    "category": "Email authentication",
    "title": "How to find the DKIM selector for an email",
    "intro": "A DNS dashboard shows three possible DKIM records, and the provider tells you to check a selector. Find a message from the stream you care about, then look at its DKIM-Signature header. That’s where you can see which selector and signing domain were used for that particular message.",
    "sections": [
      [
        "Start with a fresh sample",
        "Send a test using the same product and From address as the message you’re troubleshooting. A newsletter, password reset, and human reply from the same domain may be signed by separate services. Open the received message’s original headers, using a mailbox you control. In Gmail, the message’s menu has a Show original option.",
        "Find DKIM-Signature. The d= value is the signing domain and the s= value is the selector. If you see d=news.example.com and s=blue, the lookup name is blue._domainkey.news.example.com. Using example.com instead of news.example.com would check a different DNS name."
      ],
      [
        "Read both the key lookup and the message result",
        "Your DNS provider may publish the key directly as TXT or publish a CNAME leading to a record maintained by the sending service. The important part is whether a valid key can be found for the name the message used. Compare the lookup with the receiver’s Authentication-Results header, which can tell you whether DKIM actually passed for that signature.",
        "Some messages have two signatures. One might belong to the provider and one to the organization whose address is in From. Check the d= and s= pair on each before deciding a key is missing. For DMARC, pay attention to whether a passing signing domain aligns with From."
      ],
      [
        "If the selector exists but the key is empty",
        "A DKIM record with an empty p= value indicates a revoked key. An older message may still show the selector that was in use when it left the sender. Check a new sample before asking a provider to restore anything. If the new message uses the revoked selector too, send the administrator the public DNS answer and the new message’s identification details."
      ],
      [
        "Leave a reproducible record",
        "Keep the provider, message stream, signing domain, selector and test date in your notes. You can share those public DNS values with a teammate without forwarding a real customer message. If the provider later rotates keys, a fresh sample will show which selector it has started using. This is more dependable than assuming a familiar name such as default or selector1 is still current.",
        "If you have only a screenshot of the message, ask for its original header through a controlled support channel. A screenshot of the From address can’t tell you which service signed it. Record the selector from a fresh sample before you ask a DNS administrator for a change."
      ]
    ],
    "related": "/free-tools/dkim-record-checker/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 6376 · DomainKeys Identified Mail",
        "https://www.rfc-editor.org/rfc/rfc6376.html"
      ],
      [
        "Gmail · Open full message headers",
        "https://support.google.com/mail/answer/29436?hl=en"
      ]
    ]
  },
  {
    "slug": "rotate-dkim-signing-keys",
    "category": "Email authentication",
    "title": "Rotate a DKIM key without breaking mail in flight",
    "intro": "A DKIM key change often fails in the brief interval between changing the signer and publishing the key. Arrange the work so receivers can find a public key before they see messages signed with it. A second selector makes it possible to do that while the old selector keeps working.",
    "sections": [
      [
        "Publish the new selector early",
        "Find out whether your sending service rotates keys for you or expects you to add a record first. Save the existing public DNS entry and note which message streams sign with it. Then publish the new record under the new selector exactly as the provider specifies. Check that the public answer resolves, including any CNAME target.",
        "DNS caches affect both new and old answers. A lookup made immediately after an edit can return the previous state or a cached negative response. Confirm with a fresh lookup before moving the signer. Keep the change window flexible enough to wait if the new selector is still unavailable."
      ],
      [
        "Change the signer and check several streams",
        "Once the provider starts signing with the new selector, send a sample through each affected stream. A receipt service and a newsletter platform may have separate controls even when they use the same From domain. Check the received headers for the new s= value, the expected d= value, and a passing DKIM result. Also check DMARC alignment where it matters.",
        "Record messages that still use the older selector. A queue may contain messages signed earlier, or a second sender might still be using it. Those are different situations. Ask the sending provider how long queued messages and retries can remain in flight before you remove an old public key."
      ],
      [
        "If the new record is split into pieces",
        "Long TXT values can appear as several quoted strings in a DNS editor. DNS can hold those strings within one TXT record. The receiver reconstructs the value in order. Follow the provider’s instructions for your editor, then inspect the public answer to make sure it came back as one logical key. Several separate TXT records at the same selector can create a different result."
      ],
      [
        "Retire the old record when you have evidence",
        "Keep the old key available during the overlap, unless the change is incident response to a compromised private key and the organization needs to revoke it promptly. After the change is stable, remove the old record according to the provider’s rotation plan. Leave a dated note with the old and new selectors, the public check, the sample results, and who owns the next rotation. If a report later shows the old selector, you’ll be able to tell whether it predates the retirement."
      ]
    ],
    "related": "/free-tools/dkim-record-checker/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 6376 · DomainKeys Identified Mail",
        "https://www.rfc-editor.org/rfc/rfc6376.html"
      ]
    ]
  },
  {
    "slug": "start-reading-dmarc-aggregate-reports",
    "category": "Email authentication",
    "title": "How to read your first DMARC aggregate report",
    "intro": "A DMARC aggregate report can be hard to recognize as a report. The email may arrive with a compressed attachment and a machine-readable file full of counts, policy results, IP addresses, and domains. Start by asking which services are sending mail with your domain in From and whether the expected ones align.",
    "sections": [
      [
        "Build a map of senders you recognize",
        "Write down the services responsible for staff mail, receipts, newsletters, support, and any forms that send notifications. Match each one against a received test message from that service. Capture the visible From domain, envelope identity, and DKIM signing domain. That gives you a way to read the aggregate data that’s better than guessing from an IP owner.",
        "An aggregate row summarizes a group observed by one reporter during a time window. A count of 100 is the number of messages reported for that row. It does not mean 100 people opened them, 100 mailboxes were reachable, or 100 unique senders were involved."
      ],
      [
        "Give unfamiliar traffic a place to go",
        "Put rows into recognizable, expected but misaligned, or unidentified sources. A small service with a copied default sender configuration can be legitimate but fail alignment. Forwarding can explain some changes in observed authentication. Check the related test headers and ask the administrator before adding a source to an allowlist or treating it as misuse.",
        "Keep the source IP, relevant domains, count, reporting dates and authentication outcome together. If a row points to an inactive vendor, confirm the service is really retired before removing a dependency. Look for patterns across more than one report and remember that reporting coverage varies across receivers."
      ],
      [
        "What a useful handoff looks like",
        "You might give your team a table with the reporter, dates, sending service, message count, and what you still need to confirm. Put the largest unexpected sources at the top. Keep the raw report in a controlled location and link it from the notes. That preserves the evidence while letting a teammate investigate without reading every row of XML."
      ],
      [
        "Use the report when planning a policy change",
        "A monitoring policy can give you evidence before stricter handling. Resolve the expected senders that fail alignment and repeat a few representative tests. A report that looks tidy on a slow weekend may miss a billing batch that only goes out on weekdays. Observe a meaningful interval for your own sending calendar.",
        "The DNS lookup tells you which policy is published directly on a domain. The report tells you what a participating receiver observed across a period. Keep both with the change record so another person can see the policy and the evidence behind it."
      ]
    ],
    "related": "/free-tools/dmarc-record-checker/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 9989 · DMARC",
        "https://www.rfc-editor.org/info/rfc9989"
      ],
      [
        "Gmail email sender guidelines",
        "https://support.google.com/mail/answer/81126"
      ]
    ]
  },
  {
    "slug": "header-from-vs-envelope-sender",
    "category": "Email authentication",
    "title": "The From address and envelope sender have different jobs",
    "intro": "A customer sees orders@example.com in From, while the mail system reports a bounce identity on a different subdomain. Both can be correct. The address people see, the return path that handles bounces, and the address that receives replies are separate parts of the same send.",
    "sections": [
      [
        "Match each address to the work it does",
        "The visible From identifies the author shown by a mail app. Reply-To, when present, gives the app the address to use for an ordinary reply. The SMTP envelope sender gives the receiving system a return destination for delivery errors. On a delivered message, the Return-Path header can show the final envelope sender as recorded by the receiving system.",
        "A storefront might send receipts with From orders@example.com, route replies to help@example.com, and use a provider-managed bounce address at receipts-bounce.example.com. That arrangement keeps customers pointed at support and gives the sending platform somewhere to record failed deliveries."
      ],
      [
        "Follow the evaluated identity when mail fails authentication",
        "SPF evaluates the SMTP identity, typically the envelope sender for an ordinary message. Looking up SPF at the visible From name can send you to the wrong place. In the received test, look for the domain reported in the SPF result and compare it with Return-Path where appropriate.",
        "DMARC brings the visible From domain back into the decision. A passing SPF identity or DKIM signing domain must align with From under the applicable mode. A provider’s unrelated domain can pass its own SPF without supplying an aligned result for example.com. A properly configured custom signing domain or supported custom bounce domain can help establish alignment."
      ],
      [
        "One fast test for a reply problem",
        "Open the received message in the app the customer would use and choose Reply. See which address the app selected before you send. A browser-based inbox and a support integration might present the fields differently. If the destination is correct but the message never becomes a ticket, move the investigation to the team inbox or ticket system."
      ],
      [
        "Give the tester a few concrete things to inspect",
        "Send separate test messages from each workflow that uses the brand. Inspect From, Reply-To, Return-Path and Authentication-Results. Then send an ordinary reply and check it reached the team inbox. Use a provider-supported test event or controlled test address to confirm bounce handling. Give support the message timestamp and ID when asking them to investigate so they can check the exact stream that produced the result.",
        "Keep these identities in your sending inventory. A support agent can then explain why an automated bounce went to the provider while a human reply reached the help desk. That inventory is especially useful after a brand rename or a migration that changes From but leaves bounce handling in place."
      ]
    ],
    "related": "/free-tools/spf-record-checker/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 7208 · Sender Policy Framework",
        "https://www.rfc-editor.org/rfc/rfc7208.html"
      ],
      [
        "RFC 9989 · DMARC",
        "https://www.rfc-editor.org/info/rfc9989"
      ]
    ]
  },
  {
    "slug": "move-mx-records-to-new-provider",
    "category": "Mail operations",
    "title": "Move MX records without losing track of incoming mail",
    "intro": "Changing MX records takes seconds in a dashboard. Preparing the service that will receive the messages is most of the work. A copier that emails scans, a shared billing inbox, and an old forwarding rule can all be using the domain while the administrators focus on a few employee mailboxes.",
    "sections": [
      [
        "Walk the receiving routes before changing DNS",
        "List the active mailboxes, aliases, groups, and forwarding rules. Check where each one delivers today and create the required routes at the new provider. Inventory application and device settings that deliver internally or connect directly to the old service. They can keep using an obsolete destination after public mail has moved.",
        "Copy the existing MX names and priorities and record the DNS zone’s current TTL. If the provider recommends a shorter TTL during the move, change it far enough ahead for older cached answers to expire. Confirm that the new mailboxes can receive through whatever test route the provider supports before forwarding customer mail there."
      ],
      [
        "Make one deliberate cutover",
        "Publish the new provider’s exact MX set. Adding a second provider as a low-priority backup only works if there is a real arrangement for accepting and forwarding mail. Otherwise, a delayed delivery to that host may fail or land somewhere the team isn’t checking.",
        "Keep access to the old service during the transition because some senders may still have cached answers or queued deliveries. Test from independent external accounts and check a regular mailbox, a group, and a shared address. Confirm which inbox actually received each test. The DNS answer tells you where a new lookup points, while the message shows where the route ended."
      ],
      [
        "What to do with equal priorities",
        "Several MX records can share a priority. Treat those hosts as a group the sender may choose among. If only one host is set up to accept a shared mailbox, intermittent delivery can look random. Follow the new provider’s priority values, and test the patterns it supports before you declare the transition finished."
      ],
      [
        "Check outbound separately before closing the old service",
        "A successful MX move only establishes incoming routing. Senders may still use the old service’s SPF authorization, DKIM keys, or bounce handling. Test outbound messages and authentication before changing those records. Once the new route is stable, reconcile messages that arrived at the old provider during the overlap.",
        "Keep the prior MX values and rollback conditions available until the team has verified its real workload. If a rollback becomes necessary, remember that caches can keep both routes active for a while. Have someone watch both delivery paths until all the planned checks pass."
      ]
    ],
    "related": "/free-tools/mx-record-lookup/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 5321 · SMTP",
        "https://www.rfc-editor.org/info/rfc5321"
      ]
    ]
  },
  {
    "slug": "null-mx-for-unused-domains",
    "category": "Mail operations",
    "title": "When a domain should publish a null MX record",
    "intro": "A domain that hosts a website can still attract messages intended for guessed addresses. With no MX record, an SMTP sender may try the domain’s address records. If the domain deliberately accepts no email, a null MX is a way to say so explicitly.",
    "sections": [
      [
        "Check the domain’s obligations first",
        "Look beyond the mailboxes you use every day. Does this domain receive password resets for the registrar, contact replies from an app, account recovery messages, or mail to old aliases? If a business uses sales@example.com as a contact route, publishing a null MX at example.com would contradict that use. Do the inventory before copying a setting from a separate parked domain.",
        "Check the exact DNS name too. Declaring no mail at example.com does not automatically set the same record on every subdomain. A service using notifications.example.com might have its own plan for return mail and sender authentication. Ask whoever owns that service what it needs before changing the parent or any subdomain."
      ],
      [
        "Publish the explicit record for a domain that takes no mail",
        "A null MX has preference zero and a target of a single dot. It should be the only MX for that name. Keep the website’s records in place if the site still needs them. Once DNS has had time to update, use a public MX lookup and confirm it returns the null record instead of an old mail host or an empty answer.",
        "Null MX addresses incoming delivery. It does not authorize or authenticate outbound mail. A domain owner who also wants to declare that the domain sends no mail should evaluate its SPF and DMARC settings separately, including any dependencies from existing services."
      ],
      [
        "A parked domain example",
        "Suppose a former project domain redirects people to the current website. The company still owns it and wants it kept out of incoming mail. If nobody uses the old domain for charges, support, account recovery, or email aliases, a null MX may be a defensible fit. Keep an exception list for any domains that still need to receive mail."
      ],
      [
        "Make the decision easy to revisit later",
        "Record why the domain accepts no mail, when it was checked, and who can reverse the choice. If someone later launches a service that needs reception at the name, they’ll need to provision a receiving route and replace the null MX. Test the actual destination and update the old decision record. That prevents a harmless cleanup from becoming a surprise when the domain starts doing real work.",
        "Domain names sometimes change hands within the same organization. Include the no-mail setting in the domain inventory so a new owner sees it before building a contact form that expects replies on the domain."
      ]
    ],
    "related": "/free-tools/mx-record-lookup/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 7505 · Null MX",
        "https://www.rfc-editor.org/info/rfc7505"
      ],
      [
        "RFC 5321 · SMTP",
        "https://www.rfc-editor.org/info/rfc5321"
      ]
    ]
  },
  {
    "slug": "read-smtp-enhanced-status-codes",
    "category": "Delivery troubleshooting",
    "title": "Read an SMTP bounce code before changing your list",
    "intro": "A dashboard may label a message “bounced” while the receiving server’s reply describes a policy rule or a service that was busy. Read the reply and its context before deleting addresses. The distinction matters most when a whole group fails with the same code.",
    "sections": [
      [
        "Find the reply for the attempt you care about",
        "In the sending platform, open the event detail and copy the time, recipient domain, SMTP reply, and any enhanced code. An enhanced code looks like 5.1.1 or 4.2.2. Save the full text too, because providers often include a plain-language explanation beside the numbers. If a message made several attempts, identify the final state alongside the individual replies.",
        "A first digit of 4 points to a temporary condition at that attempt. A 5 indicates a permanent failure for that transaction as sent. The rest of the code narrows the subject. A 5.1.1 is typically an invalid destination mailbox. A 5.7.x points toward security or policy, so the address alone may have very little to do with the failure."
      ],
      [
        "Compare a mailbox failure with a policy refusal",
        "Imagine five former staff members return unknown-mailbox errors, while four domains reject all copies of the same campaign with an authentication message. The first group belongs in contact review. The second needs the sending administrator and a real test message. Removing everyone in the second group would hide the pattern without repairing the sender.",
        "Keep the reply server and timestamp when contacting support. Providers might present a normalized label while preserving the original remote reply in another field. Bring both if they look inconsistent. In some cases the sending platform will have its own rejection before remote delivery was attempted."
      ],
      [
        "A note about your platform’s categories",
        "Providers may classify a failed attempt as a soft or hard bounce for their own reporting. Find out how that classification affects suppression and retries before you override a rule. In the incident notes, quote the remote reply accurately and save the platform label beside it. A colleague can then distinguish the receiver’s evidence from the platform’s decision."
      ],
      [
        "Translate the reply into one action",
        "For a confirmed bad destination, update or suppress the affected address for the appropriate stream. For a deferral, look at the provider’s retry state and wait for its next attempt. For a policy problem, compare authentication or configuration with a known-good stream. Write the action beside the reason rather than recording a generic “failed” label. That way the next send starts with evidence instead of a list of guesses.",
        "If the original reply disappears from a dashboard after a retention period, the campaign team may have to rely on its own incident notes later. Capture it while it’s visible and record when the provider last attempted delivery."
      ]
    ],
    "related": "/articles/review-email-bounces-by-domain/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 5321 · SMTP",
        "https://www.rfc-editor.org/info/rfc5321"
      ],
      [
        "RFC 3463 · Enhanced mail status codes",
        "https://www.rfc-editor.org/info/rfc3463"
      ]
    ]
  },
  {
    "slug": "email-deferred-queue-retry",
    "category": "Delivery troubleshooting",
    "title": "What to do when an email is deferred",
    "intro": "When an urgent email shows Deferred, the tempting move is to send it again. The first copy may still be waiting in the provider’s queue. A second send can leave you with two deliveries once the receiving system is ready. Find the status of the original attempt before making a new one.",
    "sections": [
      [
        "Ask what is waiting and who owns the retry",
        "Open the event history. Record when the message entered the queue, which recipient domain it targeted, the last remote reply, and whether another attempt is scheduled. A temporary failure could come from a busy destination, a full mailbox, a connection timeout, or rate limits. SMTP allows temporary failures so the sending system can retry later.",
        "Different providers keep retrying for different periods, and the same word can mean something different in an app queue and a provider queue. An order system marked Sent may only mean it handed the message to its email provider. Read the provider’s last event and avoid setting your own retry schedule based solely on the state your app shows."
      ],
      [
        "Handle urgency outside the failing route",
        "If an order confirmation is available in the customer’s account, point them there through the normal support channel. For a security prompt or a time-sensitive link, follow the product’s recovery workflow so expired messages do not become the only way to proceed. Keep personal information out of any unverified fallback destination.",
        "If the pattern affects many recipients at one domain, keep a few representative events and compare their wording. A rate-limit response across a large batch calls for reviewing volume and timing with the provider. One temporary mailbox problem can often be tracked without changing the campaign."
      ],
      [
        "Recognize a retry that actually finished",
        "If the provider says the original message expired at 11:35 and your later copy was accepted at 11:42, keep both records. If the first copy is still queued at 11:42, the situation is different. Ask the provider whether cancellation is supported and decide whether the product can tolerate duplicates before initiating another send."
      ],
      [
        "Close out with the final state",
        "Check whether the platform later recorded acceptance, expiration, or a permanent failure. Update your notes with the last time and reason. Before sending a replacement, confirm the original is no longer retrying or that a duplicate would be safe for the workflow. Save the reference IDs if a customer later reports two messages; they make it possible to tell a delayed copy from a new send.",
        "A spreadsheet with one row per message can make this easier during an incident. Add columns for initial submission, last attempt, current state, and the decision about retrying. Use the same clock or include time zones."
      ]
    ],
    "related": "/articles/read-smtp-enhanced-status-codes/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 5321 · SMTP",
        "https://www.rfc-editor.org/info/rfc5321"
      ],
      [
        "RFC 3463 · Enhanced mail status codes",
        "https://www.rfc-editor.org/info/rfc3463"
      ]
    ]
  },
  {
    "slug": "trace-delivery-with-email-headers",
    "category": "Delivery troubleshooting",
    "title": "Use message headers to find where an email slowed down",
    "intro": "One person receives a message immediately. Another says it arrived an hour after the meeting began. Ask for the original headers from a copy that arrived late. A forwarded screenshot can show the subject and display time, but the transport timestamps give you a better way to locate the delay.",
    "sections": [
      [
        "Gather the two ends of the timeline",
        "Record when the application requested the send and when the provider accepted it. Keep the message ID or provider event ID. Then open the original from the receiving mailbox. Gmail’s Show original view is one way to find headers. Use a test mailbox you control or a suitably redacted copy when sharing evidence.",
        "Received fields are generally added on top as the message moves from system to system. Read the trusted sequence from earlier to later and compare the timestamps after accounting for time zones. Some entries may come from outside the set of servers you trust. Start with the entries your own provider and the known receiving system recorded, and avoid relying on a line whose origin you cannot establish."
      ],
      [
        "Put the delay between two events",
        "If the app requested the send at 9:00 and the provider’s first attempt happened at 9:40, look at the sender’s queue, rate limits, or batch scheduling. If the provider tried right away and logged several temporary replies, the time may have been spent in retries. If the last accepted hop is early but the user noticed it late, review mailbox rules, folder placement and client sync before assuming SMTP was delayed.",
        "The Date header can be useful context, but it can reflect what the originating application wrote. Compare this with your logs. An odd timestamp or clock offset can otherwise look like a negative delay."
      ],
      [
        "When you can’t get the received headers",
        "Use the logs your side actually controls. Save the message ID, submission and attempt times, and final provider status. If you are working with the recipient’s administrator, ask for the corresponding acceptance time under that same ID or another reference both teams can match. Label any gap in the timeline so nobody mistakes an estimate for a witnessed event."
      ],
      [
        "Prepare a small incident record",
        "Give support the sender stream, recipient domain, message ID, times and exact reply text. Remove customer content and unnecessary headers before sending a copy outside the team. If you have a fast message from the same stream, put its timeline next to the delayed one. The first point where they diverge tells the operator where to start checking.",
        "Compare messages that went through the same template and sender. That keeps a difference in signing service or sending schedule from getting mistaken for a delay on the specific route you are troubleshooting today."
      ]
    ],
    "related": "/articles/find-dkim-selector/",
    "published": "2026-12-11",
    "sources": [
      [
        "Gmail · Open full message headers",
        "https://support.google.com/mail/answer/29436?hl=en"
      ],
      [
        "RFC 5321 · SMTP",
        "https://www.rfc-editor.org/info/rfc5321"
      ]
    ]
  },
  {
    "slug": "handle-email-spam-complaints",
    "category": "Delivery troubleshooting",
    "title": "What to do with an email spam complaint",
    "intro": "A complaint is a strong signal that the recipient did not want the message they received. It’s also evidence about a specific campaign, list source, and sending process. Treat it as a reason to stop sending unwanted mail and to inspect what led to it.",
    "sections": [
      [
        "Confirm what the provider reported",
        "Look for the campaign or message stream, date, mailbox provider, and available recipient reference in your email service’s complaint event. Some feedback loops provide message-level information, while other dashboards only report aggregate trends. Do not expect every mailbox service to expose an individual address for every complaint.",
        "If the provider identifies the recipient, make sure the address is suppressed for the relevant promotional sends. Check the application’s own rules too. A second tool or old import may keep sending even though the email platform has recorded the complaint. Keep the original event reference so a teammate can trace the decision without copying sensitive information into a shared sheet."
      ],
      [
        "Find the pattern behind the event",
        "Compare the campaign with the signup promise. Did the form tell people who would send, what they would get, and how often? If the program changed names or resumed after a long gap, recipients may not recognize it. Also check the unsubscribe link and, where required, the one-click unsubscribe process using a mailbox you control.",
        "Use the number of messages sent to interpret the count, and compare similar windows. A concentrated group from one old import calls for examining that source and pausing it while you confirm the subscription basis. A change spread across groups may point toward the campaign or a broken preference workflow."
      ],
      [
        "A complaint clustered on a single source",
        "Suppose most of the identified complaints came from a list imported at the last event. Pause that source and inspect the form or spreadsheet that supplied it. People who signed up for event logistics may have expected messages about that event only. Correct the source and how it is labeled before anyone uses it again."
      ],
      [
        "Make the next send prove the fix",
        "Apply suppressions before selecting the audience. Test the unsubscribe path and confirm the preference is reflected in the source system. Review the first report from the next comparable send, including audience size and the data gaps in the provider’s reporting. A quiet dashboard on a small campaign is useful context, but incomplete coverage means it cannot settle whether every recipient was happy to receive it.",
        "Before approving the next send, have someone who did not assemble the audience review the exclusions. That person can spot a group imported under the wrong label or an older file that still bypasses the current suppression rules."
      ]
    ],
    "related": "/articles/clean-list-before-platform-migration/",
    "published": "2026-12-11",
    "sources": [
      [
        "Yahoo Sender Hub best practices",
        "https://senders.yahooinc.com/best-practices/"
      ],
      [
        "Gmail email sender guidelines",
        "https://support.google.com/mail/answer/81126"
      ]
    ]
  },
  {
    "slug": "build-newsletter-confirmation-flow",
    "category": "Signup and customer email",
    "title": "Build a newsletter signup that waits for confirmation",
    "intro": "A signup form can look finished when the form begins collecting addresses. The harder part is what happens between that click and the next newsletter. Keep the address in a pending state until the person confirms, and make it possible to recover when the confirmation never arrives.",
    "sections": [
      [
        "Make pending a real state",
        "Save the signup time, source, and the list the person asked to join. Send a short message that names the publication and asks for one action. Only put the address in the active audience when the confirmation goes through. In the admin view, let staff distinguish pending, active, unsubscribed and suppressed records.",
        "Give the pending screen a way to correct a typo. Tell the person the masked destination, give them a little time before offering another send, and rate-limit automated requests. An old link should have an understandable outcome. Test what happens when somebody requests a new link and then finds the first message."
      ],
      [
        "Consider who really clicked",
        "Mail security systems can fetch links automatically. If your system activates a subscription merely because a URL was fetched, those requests can look like a person confirmed. A landing page that asks the person to complete the action can help avoid that ambiguity. Use a short-lived token tied to the intended request, and make a repeated confirmation safe.",
        "Keep a newsletter confirmation message separate from first-issue or welcome content. Someone who never completes confirmation can remain pending while your app applies its own retention and abuse controls. Decide how to handle an existing unsubscribed record through the normal preference flow. An import or casual double-click should not silently reactivate it."
      ],
      [
        "Write the confirmation screen before testing it",
        "Give the page a clear pending message and a useful way back if the person entered the wrong address. Then open the confirmation link with a second browser session and see what happens. A link that only works when the original signup tab is open can cause avoidable support requests from people who read email on another device."
      ],
      [
        "Test the path outside the happy case",
        "Use a few test accounts and follow the path from signup to the first issue. Try a typo, an expired link, a correction, a repeat click, and an opt-out after activation. Then inspect the actual campaign audience. The best sign that the workflow works is that the expected test subscribers appear, pending ones stay out, and the record explains how each address got there.",
        "Measure the path with test accounts from more than one mailbox provider if confirmation is essential to signup. A passing submit screen is only one milestone. Check that the message arrives and that the confirmation step activates the right list."
      ]
    ],
    "related": "/articles/fix-email-addresses-at-signup/",
    "published": "2026-12-11",
    "sources": [
      [
        "Yahoo Sender Hub best practices",
        "https://senders.yahooinc.com/best-practices/"
      ]
    ]
  },
  {
    "slug": "change-email-address-on-account",
    "category": "Signup and customer email",
    "title": "How to handle a customer’s request to change their email address",
    "intro": "A customer’s email address can be the login name, the destination for receipts, and their way back into a locked account. Changing all three because someone wrote to support from a new inbox is a bigger decision than correcting a spelling error on a newsletter list.",
    "sections": [
      [
        "Find what the address controls",
        "Check whether your system uses one shared field for login and notifications or has separate billing, account, and marketing preferences. A customer might need invoices sent to the finance team while keeping the login address personal. Ask for the minimum change that solves the problem once you know what role each field plays.",
        "For an account identifier, use the service’s authenticated settings or approved recovery process. Verify the new destination before treating it as ready to receive sensitive mail. If the old address is still available, an account change notice sent under your established process may help the owner spot a mistake or unauthorized change. Keep the message focused on the change, with a trusted way to review it."
      ],
      [
        "Deal with the case where the old address is gone",
        "People lose access to school, employer and ISP inboxes. Give support a documented recovery path that uses evidence appropriate for the account. A Simple syntax or domain result can catch an obvious entry mistake. It cannot establish that the requester owns either inbox or has permission to take over the account.",
        "Avoid sending private details to a newly supplied address while ownership is unresolved. If the person can still reach an authenticated account, point them toward the change form there. If they cannot, continue through the approved recovery route. Preserve the audit history and avoid merging two customer accounts simply because an address appears in both."
      ],
      [
        "Watch the secondary contacts",
        "An organization might have a verified account owner and a separate contact who receives invoices. Change the account owner’s mailbox only after the request passes your process, then check where the next invoice would go. Cases like that are a useful reason to test each field independently and keep a clear label for its purpose."
      ],
      [
        "Verify it reached the systems that send mail",
        "After the change, check notifications, receipts, login and recovery against your intended scope. Look at scheduled sends and profile exports that could still hold an older value. Treat marketing preferences deliberately, with consent and suppression records carried through in the appropriate system. A successful account change should leave a clear record of which destination changed, who verified it, and what happened to the previous one.",
        "If the organization uses several senders, confirm which one will send the account change notice and where a reply will go. Keep a test note for that route so the next support person can reproduce it."
      ]
    ],
    "related": "/free-tools/email-syntax-checker/",
    "published": "2026-12-11"
  },
  {
    "slug": "troubleshoot-missing-order-receipt",
    "category": "Signup and customer email",
    "title": "What to check when an order receipt never arrives",
    "intro": "A shopper asks for their receipt. The order is paid, but the support screen only shows “sent.” The quickest answer often comes from tracing one order through the application and its email provider, then giving the shopper a safe way to get the receipt while you investigate.",
    "sections": [
      [
        "Find the original event",
        "Use the order number to locate the receipt job and note the time, intended destination, and email provider message ID. Confirm it used the order address you expected; some systems choose between an account profile and an address entered during checkout. Mask the address in support if the shopper has not authenticated.",
        "Open the provider history. If the sending platform never got the message, look at the order event and app queue first. If it accepted the request, look for suppression, deferral, delivery acceptance, or permanent rejection. A provider status such as Delivered usually means the receiving system accepted the message. The shopper may still find it under spam, a rule-created folder, or another account."
      ],
      [
        "Choose the response that matches the evidence",
        "If the customer is signed in, show where they can retrieve the receipt from order history. Before sending a copy to a different address, follow the normal workflow for verifying the request and changing the destination. An address typo is plausible, but a suggested correction cannot establish that the new mailbox belongs to the shopper.",
        "If you do resend, use the order’s approved receipt action and check for a retry already in flight. Keep the send record. A provider can also suppress someone after a previous failure, so forcing more copies through the application may create multiple pending attempts without addressing the underlying reason."
      ],
      [
        "If the provider reports suppression",
        "Read why the rule was applied. Suppression can refer to a historical bad destination, a complaint, an organization policy, or a platform setting. The next action depends on that history. Keep the cause attached to the support case and make someone responsible for any permitted change, so a receipt problem does not quietly override an unrelated preference."
      ],
      [
        "Check whether this is one order or a stream",
        "Compare several recent receipts, including ones to other recipient domains. If the same provider response repeats, look at deployments, templates, sender configuration and message volume around the start time. If it’s one record, resolve that record and leave a dated note. A small set of comparable examples can prevent a busy support team from reopening the same mystery for every order.",
        "For a recurring problem, note whether it affects one template version or all receipts. A single failed variation might use a different sender or a broken template variable. Compare a working receipt from the same time before making a global change."
      ]
    ],
    "related": "/articles/email-deferred-queue-retry/",
    "published": "2026-12-11",
    "sources": [
      [
        "RFC 3463 · Enhanced mail status codes",
        "https://www.rfc-editor.org/info/rfc3463"
      ]
    ]
  },
  {
    "slug": "stop-duplicate-email-notifications",
    "category": "Signup and customer email",
    "title": "Stop duplicate emails when an order event gets retried",
    "intro": "A single order can produce two identical receipts even when the customer’s address is perfectly fine. Retries, overlapping automations, and a slow provider response can all lead to duplicate sends. Start by finding whether there are two business events or two attempts to send for the same one.",
    "sections": [
      [
        "Compare the IDs, not just the subject lines",
        "Put the order ID, event ID, job ID, provider message ID and timestamps side by side. If the same purchase event appears twice, a webhook or job may have been replayed. If one platform event and one store automation triggered the same template, decide which system owns that receipt. Keep the ownership rule where future administrators will see it.",
        "Also check what the customer actually received. Two inbox copies can be one message forwarded along two paths. If the provider records only one accepted send, inspect the full headers and alias configuration before changing the event logic. Reproducing the problem with a test order makes it easier to compare evidence without using customer data."
      ],
      [
        "Give each intended message a stable identity",
        "For example, a receipt for order 218 can use a key that combines the order ID and receipt type. A replay should find the original submission under that key instead of creating a new send. Order receipts, shipping updates and a deliberate support resend each need their own decision about what counts as the same message.",
        "Record the send request and provider response in a way that survives a retry. A timeout can occur after the provider accepts a request. If your provider supports idempotency or offers a reliable lookup by request reference, use it to decide whether you need another submission. Test concurrent processing as well as the obvious case of two clicks a few seconds apart."
      ],
      [
        "One timeline worth reproducing",
        "In a controlled test, delay the first send response long enough for a worker to retry later. Let the first request succeed. Then compare the provider’s accepted submissions with your own send record. That checks the gap where a network timeout can make the application uncertain, even though the email service accepted the first copy."
      ],
      [
        "Make intentional resends easy to recognize",
        "Give support a dedicated resend action with permission checks and a note. Keep it distinct from the automated event path. Run several test scenarios: one normal order, one retried event, one timed-out response that recovers, and one deliberate resend. Check the inbox and provider logs together. Then write down which event owns each send so a second automation cannot quietly bring the duplicates back."
      ]
    ],
    "related": "/articles/troubleshoot-missing-order-receipt/",
    "published": "2026-12-11"
  },
  {
    "slug": "build-a-newsletter-preference-center",
    "category": "Signup and customer email",
    "title": "Build an email preference page people can actually use",
    "intro": "A preference page is most valuable when someone wants fewer messages right now. They may be on a phone, halfway through their day, with no idea which account password they used. Give them options they can understand, and keep a direct unsubscribe path available.",
    "sections": [
      [
        "Name the choices the way people recognize them",
        "Describe each stream in plain language. “Friday neighborhood events” tells someone more than “Audience B.” Show the current setting and the frequency they can expect. If one address gets news from two publications, be clear about whether the change affects one publication, all marketing from the sender, or both.",
        "Make the main controls easy to find and use with a keyboard. Confirm the result on screen in ordinary language. If a receiver supports one-click unsubscribe through the standard message headers, keep that path working independently of a preference page. The visible link in the message should remain easy to find as well."
      ],
      [
        "Connect the page to the system that selects recipients",
        "A change can look successful in the browser while a nightly import re-adds the address. Use one reliable source of preference data or define clear precedence between the website, CRM and email platform. Store enough history to understand when the choice was made and what it applied to.",
        "Make a test address active in several streams. Unsubscribe it from one and check the next actual audience export. Then unsubscribe it from all marketing and check another export. If your organization sends receipts or security alerts, test that those workflows handle preferences according to your policy and the nature of the message."
      ],
      [
        "Keep the page understandable after a rename",
        "If you rename a weekly bulletin, preserve the subscriber’s existing preference and update the displayed label. Test links from older issues that people may still have. A subscriber should be able to identify the list and change their choice even when the most recent message in their inbox predates the new branding."
      ],
      [
        "Handle people who change their minds",
        "Give someone a clear route to sign up again deliberately. Keep complaint and hard-bounce suppressions under the normal rules for the sender. Use a controlled test to find out what happens when an unsubscribed address is added through a form, imported through a spreadsheet, or updated by support. When those three paths agree, it’s easier to trust the preference page during the next provider migration or major campaign.",
        "Make the final confirmation specific to the setting that changed. Someone unsubscribing from product tips should see that label, while someone choosing to stop all marketing should see the scope in plain language. Clear feedback is especially useful when the person got to the page from a forwarded or older issue."
      ]
    ],
    "related": "/articles/handle-email-spam-complaints/",
    "published": "2026-12-11",
    "sources": [
      [
        "Gmail email sender guidelines",
        "https://support.google.com/mail/answer/81126"
      ],
      [
        "Yahoo Sender Hub best practices",
        "https://senders.yahooinc.com/best-practices/"
      ],
      [
        "RFC 8058 · One-click unsubscribe",
        "https://www.rfc-editor.org/info/rfc8058"
      ]
    ]
  },
  {
    "slug": "relay-addresses-vs-temporary-inboxes",
    "category": "Signup and customer email",
    "title": "Treat privacy relay addresses differently from temporary inboxes",
    "intro": "Customers sometimes use addresses that forward messages to a private inbox. You might see a generated address during signup and assume that it will expire after a few minutes. Some relays are designed to remain active until the owner turns them off. Make your workflow reflect what you know about the specific address.",
    "sections": [
      [
        "Decide what you need from the mailbox",
        "A newsletter needs a place to send the issue and a way for the subscriber to manage preferences. An account recovery process needs a destination the person can access at the moment they need it. A short-lived inbox may be unsuitable for one workflow, while a persistent relay the customer manages can work normally.",
        "Apple’s Hide My Email is an example of a service that creates addresses which forward to a personal inbox while keeping that inbox private. In a support conversation, use the address on the account where appropriate. Asking someone to disclose a private underlying inbox can create unnecessary friction when the relay still works."
      ],
      [
        "Read a flagged result in context",
        "A disposable-domain check compares the domain with a known list. The list does not guarantee how long the address will stay active or reveal whether mail was forwarded successfully. A customer-confirmed address or a completed signup step gives direct evidence that the person could receive a message at that moment.",
        "Look at delivery history too. A dormant relay that the customer has disabled can lead to a failure. If the recovery process lets them change the destination, use the normal verification steps. Avoid merging account rows by trying to infer which relays belong to the same underlying inbox. Keep the alias submitted for each relationship."
      ],
      [
        "At account import time",
        "When a platform export contains generated-looking contacts, keep the exact addresses alongside their existing subscription records. Rewriting the domain to a familiar provider or dropping a prefix can send to a different destination. If one record has a delivery error, investigate that individual case and retain the original value until a confirmed replacement is available."
      ],
      [
        "Give support a clear description",
        "Use labels such as “customer-provided relay,” “delivery failure,” or “domain flagged as temporary” when you have evidence for them. The distinctions help support decide what to ask next. Test account changes with a controlled alias and make sure notifications do not silently replace it. A workflow that respects a working relay can still ask the customer to verify an address when a real delivery or access problem arises.",
        "If a customer has both a relay and a direct address stored in separate fields, be explicit about which one the app uses. Use the same ownership checks and preference rules when someone asks to switch the destinations."
      ]
    ],
    "related": "/free-tools/disposable-email-checker/",
    "published": "2026-12-11",
    "sources": [
      [
        "Apple · Protect email privacy in Mail",
        "https://support.apple.com/en-ca/guide/mail/mlhlp1205/mac"
      ]
    ]
  },
  {
    "slug": "measure-newsletters-without-open-rates",
    "category": "Mail operations",
    "title": "How to measure a newsletter when open rates are unreliable",
    "intro": "The newsletter dashboard says opens rose sharply, but your event registrations and reader replies look much the same. Before you change the subject line strategy, look at how the platform measured an open. Many systems infer it from a remote image request. Privacy protections can fetch images without a person reading the issue or prevent the sender from learning when it was opened.",
    "sections": [
      [
        "Start with the job of the issue",
        "A local event newsletter may care about registrations. A product update might need readers to visit release notes or reply with questions. Choose one outcome you can connect to the issue without adding tracking that the team or readers wouldn’t expect. Put that outcome beside the number of messages accepted and the number of exclusions.",
        "Clicks help in some cases, but automated security tools may follow links too. Pay more attention to actions that occur after the visit, such as completing a signup or replying. Compare similar issues under the same reporting conventions. If you changed tracking settings or moved platforms, note that in the record before comparing numbers across the change."
      ],
      [
        "Keep a few signals about audience health",
        "Track unsubscribe counts, complaints where available, confirmed hard bounces, and the number of new subscribers who completed confirmation. Use the message count as context. An increase of five complaints means something different at 500 recipients than it does at 50,000. Low counts can be noisy, especially when feedback coverage is limited.",
        "Don't remove a long-standing subscriber just because they have no measured opens. Check whether they follow links, reply, complete events, or have recently confirmed a preference. Some subscribers read without taking a tracked action. Decide how much uncertainty your audience policy can handle and apply it consistently."
      ],
      [
        "A useful comparison after a reporting change",
        "Try comparing two issues with similar calls to action, sent to audiences defined the same way. If 72 people registered from one and 76 from the other, keep actual registration counts alongside the circulation figures. Stable outcomes deserve more weight than a large shift in a tracking signal whose collection method changed."
      ],
      [
        "Give the numbers a short explanation",
        "After the next issue, write a few sentences about what happened in ordinary language. Include what you changed, the outcome count, and any limits on the comparison. Save the date and audience definition. A few consistent notes can tell you whether a change helped without making you depend on a number that may fluctuate with mailbox privacy settings.",
        "A weekly dashboard can still show opens for continuity. Label them as estimated and avoid treating a change as proof of reader behavior on its own. Put the outcome measures where reviewers can find them first."
      ]
    ],
    "related": "/articles/handle-email-spam-complaints/",
    "published": "2026-12-11",
    "sources": [
      [
        "Apple · Protect email privacy in Mail",
        "https://support.apple.com/en-ca/guide/mail/mlhlp1205/mac"
      ]
    ]
  },
  {
    "slug": "move-to-a-new-email-sending-provider",
    "category": "Mail operations",
    "title": "Switch sending providers without confusing receipts and campaigns",
    "intro": "An email provider move has two tracks. One moves contact preferences and suppressions. The other moves the services that actually send the messages. If you bring across the audience but forget the reset emails or the bounce domain, the new dashboard can look ready while an important workflow still depends on the old account.",
    "sections": [
      [
        "Inventory live sending before planning the switch",
        "List each message stream, who owns it, how it is triggered, the current From and Reply-To values, and the destination for delivery errors. Write down which ones need prompt delivery. Staff can wait a day for a newsletter test. A customer who requested a password reset is in the middle of a task.",
        "Copy the existing production DNS records before changing anything. Set up the new provider’s sender authentication, including any custom DKIM and bounce-domain settings it supports. Confirm that the requested records do not replace the current ones prematurely. If two providers must operate during an overlap, document which stream is assigned to each."
      ],
      [
        "Move one contained stream first",
        "Pick a stream you can observe and roll back. Send test messages across a few mailbox services your recipients use. Read the original headers to confirm the expected signing and alignment, reply to test Reply-To, and use the provider’s supported process to verify bounce handling. Confirm subscriptions and suppressions are available to the new service before it selects a campaign audience.",
        "When a stream moves, check for the same automation still running in the old provider. Retained queues and webhooks can produce extra sends even after a new configuration is live. Keep both dashboards available to reconcile delivery history."
      ],
      [
        "Keep a handoff record for recurring jobs",
        "List jobs that send monthly or only at certain events. A payroll notice or a renewal reminder may not run during your first day of testing. Set up an authorized controlled test or wait for the next scheduled sample before calling those streams migrated. Keep the original provider available until the relevant workflows have been accounted for."
      ],
      [
        "Decide what would make you roll back",
        "Write down who can move the stream back and how they’ll stop it from sending in two places. Look for repeatable failures in the verification path. An expired token or an unrelated mailbox rule is not the same as a provider-wide authentication error. Wait to revoke old keys and records until the old queue has drained and the streams you still expect are working. Preserve the dated configuration record for your next migration.",
        "Before canceling the old account, export the delivery events your support team still needs and retain them under your normal policy. Keep a dated record of which provider owns each stream so troubleshooting doesn't begin with the wrong dashboard."
      ]
    ],
    "related": "/articles/clean-list-before-platform-migration/",
    "published": "2026-12-11",
    "sources": [
      [
        "Gmail email sender guidelines",
        "https://support.google.com/mail/answer/81126"
      ],
      [
        "Yahoo Sender Hub best practices",
        "https://senders.yahooinc.com/best-practices/"
      ]
    ]
  },
  {
    "slug": "use-mail-subdomains-by-stream",
    "category": "Email authentication",
    "title": "When receipts and newsletters should use different mail subdomains",
    "intro": "When every message comes from the same domain and configuration, it can be hard to tell which change affected delivery. Dedicated subdomains can make ownership and authentication easier to track, especially when different providers handle receipts and newsletters.",
    "sections": [
      [
        "Start with the work you’re separating",
        "Draw a line between messages people request as part of using the service and campaign messages they subscribe to. Include the applications, providers, and teams that send each one. You might use orders.example.com for receipts and news.example.com for a publication, with separate DKIM selectors and bounce handling for their providers.",
        "Subdomains do not make the streams invisible to a receiver or promise independent reputation. Provider and domain relationships still matter. The concrete benefit is that you can read a message header and tell which settings and team to look at. It also lets you phase changes to one stream while watching the others."
      ],
      [
        "Keep the address recognizable and the records explicit",
        "Choose From names that explain the relationship to the business, especially if people know the root domain from their past receipts. Make the Reply-To destination deliberate. A sending name captures one part of setup; the reply inbox still needs a person or a workflow behind it.",
        "Ask about the exact SPF identity, DKIM signing domain, and DMARC alignment for the new stream. Check whether a parent DMARC policy might apply to the subdomain and what the provider asks you to publish directly. A subdomain can have a necessary configuration even when it never serves a website. Keep the mail DNS records with the stream inventory."
      ],
      [
        "A small shop can start with one stream",
        "If your current setup is understandable and reliably handled by one provider, a full split may not be worth the extra records. Start with the stream whose change actually needs isolation, such as a new marketing platform. Add the new subdomain to the inventory with a clear owner before you move its first message."
      ],
      [
        "Make a small test before changing a large audience",
        "Use a test recipient, check the headers, reply, and verify the sending platform recorded the expected result. Do the same for the other stream to show it was unaffected. For the first live batch, compare acceptance and problem reports against a similar batch and keep the audience size in view. If choosing separate subdomains makes it possible to investigate an issue with one clear owner and one set of records, the change has done useful work.",
        "For a team that handles more than one brand, include the displayed sender and access owner in the same inventory. An administrator should be able to identify the real sending service from one received message and know which changes need coordination."
      ]
    ],
    "related": "/articles/header-from-vs-envelope-sender/",
    "published": "2026-12-11",
    "sources": [
      [
        "Yahoo Sender Hub best practices",
        "https://senders.yahooinc.com/best-practices/"
      ],
      [
        "RFC 9989 · DMARC",
        "https://www.rfc-editor.org/info/rfc9989"
      ]
    ]
  },
  {
    "slug": "restart-an-inactive-newsletter-list",
    "category": "Mail operations",
    "title": "Restart a quiet newsletter without sending to the entire old list",
    "intro": "A newsletter has been quiet for a year and there are 8,000 addresses in the latest export. Some people may remember signing up; others may have unsubscribed through an older platform or stopped using the address. Before announcing that the publication is back, rebuild the audience from records that still explain why each person is there.",
    "sections": [
      [
        "Start with the records you can trust",
        "Compare the export with signup dates, source forms, and stored preferences. Apply unsubscribes, complaints and unresolved hard bounces before you select anyone for a campaign. If the old system has a separate suppressions export, preserve it and check its scope. An address that looks technically valid can still belong on the exclusion list.",
        "Identify the most recent cohort whose source you can account for. A confirmation event, a recent explicit signup, or an established subscriber preference is stronger evidence than a row someone added to a spreadsheet with no notes. If you cannot determine why a group joined, don’t turn the restart message into a test of whether they complain."
      ],
      [
        "Give the first issue a clear purpose",
        "Tell readers why they’re hearing from you, what the newsletter will be like now, and how to leave. Use the sender identity they recognize where possible. Start with an audience size your team can monitor, then check the real provider responses and visible unsubscribe experience. Don’t rely on a batch of opens alone to decide that the message was warmly received.",
        "If you run address checks, use them to find actionable format, domain or mailbox issues among the people already eligible for the send. An email check will not restore a missing signup record. Save your decision about uncertain rows alongside the reason and the source evidence."
      ],
      [
        "Give exclusions an owner",
        "Assign someone to reconcile exclusions and someone to approve the resulting audience count. Ask them to spot-check older rows just as carefully as recent signups. When the same problem appears repeatedly in a group, hold that group and document the reason. Future editors can revisit the decision without inferring what an empty spreadsheet cell meant."
      ],
      [
        "Review before widening the audience",
        "After the first issue, compare eligible addresses, accepted sends, complaints, bounces, opt-outs and any replies that explain confusion. Resolve repeated issues before adding more subscribers. If you want new readers, promote a fresh signup through the website or an established channel. A clean record of the new cohort will give you more confidence for the next issue than another attempt to infer consent from the old file."
      ]
    ],
    "related": "/articles/when-to-recheck-email-list/",
    "published": "2026-12-11",
    "sources": [
      [
        "Yahoo Sender Hub best practices",
        "https://senders.yahooinc.com/best-practices/"
      ]
    ]
  },
  {
    "slug": "monitor-your-email-reply-to-inbox",
    "category": "Mail operations",
    "title": "Set up Reply-To so customer email reaches a real person",
    "intro": "A company can send perfect receipts and still miss every reply. That happens when the From address is a broadcast identity and Reply-To points to an abandoned inbox, an unsigned group, or a filter nobody checks. The easiest test is to reply to one of the company’s messages from an outside account and follow it all the way to a person.",
    "sections": [
      [
        "Choose the inbox for the conversation",
        "A receipt question, a newsletter response and a security alert can call for different routes. Decide where each kind of reply belongs and which team has access. Make sure the destination accepts outside senders. Some groups accept mail from staff members during setup but silently reject messages from customers.",
        "A provider’s generic no-reply address may still appear in From. Reply-To can give most mail apps a better destination, though some people will copy From or use an old thread. If people regularly do that, decide how the From inbox will handle it. At a minimum, make the route for support clear to the reader."
      ],
      [
        "Test the route people actually use",
        "Send a sample through the production template to a controlled external inbox. Hit Reply and inspect the resulting destination. Wait for the assigned team or ticket system to receive it and confirm the reply can be answered without exposing a private internal address. Test a reply with an attachment if the support workflow normally accepts attachments.",
        "Check the rules that run afterward too. Automatic responses, duplicate ticket creation and vacation replies can cause confusing loops. Make sure the support system recognizes mail it already handled. An internal test sent directly to the group skips the path that can fail in the sending template."
      ],
      [
        "Check what happens outside business hours",
        "A monitored inbox can still miss a reply if the group has no weekend coverage or if a ticket is assigned to someone who left. During your test, check the expected response time as well as delivery. Give the destination a team owner and make the assignment visible, especially for messages that ask a customer to reply promptly."
      ],
      [
        "Put the ownership somewhere durable",
        "Record the template or sending stream, its From and Reply-To values, and who checks the destination. Change the setting when a team inbox is renamed. If someone’s mailbox is no longer staffed, use a controlled migration with a clear replacement. The next person editing the template should be able to send one message, reply to it, and verify that the route works end to end.",
        "If support moves to a new help desk, confirm the old inbox still forwards where expected while templates and saved replies are being updated. Test a reply from an old message as well as a new sample."
      ]
    ],
    "related": "/articles/header-from-vs-envelope-sender/",
    "published": "2026-12-11",
    "sources": [
      [
        "Gmail · Open full message headers",
        "https://support.google.com/mail/answer/29436?hl=en"
      ]
    ]
  },
  {
    "slug": "first-15-minutes-of-email-delivery-incident",
    "category": "Delivery troubleshooting",
    "title": "The first 15 minutes of an email delivery incident",
    "intro": "Support starts reporting missing messages at 10:20. The newsletter dashboard shows a few errors, and somebody says an SPF change went out this morning. Before anyone changes three more records, establish which stream, time window and destinations are affected. Evidence from the first few minutes makes later changes much easier to evaluate.",
    "sections": [
      [
        "Establish one timeline and one owner",
        "Write down the earliest confirmed failure and what people expected to receive. Split the reports into streams such as staff mail, receipts, password resets and campaigns. Ask one teammate to collect two affected examples and one known-good example, with timestamps, provider event IDs and remote replies where available. Keep another teammate responsible for any configuration changes.",
        "Check whether the sending app handed the messages to the provider. If it didn’t, investigate the app or its queue. If the provider accepted them, inspect the first remote response and retry status. A cluster at one destination can call for a different investigation than a refusal shared by several unrelated mailbox providers."
      ],
      [
        "Make the smallest change the evidence supports",
        "A just-deployed template may have changed a sender identity; a DNS edit may have removed an authorization; a high-volume campaign may be delayed while account mail works. Compare each suspect change with the first failure and a real sample. Save the old configuration before changing anything. Reverting one confirmed problem is easier to evaluate than rewriting several settings at once.",
        "Pause additional sends if they would duplicate queued mail or amplify a clearly failing stream. Give support a way to answer urgent requests through the established channel. Keep the customer’s account and address checks in place before sharing sensitive details elsewhere."
      ],
      [
        "Write the first support note with the evidence you have",
        "For example: receipts sent between 10:05 and 10:24 to one destination are delayed and still queued. The team is checking the original events. Give a specific time for the next update if your support process calls for it. A narrowly phrased note helps staff avoid promising recovery for a stream that has yet to be tested."
      ],
      [
        "Set a condition for calling it recovered",
        "Pick examples that cover the affected stream and recipient pattern, then confirm the expected provider and receiving behavior. Check what happened to the backlog so a fresh test does not hide older work. Record which messages were delayed, which failed, and who will follow up. A short, dated account of the incident gives the team a baseline the next time a similar report appears.",
        "Use a time zone in the incident note and keep event IDs alongside the clock times. A later shift can then continue the investigation without having to guess when an automated status or customer report arrived."
      ]
    ],
    "related": "/articles/trace-delivery-with-email-headers/",
    "published": "2026-12-11",
    "sources": [
      [
        "Gmail · Open full message headers",
        "https://support.google.com/mail/answer/29436?hl=en"
      ],
      [
        "RFC 3463 · Enhanced mail status codes",
        "https://www.rfc-editor.org/info/rfc3463"
      ]
    ]
  }
]
JSON, true, 512, JSON_THROW_ON_ERROR);
