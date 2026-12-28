<?php
declare(strict_types=1);
function mf_articles(): array {
    static $articles;
    if ($articles !== null) return $articles;
    $legacy = json_decode(<<<'JSON'
[
  {
    "slug": "catch-all-email-addresses",
    "category": "Reading results",
    "title": "What to do with a catch-all email address",
    "intro": "The report says catch-all, and the address looks plausible. Before you put it back on the list, find out where it came from. A customer who typed it into an order form and an address guessed from a company directory can get the same result for very different reasons.",
    "sections": [
      [
        "What the mail server actually told you",
        "Some companies configure their mail system to accept mail for any name at their domain. It may route unmatched mail to a central inbox, or it may make the final decision after the first response. Either way, an acceptance signal can look the same for a working address and a name nobody uses. The report reflects that ambiguity.",
        "Picture a fictional company with a real inbox for Alex. Its server gives the same early response for alex@example.com and the invented taylor-no-such-inbox@example.com. Even with an Advanced check, there’s no reliable way to tell those two apart from that response alone. Mail Forge reports the catch-all signal when its provider finds one. It never sends either address a test message.",
        "If you ran Simple, the report can tell you about the domain and the way it’s set up to receive mail. Move to Advanced only if mailbox evidence would change the decision. The receiving server still controls what it reveals."
      ],
      [
        "Find the record the address came from",
        "Start with the original form, invoice, subscription record, or conversation. If a customer has been replying from that address for months, you have a reason to trust the relationship in front of you. If the address was pasted into a sheet and nobody can explain where it came from, leave it out of the send and make a note for whoever owns that list.",
        "If you already speak to the person through another established channel, ask them to confirm the spelling there. You can do the same at the next order or support conversation. Guessing a second address adds a new recipient you know even less about."
      ],
      [
        "Show your work in the spreadsheet",
        "Save the Full CSV, then filter a copy on catch_all and look at mailbox_status and reason_codes beside it. Bring the relevant findings into the sheet that has contact IDs, how each address was collected and its subscription status. Keep the original report available so a teammate can see the evidence behind the decision.",
        "For example, a team might mark one row “existing account, confirm at renewal” and another “source unknown, excluded.” Both can remain in the review sheet without entering the same sending audience. If the person unsubscribed, carry that exclusion through even when their mailbox looks reachable."
      ],
      [
        "Decide whether another check would help",
        "A repeat check can make sense after a confirmed correction or a change in the organization’s mail system. If you have the same spelling and the same mail setup, buying another check may produce the same answer. A completed check uses a credit even when the result stays inconclusive.",
        "For a big list, pick one point of contact for the uncertain rows. Agree on what counts as independent confirmation, where it will be recorded, and who will update the sending platform. That turns a vague “look at catch-alls later” task into something the next person can finish. Put a review date on the entries you keep. When that date arrives, start by reading the evidence already recorded. A verified update from the customer is a better reason to reopen the row than a deadline by itself."
      ]
    ]
  },
  {
    "slug": "email-verification-results",
    "category": "Reading results",
    "title": "Your Mail Forge report is ready. Which rows need your attention?",
    "intro": "You downloaded the results and now you’re looking at four labels. Start by deciding what you’re about to do with the list. The rows you investigate before a newsletter can be different from the ones you investigate before contacting existing customers about their accounts.",
    "sections": [
      [
        "Read the check type first",
        "Open an individual report and find out whether it came from Simple or Advanced. Simple checks the address and domain, public mail records, and common list risks. Advanced adds whatever mailbox evidence the provider can get, including catch-all behavior. A Passed label describes the checks that actually ran. A Simple pass leaves the existence of the individual inbox open.",
        "Write the tier and date at the top of the working sheet. If you’re comparing exports from two different days, that detail may explain why the newer file has a mailbox finding missing from the older one. The check timestamp helps you trace which evidence a colleague used when they made a decision."
      ],
      [
        "Passed rows still have a history",
        "Clear these rows for the next step of your own review. Apply the subscription and suppression information from your mailing platform. A technically sound email address can still belong to someone who left the list last year, and you may already have a record that tells you to leave them off.",
        "Keep a separate working column for the decision. Say there are 480 Passed rows and 21 match existing suppressions. Save the 480 in the checked results and record why only 459 advanced to the next stage. Both numbers will make sense when somebody asks about the difference."
      ],
      [
        "Open the rows marked Review",
        "Look at the individual reason. A shared mailbox may be a good destination for a supplier’s invoices. A possible domain typo needs someone to confirm the correction. A catch-all finding means the provider could not establish which name at the domain represents a real inbox. Treat those as three jobs, even though you found them using the same filter.",
        "Assign each group a next action that could settle it. You could ask the account owner to confirm a billing destination or compare a copied address with the original submission. Leave unresolved rows in the review sheet with enough detail for the next person to pick up."
      ],
      [
        "Give Invalid and Inconclusive different treatment",
        "For Invalid, look for an address-format error, a domain with no usable mail service, or a mailbox rejection in an Advanced result. Check the source for anything that was entered incorrectly and leave the address out of the sending export while it’s unresolved.",
        "Inconclusive means the check couldn’t get a dependable answer. Notice whether the reason is temporary and whether it affects a whole domain. If several known customers at the same organization show the same unusual result, investigate that organization as a group before assuming you have several separate bad addresses."
      ],
      [
        "Save a sending file you can account for",
        "Download Full CSV and keep it alongside the original contact records. In the export, Passed is clean, Review is risky, Invalid is invalid, and Inconclusive is unknown. A failed row deserves its own look. Before importing your sending file, compare the row count with the filtered working copy and open a few examples. Record the filters you used so the next person can repeat your decision without reverse-engineering the file."
      ]
    ]
  },
  {
    "slug": "simple-vs-advanced-email-checks",
    "category": "Preparing a list",
    "title": "When is a Simple check enough?",
    "intro": "Pick a handful of rows and ask what you would do if each one came back uncertain. If every answer is “ask the customer to confirm it,” a deeper check on the whole list may have little effect. If knowing which specific mailbox appears to accept mail would change a decision, there’s a case for Advanced.",
    "sections": [
      [
        "Use Simple to find problems in a file",
        "Simple checks the shape of the address and looks at the public mail setup for its domain. It flags issues such as likely misspellings, temporary email providers and shared inbox names. This is a sensible first step when you have a fresh export and want to see what’s actually in the email column.",
        "Think of a membership secretary who combined signups from two systems. One export includes a few addresses missing the @ symbol and a handful of domains with transposed letters. The team needs those mistakes visible and needs to know how many distinct addresses it has. Simple can surface that work without requiring mailbox evidence for every subscriber."
      ],
      [
        "Use Advanced when the mailbox finding matters",
        "Advanced includes the Simple checks and adds a provider’s mailbox and catch-all findings when available. This can help with selected records that have a plausible address and a working domain, but haven’t been used recently. What you get depends in part on what the receiving service allows another system to determine.",
        "Suppose an account team is updating its contact list ahead of renewals. The address on an essential account hasn’t been used since a staff change. A mailbox rejection is a reason to ask the account owner for another contact. A catch-all or inconclusive answer tells the team to go back to the account history or use an established alternate channel. Write down how you’ll handle each result before the job starts."
      ],
      [
        "Price the run using unique addresses",
        "Mail Forge removes case-insensitive duplicates in a job before charging. Each unique address uses one credit of the tier you choose when the check completes, even when the response is inconclusive. Simple and Advanced draw from separate balances. Check the current pack prices and your balance if the list is large.",
        "For example, an export with 900 rows may contain 680 unique addresses. The source-row count helps you audit the export, but the unique count is the one to use for planning credits. If only 35 addresses would benefit from deeper review, a separate job for those rows makes it easier to explain where those credits went."
      ],
      [
        "Try the workflow on a representative sample",
        "Take a small set of contacts you can verify from your own records. Include a corrected address, a shared inbox you deliberately use, and a row that you’re comfortable leaving on hold. Run the check you expect to use, then save the report and make a decision about each row. This lets the team practice reading the reasons before doing it at scale.",
        "Choose a consistent rule for expanding the job. You might run Advanced only on important accounts with recent permission records and no recent delivery history. Save the source, the tier and the date with each result. If your team needs to revisit the decision after the next send, it’ll have enough information to distinguish a change in the address from a difference in the checks."
      ]
    ]
  },
  {
    "slug": "why-verified-email-can-bounce",
    "category": "After you send",
    "title": "The address passed. Why did the email bounce?",
    "intro": "Open the bounce notice and find the reply from the receiving server. Check which address it names and what it says happened. That reply can save you from rechecking a whole list when the problem was a full mailbox, a rejected attachment, or the account you sent from.",
    "sections": [
      [
        "Compare the address in both records",
        "Look at the exact address in the delivery log and the address in your verification export. A mail merge can pull from an outdated column. A sending platform can retain an older contact record even after the source sheet is corrected. A single comparison can show that you checked one address and sent to another.",
        "Compare dates too. An inbox may have been active when you ran Advanced and been closed by the time you sent. Simple evaluates the address and domain checks it uses. An earlier Simple pass gives you no direct evidence about whether that mailbox was accepting mail."
      ],
      [
        "Read the words that came with the code",
        "With SMTP, replies beginning with 4 generally describe temporary failures, and those beginning with 5 describe permanent failures for that attempt. The text and any enhanced code tell you more. A rejection that explicitly identifies an unknown recipient is a different problem from a rejection that names message policy or sender authentication.",
        "Save the original response and the time. Some platforms provide a summary like “blocked” while keeping the server text in a separate details screen. That detail matters when you’re handing the problem to someone else. If your platform is still retrying a temporary deferral, follow its status before creating a new send."
      ],
      [
        "Look for a pattern across the delivery log",
        "If one address failed and other messages arrived at the same organization, begin with that one address. If many addresses across different domains fail with authentication language, investigate what changed in your sending setup. If failures cluster at a single organization, compare the exact replies for that domain and check whether other sends to it worked.",
        "Imagine a team sent from a newly connected tool and got a run of policy rejections. The recipients had verified a week earlier. A fresh check on those recipients would still leave the sender configuration untouched. Give the mail administrator a representative reply and the sending platform’s details so they can examine the configuration that was actually used."
      ],
      [
        "What if the platform only says “bounced”?",
        "Open the delivery event and look for its detail view. If the platform offers an export, download one affected row and see whether it includes the original response. You can ask support for the response using the message ID and timestamp if the dashboard leaves it out. Keep the row on hold while you wait. A generic label leaves too many possibilities to justify deleting the contact."
      ],
      [
        "Record what you learned",
        "If the reply says the individual address is gone, suspend it in the sending system and confirm any replacement through a channel you already have. If the reply concerns the sender, hand it to the owner of that sending account. If it is a temporary deferral, note the retry status and check back when the system has made its final attempt.",
        "Keep mailbox acceptance and inbox placement separate when you report outcomes. A delivery event can tell you a receiving system took the message. What the recipient sees afterward depends on the mailbox and its filtering. Fold that distinction into your team’s notes so “passed,” “delivered” and “seen” don’t end up being used interchangeably."
      ]
    ],
    "sources": [
      [
        "SMTP reply codes",
        "https://www.rfc-editor.org/rfc/rfc5321.html#section-4.2"
      ]
    ]
  },
  {
    "slug": "role-based-email-addresses",
    "category": "Reading results",
    "title": "Does billing@ belong on this list?",
    "intro": "An invoice going to billing@ makes sense when the customer gave you that destination. A webinar invitation going to the same address deserves a closer look. Before deleting every shared address or waving them all through, ask what each inbox was given to you for.",
    "sections": [
      [
        "A role address describes a job",
        "Names such as support, sales, and accounts often go to a team. The address may be a group, a help desk, or an inbox with several readers. Mail Forge flags common role names because they tell you something about the way an address is used. The label alone leaves questions about who receives the message and how the address became part of your list.",
        "Sometimes a team changes and the inbox stays in place. That can be exactly what a supplier wants for billing. For correspondence meant for a particular employee, the same longevity makes it easy to send a message to people who weren’t the intended audience."
      ],
      [
        "Check the context you already have",
        "Look for a note in the order, a reply in the thread, or a record of the signup that explains the purpose. A customer who entered a team address for invoice notices has given you a concrete place to start. If the address shows up in a merged marketing export with an empty source field, set that row aside while you investigate.",
        "One address can be legitimate in one workflow and out of place in another. Keep a purpose field or a link to the source record, especially when different staff handle finance and newsletters. A working mailbox may also be subject to an existing unsubscribe, which should still travel with the marketing record."
      ],
      [
        "Make a small set of decisions you can explain",
        "Filter the Full CSV by the role finding, then bring in the source and subscription context. Try a small review before tackling the whole list. For three representative rows you might decide to keep a customer-provided billing address for invoices, ask about a support address on an account record, and set aside an unexplained info address from a newsletter export.",
        "Record the outcome in plain language. “Keep for invoices only” helps the next person more than “approved.” If you leave a row pending, name the person who can confirm it and where they will record the answer. It’s easier to resume when the sheet says exactly what is missing."
      ],
      [
        "Decide how much verification is worth doing",
        "Simple identifies the role pattern and evaluates the address and public mail setup. Advanced can provide additional mailbox evidence if the recipient’s server permits it. Neither tier can identify the reader or decide if your message belongs in that inbox.",
        "Use Advanced if acceptance changes what you’ll do, such as prompting someone to confirm a customer’s billing address before a deadline. If you already have a recent reply from the finance team, keep that fact in the source notes. For list maintenance, keep reviewing roles by purpose. The useful result is a sending audience with a reason for each shared destination, plus a record of the rows you held for review."
      ]
    ]
  },
  {
    "slug": "disposable-email-addresses",
    "category": "Reading results",
    "title": "A temporary email showed up in your report. What now?",
    "intro": "A disposable flag can mean someone used a short-lived inbox when signing up. Some people do that to protect their regular address. Think about what you need from the contact before deciding how to handle the flag.",
    "sections": [
      [
        "Find out why you have the address",
        "Mail Forge checks its temporary-email domain list and can include disposable findings from the provider when you run Advanced. The flag reflects the information available at check time. It gives you no direct evidence about the person’s motive, and a provider list can change.",
        "Ask whether the address needs to work once or be reachable for months. A short visit to a site and an account that relies on email for renewals have different requirements. If the person already used the address to reply about an order, keep the original history visible before you make any account changes."
      ],
      [
        "Look for a way the person can update it",
        "Suppose someone signed up for a paid service and their address is flagged a week before renewal. If they return to the service, you could ask them to update their contact details in the account. If you already have a verified support conversation, use that established process. Preserve the address until the change goes through whatever confirmation your service requires.",
        "An old list with no clear way to contact the person is different. Set the row aside and record what you found. If an appropriate channel becomes available later, someone can pick up the review. Resist the temptation to fill an empty field with a likely address from an unrelated source."
      ],
      [
        "Keep track of clusters",
        "In a bulk report, look at flagged rows by signup form and collection date. Five at the same event may prompt you to check whether the form clearly explained that confirmation and follow-up would happen by email. A series of disposable flags under an old test form may help you find records that should have been excluded before export.",
        "Save the actual verification result and any action you take in separate columns. If someone confirms a new address, create a record tied to the same account ID and rerun a check only if that information affects your workflow. Keep the subscription preferences that already apply to that record."
      ],
      [
        "Give the people reviewing the list a clear rule",
        "A small service might investigate disposable email when it affects account recovery, keep it on file for a completed one-time exchange, and hold it out of ongoing mail when the relationship is unclear. Write down the cases that matter to you. Include who can approve an update and where the confirmation will be recorded.",
        "If you’re cleaning a list for someone else, hand over a short count by outcome and a few anonymized examples. It gives them a chance to correct a misunderstanding before the list is imported. The flags will keep appearing as your audience changes, so a rule your coworkers can use is worth more than a one-off cleanup."
      ]
    ]
  },
  {
    "slug": "email-domain-typo-suggestions",
    "category": "Preparing a list",
    "title": "Before you fix that email typo, check who owns the address",
    "intro": "Anyone can transpose two letters while typing an email on a phone. Mail Forge may suggest a familiar domain when it spots that pattern. Treat the suggestion as a lead and let the source record settle what belongs in the address.",
    "sections": [
      [
        "See what the suggestion is based on",
        "The check recognizes common misspellings of major consumer email domains. A row can still have other problems, so open the report and look at its reasons before you focus on the suggestion. Mail Forge reports the address it checked and supplies a suggested change when it recognizes one.",
        "A suggestion can look convincing even when it’s wrong. Some people use uncommon providers or a custom domain with a name similar to a larger one. And even if the domain correction is right, the part before @ could be wrong. A new address that passes a check could still lead to the wrong person."
      ],
      [
        "Work back to the original entry",
        "Look at the original signup, a customer-supplied record, or a reply from an existing conversation. If a data entry mistake is clear from those records, update the system that owns the address and note what you checked. If the address was mistyped at signup and there’s no independent record, let the person confirm it on their next visit or through an established alternate channel.",
        "For a paper signup sheet, revisit the handwriting. Two people on your team may read an unfamiliar letter differently. If you can’t resolve it, leave a note and exclude the row from the sending file. There’s no need to create a second guess in the database."
      ],
      [
        "Review a cluster before changing it",
        "Suppose a spreadsheet contains 26 variants of a familiar provider’s name. Group the suggestions so you can see patterns, then review the rows against the source. If most came from one manually entered batch, check the rest of that batch for transcription issues. If a whole group uses the same company name, confirm the organization’s real domain with the appropriate contact before making any change.",
        "Make a working sheet with original address, proposed address, source and decision. Keep the original value even when you have a confirmed correction. It’s especially useful when the same account shows up again from an older system and you need to understand why it was changed."
      ],
      [
        "Verify the confirmed correction if it helps",
        "Use a new check when the corrected address is confirmed and its current setup matters to your next step. Carry the contact’s subscription state and suppressions into the new record. Changing the spelling should leave a visible history of the same contact, including any decision that already applied.",
        "Before an import, filter to rows with confirmation and check a few updated contacts end to end. Ask a teammate to review anything changed in bulk. A fast spreadsheet replacement can be hard to undo after it has spread into another platform. A small review now keeps both systems easier to maintain."
      ]
    ]
  },
  {
    "slug": "duplicate-email-addresses-and-plus-aliases",
    "category": "Preparing a list",
    "title": "Which duplicate addresses should you merge?",
    "intro": "Two copies of the same email can waste a list check. Two customers can also share an address while keeping separate accounts. Decide whether you’re cleaning addresses for a verification job or deciding which customer records belong together.",
    "sections": [
      [
        "Start with the way Mail Forge counts",
        "Within a job, Mail Forge removes repeated address strings without regard to case, so alex@example.com and ALEX@example.com are counted together. You can see source rows, unique addresses and the number of duplicates on the job page. Credit use follows the unique addresses in the selected check.",
        "That gives you one check for the shared string. Your original source can still have more than one row pointing to it. Preserve the identifiers and preferences attached to those rows so you can decide what to do afterward."
      ],
      [
        "Treat plus tags as part of the address",
        "Some providers support an address like alex+orders@example.com and route it to a mailbox associated with alex@example.com. Support and routing depend on the receiving system. Mail Forge recognizes a plus tag but leaves the address as provided when it counts distinct rows.",
        "A customer might use one tag for purchases and another for a club mailing list. Those tags are useful clues about how the person organized their mail. Removing them can make it harder to match records later, and assuming all providers route tags the same way can send mail somewhere unexpected."
      ],
      [
        "Separate customer records from the sending file",
        "Say two membership accounts were opened with a household email. The household may need both account histories kept. If the newsletter should reach that inbox once, build the sending list with one address and keep the membership records in the source system. Review conflicts such as one row showing an unsubscribe before you make the export.",
        "In another case, one person may have subscribed with an old alias and later updated it in their account. Use the confirmed change and account history to decide which address is current. A similarity in email spelling by itself gives too little information to merge customer records."
      ],
      [
        "Make the spreadsheet easy to inspect",
        "Keep an original-address column and a match column with whitespace trimmed and the address lowercased for joining the verification export. Group rows on the match column and inspect any group with different contact IDs or subscription states. Leave plus tags in the key. Review any alias consolidation as a separate decision with supporting evidence.",
        "Once you’ve finished, compare the count of unique checked addresses with the export and account for the number in your sending file. Confirm any duplicate addresses that remain are there for a deliberate reason. Save the logic or note it in the handoff. If you repeat the process next month, you’ll spend less time guessing which file and which rule produced the list."
      ]
    ]
  },
  {
    "slug": "prepare-email-csv-txt-xlsx",
    "category": "Preparing a list",
    "title": "Get your spreadsheet ready for an email check",
    "intro": "A workbook named Final Contacts can contain an old tab, three email columns, and rows someone hid last year. Spend a few minutes looking at what will actually go into the job. It’s much easier to catch a wrong column before the check than to explain it afterward.",
    "sections": [
      [
        "Save a copy with the context you’ll need",
        "Keep the original export with customer IDs, labels, signup sources and subscription preferences. Make a separate upload file with the addresses you intend to check. Mail Forge’s Full CSV returns verification fields, so save a way to connect them to the original contact records later.",
        "If there are several email fields, choose according to the job. For a newsletter, the subscribed address may live in a different field from billing. If you mix them on one sheet without a clear rule, you’ll make extra work for yourself when you decide which results to import."
      ],
      [
        "Pick a format that makes the choice visible",
        "CSV gives you a preview and a column selector. Use a clear heading such as email, and glance down the chosen column to make sure that each row actually contains an address. In XLSX, Mail Forge reads the first worksheet. Move the intended worksheet to the front in a copy or export that sheet as a CSV. TXT is useful for a plain list, and you can also paste addresses in Check emails.",
        "For example, a team’s workbook opens to an instructions tab and the actual subscribers live on a tab called Active. Export Active on its own. Check the first few rows and the last few before upload. That catches a surprising number of extra notes, test addresses and blank sections."
      ],
      [
        "Preview before you commit a large job",
        "Review the source and unique counts. Repeated addresses are deduplicated within a job without regard to case before credits are charged. Upload files can be up to 10 MB and jobs can contain up to 50,000 unique addresses. If the source count is far above what you expected, stop and inspect the file.",
        "For a first run on unfamiliar data, use a small set from the same export. Include a record with a known duplicate and one with a correction you can trace. Open the resulting report and check that you can match the addresses back to the source sheet. Fix the export process while the file is small."
      ],
      [
        "Make the return trip part of the plan",
        "Give the upload a name with the source and the date. When the job finishes, save the Full CSV next to the working file in a location your team can access. Join the results by address and retain your stable contact IDs. Keep a separate decision column for proposed changes and carry existing suppressions through to the final import.",
        "Before sending, spot-check the audience file itself. Confirm that it has the expected headers and counts. Then look at a handful of records from different parts of the sheet so a misplaced column or copied filter has somewhere to show up."
      ]
    ]
  },
  {
    "slug": "mx-spf-dmarc-email-checks",
    "category": "Reading results",
    "title": "What do MX, SPF and DMARC tell you about an address?",
    "intro": "These three short labels show up beside each other in a Mail Forge report. Start with the question you’re trying to answer. MX helps explain where a domain receives mail. SPF and DMARC describe published sending and authentication policy.",
    "sections": [
      [
        "MX describes a receiving route",
        "An MX record points mail systems toward a destination that handles incoming mail for a domain. There can be several records, and their priorities help determine which hosts are tried first. A null MX is a domain’s explicit declaration that it does not accept mail. Mail Forge reports usable MX findings and distinguishes lookup problems from a clear no-mail signal where it can.",
        "A company can have healthy MX records and still close an employee’s inbox. Think of a building that has a working reception desk even after someone moves offices. If you need evidence about the individual address, look at the mailbox finding from an Advanced result when one is available."
      ],
      [
        "SPF and DMARC address a different part of the trip",
        "SPF lets a domain publish which systems are allowed to send on its behalf for the identities SPF checks. DMARC uses the visible From domain along with SPF or DKIM alignment to evaluate a message and expresses the domain owner’s handling and reporting policy. On an address check, Mail Forge reports whether it found relevant DNS records for the checked domain.",
        "A published record tells you little about how a particular message was configured. If, for example, your newsletter platform is using a sending identity that doesn’t align with your From domain, the place to investigate is your own sending setup. Your recipient’s published SPF and DMARC belong to a different domain and a different question."
      ],
      [
        "Use patterns to narrow the investigation",
        "If one address unexpectedly shows no usable mail route, compare the spelling with the source. If a run of existing customers at the same company are affected, look for a common domain and check the timing. A transient DNS lookup issue calls for a different response from an explicit null MX. Use the reason codes and timestamp to distinguish them.",
        "If you see a sender-authentication rejection after a campaign, save the actual delivery reply and ask whoever maintains the sending service to inspect the message and its configuration. An address report can help you rule in questions about the recipient’s domain. The report can’t tell you how that campaign was authenticated."
      ],
      [
        "Keep the finding with the question it answers",
        "In your spreadsheet, save the domain finding with the source and the check date. If you follow up on the mailbox, capture the separate evidence you used for that decision. If a provider reports catch-all behavior, keep the address under review even when the domain’s records look healthy.",
        "When you communicate the result to a teammate, write “mail route found for the domain” or “address needs confirmation” as appropriate. That gives the next person a more precise place to start than a generic note saying the email was verified."
      ]
    ],
    "sources": [
      [
        "SMTP and MX records",
        "https://www.rfc-editor.org/rfc/rfc5321.html#section-5"
      ],
      [
        "Null MX",
        "https://www.rfc-editor.org/info/rfc7505/"
      ],
      [
        "SPF",
        "https://www.rfc-editor.org/info/rfc7208/"
      ],
      [
        "DMARC",
        "https://www.rfc-editor.org/info/rfc9989/"
      ]
    ]
  },
  {
    "slug": "join-email-verification-results-to-spreadsheet",
    "category": "Preparing a list",
    "title": "How to match your Mail Forge results back to your contacts",
    "intro": "The Full CSV has the verification findings. Your original spreadsheet has the subscription records and contact IDs. Put the two together before you change the list so you can tell who each row belongs to and why it is being kept, updated, or held.",
    "sections": [
      [
        "Start from the two original files",
        "Keep the unedited source export and download Full CSV when the job is complete. The report has the checked addresses and results across the job, including rows outside any filter you used on the site. It doesn’t carry over every column you uploaded.",
        "Make a working copy of the contact list with a blank area for the check fields. If you’re in Excel or Google Sheets, put the report in its own tab. Give both tabs clear names so a formula is easy to read when someone opens the workbook later."
      ],
      [
        "Use a match key you can inspect",
        "Add a key column for trimmed, lowercased addresses in both tables. In a typical spreadsheet, LOWER and TRIM can build that key from the address cell. Match the keys with an exact lookup, such as XLOOKUP where your spreadsheet supports it. Use a visible value such as “no match” for missing results so they don’t disappear into blank cells.",
        "Keep the original address in sight. Preserve plus tags, and skip using contact names as a match key. Two people with the same name are ordinary. Two rows with the same address may also represent different accounts, so keep the stable account IDs in your original table."
      ],
      [
        "Spot-check three kinds of rows",
        "First, find a unique address you recognize and confirm that the joined status agrees with the report. Next, choose a duplicated source address and check that its two contact rows both point to the expected result. Last, pick an unmatched row and figure out why it’s unmatched. It might have been outside the upload, or the key may still contain formatting you need to inspect.",
        "Bring over only the fields you’ll use for decision-making, such as status, reason_codes, mailbox_status, catch_all and checked_at. Keep the original report available for anything else. One working column can hold the disposition and another can say who confirmed it."
      ],
      [
        "Check your output the way the sending platform will see it",
        "Apply the contact platform’s subscriptions and suppressions after the join. Confirm the import file still has the expected IDs and addresses, and compare its row count with the audience you intended. Open it again after export, especially if you copied a filtered table. Spreadsheet tools can behave differently when hidden rows are involved.",
        "Write down where the source and report came from, when you ran the join, and which decisions still need confirmation. The next person can then work from the same evidence and keep rows with uncertain results out of the audience until somebody resolves them."
      ]
    ]
  },
  {
    "slug": "when-to-recheck-email-list",
    "category": "After you send",
    "title": "When is an old email check worth running again?",
    "intro": "You can usually answer this by looking at what changed since the last check. A customer just corrected their address. A company moved its mail. An old export turned up ahead of a newsletter. Each situation gives you a different reason to check again, and a different group of rows to start with.",
    "sections": [
      [
        "Start with a change you can point to",
        "A confirmed correction is the simplest case. Check the updated address if the next step depends on its current mail setup. A company moving its mail service may warrant a review of the addresses at that domain. If a list sat unused, compare it with your current subscriber records before deciding what’s worth checking.",
        "For example, a small association is preparing its first issue in nine months. A handful of members recently updated their details, and a group of old records lacks a reliable subscription history. The association can update the confirmed records, resolve who belongs in the audience, and decide which addresses in that audience are stale enough to check."
      ],
      [
        "Let a bounce point you toward the right work",
        "Read the response from the receiving system before paying for another check. An unknown-mailbox response points toward that address. A temporary service problem may clear on its own. An authentication rejection points back at how the message was sent. If the same reply affected several companies, look for something that changed on your end.",
        "When the problem is one address, investigate that row. If an office changed providers, group by domain and compare the old and new evidence. Making the scope match the problem saves credits and gives you a cleaner result to explain."
      ],
      [
        "Give inconclusive findings some room",
        "Receiving systems can be reluctant to identify individual mailboxes. A catch-all domain may continue accepting the same kind of query across both real and invented names. Running the same request twice in quick succession can produce the same uncertainty. Completed checks use credits even for inconclusive results.",
        "Write down what would change your decision before you retry. You might wait for the customer to confirm the address or wait until an announced mail migration is over. Sometimes a reply from an existing conversation tells you everything you need for the immediate task."
      ],
      [
        "Keep a dated trail",
        "Save the previous report and record the reason for the new check. Compare the tier, address string and reason codes so you can tell what actually changed. Simple can refresh format and domain findings, while Advanced can add current provider evidence about the mailbox if available.",
        "Carry subscription changes and suppressions forward while you work. When someone asks why only 42 addresses got a new check, show the rule you used and the date you applied it. That keeps future checks tied to a practical decision instead of a calendar reminder nobody can explain."
      ]
    ]
  },
  {
    "slug": "clean-list-before-platform-migration",
    "category": "Preparing a list",
    "title": "Moving email platforms? Bring your suppressions with you",
    "intro": "When you export a mailing list, the people you need to leave out can be as important as the people you plan to import. Before you switch platforms, find out where the old system keeps unsubscribes, complaints, bounces and other exclusions.",
    "sections": [
      [
        "Ask what each export contains",
        "Start with the active audience export. Get the suppression data through the platform’s normal export options and check whether exclusions are global or belong to a specific list. Keep the original files and write down when they were exported. If you have more than one audience, keep a record of the audience each export came from.",
        "A small shop might have separate audiences for orders and newsletters. A newsletter opt-out needs to survive the move without accidentally changing the destination for a customer’s order receipts. Use the new platform’s import instructions to map each preference to the right place."
      ],
      [
        "Check the addresses that are eligible",
        "Build the candidate audience from contacts whose subscription history supports the send. Apply the relevant exclusions before preparing the address file. If you use Mail Forge to check the candidate addresses, keep the dated Full CSV and match it back to the source records before making further decisions.",
        "A Passed finding has no bearing on whether someone subscribed. A row with a confirmed spelling correction also carries its previous preferences. Update the contact through your normal process and record the correction on the same account."
      ],
      [
        "Verify the import before using it",
        "If the destination offers an import preview, use it to compare counts and test a few examples. Pick a current subscriber, a known unsubscribe, and an address duplicated across two source lists. Check how their preferences landed. When the new platform accepts imported suppression lists, confirm those exclusions are active before scheduling a campaign.",
        "Keep a short record of the exports, the preferences you mapped and the counts the new platform reported. There’s usually a gap between the export and cutover. Check for changes in that window, including anyone who opted out on the old platform after you pulled the first files. Carry those changes over before you send."
      ]
    ]
  },
  {
    "slug": "review-email-bounces-by-domain",
    "category": "After you send",
    "title": "A lot of emails bounced at once. Where do you start?",
    "intro": "When a campaign comes back with a long list of failures, pull a few original delivery replies before touching the contacts. It’s easier to tell what changed when you can see which domains were affected and whether they all gave you the same answer.",
    "sections": [
      [
        "Build a short summary from the delivery log",
        "Export the failures with recipient, time, reply, and the sending platform’s current status. Group rows by recipient domain and put the number sent beside the number that failed if you have it. Twenty failures out of twenty at a single company look different from twenty among several thousand addresses across many domains.",
        "Within each group, compare the reply text. If it mentions sender authentication, message policy or rate limits, record that detail alongside the count. Keep the original response so the next person can see exactly what the receiving system reported."
      ],
      [
        "Follow the pattern",
        "If one organization deferred multiple messages and the replies share the same wording, check whether your platform is still handling retries. Follow that incident as a group. If several unrelated domains rejected the same message with a policy explanation, give your sending administrator an example from each domain and the details of the sending account.",
        "If replies identify separate unknown recipients, check those records and remove the affected addresses from the relevant send while you confirm any corrections. Compare the addresses with their source and any previous Mail Forge report. A past result can tell you when an address was checked and which tier was used."
      ],
      [
        "Give each person the piece they can resolve",
        "The person with customer records can investigate a misspelling or a changed contact. The person with access to the sending platform can read retries and correct its configuration. Put one group on each person’s list of actions, with the evidence and what a finished check looks like.",
        "For your follow-up, keep the confirmed invalid addresses separate from failures that cleared after a temporary deferral. If you broaden checks to related addresses, record why. In many cases the domain grouping will help you stop after a handful of fixes instead of cleaning every record again."
      ]
    ]
  },
  {
    "slug": "check-a-sample-before-bulk-verification",
    "category": "Preparing a list",
    "title": "Check a small sample before you upload the whole list",
    "intro": "A small verification job can answer questions about the file before you spend credits on thousands of rows. The trick is to include the sort of records that are likely to cause trouble, even if they make the sample look less tidy.",
    "sections": [
      [
        "Choose rows from across the export",
        "If the file combines several sources, take some rows from each. Include a known case-insensitive duplicate, a shared inbox that belongs on the list, and an address with a recent customer-confirmed change. Take rows from the start and end of the file if it was exported in batches.",
        "Keep the sample separate from the original file. Make a note of what you expect the counts to be and which columns the results need to match. If you need to test different columns, export them into separately named files so you can tell which preview you’re looking at."
      ],
      [
        "Run the same workflow at a smaller scale",
        "Check the sample using the tier you expect to use for the larger job. Preview the email column if you’re uploading CSV. Once the job finishes, compare source and unique counts with your notes, read the individual reasons, and download the Full CSV.",
        "Join the sample results back to your source. Look at a duplicate and a row you’re leaving on hold. If those two are hard to trace in a sample, work out the lookup and the review columns before committing the larger job. Check that the subscription preferences are visible on the same sheet."
      ],
      [
        "Use what the sample taught you",
        "If the check reveals a wrong column or an old tab, fix the source export and inspect it again. If it reveals a category you can handle with Simple, you can reserve Advanced for addresses where mailbox evidence would affect your decision. If you already checked the sample, excluding those addresses from the larger upload avoids checking them twice. Keep their first results with your source so you can join both reports later.",
        "A small sample will miss patterns that only appear elsewhere in the file. Read the full results after the bulk run and compare its totals with the sample. Use unusual differences to decide where to look more closely."
      ]
    ]
  },
  {
    "slug": "mailbox-change-staff-turnover",
    "category": "After you send",
    "title": "Your contact left the company. Who should get their email now?",
    "intro": "An address can still accept mail after the person leaves. The company may forward it to a teammate or retain the inbox for a while. Before you send something meant for that person, confirm who has taken over the relationship.",
    "sections": [
      [
        "Start with the relationship you can verify",
        "A change can first show up in a reply, a bounce, or an account review. Save the actual notice and mark the contact for review. If you regularly speak to another person at the organization, ask who should handle the work going forward. Use the channel you already know when the information is sensitive.",
        "If the message was an out-of-office notice, read it carefully. A holiday and a departure are different situations. A notice that names a substitute for one week provides a time-limited destination. Record that context so a temporary arrangement doesn’t become the permanent account contact by accident."
      ],
      [
        "Put the replacement in the right record",
        "When you receive an update from the organization, add it to the account with the area it covers. The new address might belong to a new finance contact, an account team, or a mailbox that receives invoices for everyone. Retain a record of the prior contact so old correspondence still makes sense.",
        "A mailing-list subscription belongs to the subscribed recipient. When a job changes hands, handle ongoing campaign subscriptions through the normal signup or preference process. For a service notice that belongs with the account, use the confirmed contact for that particular notice."
      ],
      [
        "Use verification where it can help",
        "Check a newly confirmed address if the spelling or mailbox finding affects what you do next. If the company accepts mail for arbitrary names, use the direct confirmation you already received to make the contact decision. For an address with an unresolved conflict, keep it in review and make clear who can settle it.",
        "After updating the source, check that the change reached the systems that actually send the message. Open the latest audience export or recipient picker and confirm it shows the right destination. One outdated CSV can undo a change that looks complete in the customer system."
      ]
    ]
  },
  {
    "slug": "build-email-list-review-queue",
    "category": "Reading results",
    "title": "What to put in a spreadsheet for the emails you’re unsure about",
    "intro": "A sheet full of rows marked Review is hard to hand to a coworker. Give each row a reason, the source, a person to follow up, and one action that would settle it. That lets two people work from the same report without treating every flagged address the same way.",
    "sections": [
      [
        "Start with the rows that have a decision pending",
        "Pull Review and Inconclusive rows from the Full CSV. Include failed rows if you need to investigate what happened. Keep the checked address, date, status and reasons. Join the result to the contact or signup record so the reviewer can see where the address came from.",
        "Add four columns for action, owner, due date and outcome. “Check address against the original form” is small enough to do. “Fix email” makes the reviewer figure out the problem all over again. For a catch-all from a known customer, the action may be to confirm the address during a conversation that’s already on the calendar."
      ],
      [
        "Make it possible to leave something unresolved",
        "Agree on a few outcomes such as confirmed, corrected, hold, and exclude. Give people room to explain what they found. Someone can clear a suspected typo with the original form while a teammate holds an address whose origin is still unknown. Neither row needs to be forced into a confident yes or no.",
        "For a group of addresses with the same domain problem, make a single investigation and reference it from the affected rows. When the result comes back, apply it only to rows where the explanation fits. Keep individual subscription and suppression decisions visible throughout."
      ],
      [
        "Close the loop in the source system",
        "Copy confirmed corrections back to the system that owns the contact. Keep the evidence or a link to it, and preserve subscription preferences. Before you assemble a sending file, apply the relevant exclusions and spot-check a few decisions against the source.",
        "Share the count of resolved and held rows with the team. A reviewer can then see what needs attention next time. If the same issue keeps returning, follow it back to the collection form or import job. Fixing a common source of bad records can save everyone a round of spreadsheet work."
      ]
    ]
  },
  {
    "slug": "fix-email-addresses-at-signup",
    "category": "Preparing a list",
    "title": "Catch email typos while someone is still on your signup form",
    "intro": "The person entering an address is often the only one who knows its exact spelling. Give them a chance to spot a mistake before they leave the page. That’s especially helpful on a phone, where an old autofill suggestion can slip through in one tap.",
    "sections": [
      [
        "Make the address easy to see and edit",
        "Use a clearly labeled email field and show validation feedback beside it. Keep the user’s entry in place when the form has another error. If you suggest a domain correction, let the person accept it or keep their original explicitly. Auto-replacing the domain can turn a typo suggestion into a new destination without anyone noticing.",
        "Try the form with a long address, a plus tag and a domain that isn’t a household name. If a valid address is rejected by your validation rules, people may need a way to correct the form’s judgment or reach support. Test autofill and keyboard behavior on a phone as well as on a desktop."
      ],
      [
        "Let people confirm when the relationship requires it",
        "A subscription confirmation can give a person a chance to show that they control the address and want the subscription. Design the confirmation step for your actual signup process. Give people a way to correct their address if the message went to a typo, and make the pending state clear in your own records.",
        "Verification and confirmation leave different evidence. A check looks at the address and mail setup. Confirmation records something the person actually did. Keep the signup source and any confirmation time where your team can retrieve them before a send."
      ],
      [
        "Learn from the addresses you clean later",
        "If a batch of returned mail or Mail Forge typo flags came from one form, try to reproduce how the rows arrived. A repeated error may trace to a paper form, a field that clears itself, or a staff import with misaligned columns. Look for the cause before doing a bulk replacement.",
        "After fixing the form, compare a later export with the earlier one. Look at confirmed corrections and where they came from. That gives you a way to tell whether the change helped and leaves future reviewers with fewer addresses that have to be reconstructed from old notes."
      ]
    ]
  }
]
JSON, true, 512, JSON_THROW_ON_ERROR);
    return $articles = array_merge($legacy, require __DIR__.'/article_library.php');
}

function mf_articles_hub(): string {
    $groups = [
        'Preparing a list' => 'preparing',
        'Reading results' => 'results',
        'Email authentication' => 'authentication',
        'Delivery troubleshooting' => 'troubleshooting',
        'Signup and customer email' => 'customer-email',
        'Mail operations' => 'operations',
        'After you send' => 'after-sending',
    ];
    $articles = mf_articles();
    ob_start(); ?>
    <div class="editorial-library">
        <div class="editorial-intro">
            <h1>Email verification and delivery guides</h1>
            <p>Prepare a mailing list, set up email authentication, troubleshoot delivery, or improve the emails your customers rely on.</p>
            <nav class="editorial-jump" aria-label="Article topics">
                <?php foreach ($groups as $label => $id): ?>
                    <a href="#<?=mf_e($id)?>"><?=mf_e($label)?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="editorial-feature">
            <div>
                <h2><a href="/how-to-clean-email-list/">Clean your email list before your next newsletter</a></h2>
                <p>Follow a small CSV from upload through the final sending file, with a practical example you can use with your own export.</p>
            </div>
            <a class="button" href="/how-to-clean-email-list/">Read the walkthrough <span aria-hidden="true">↗</span></a>
        </div>
        <p><a class="editorial-back" href="/free-tools/">Explore the free email and DNS tools →</a></p>
        <?php foreach ($groups as $label => $id): ?>
            <section class="editorial-group" aria-labelledby="<?=mf_e($id)?>">
                <h2 id="<?=mf_e($id)?>"><?=mf_e($label)?></h2>
                <div class="editorial-grid">
                    <?php foreach ($articles as $article): ?>
                        <?php if ($article['category'] !== $label) continue; ?>
                        <article class="editorial-card">
                            <h3><a href="/articles/<?=mf_e($article['slug'])?>/"><?=mf_e($article['title'])?></a></h3>
                            <p><?=mf_e($article['intro'])?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <?php return (string) ob_get_clean();
}

function mf_article_page(array $article): string {
    ob_start(); ?>
    <article class="editorial-reading">
        <header class="editorial-intro">
            <a class="editorial-back" href="/articles/">← All articles</a>
            <h1><?=mf_e($article['title'])?></h1>
            <?php if (isset($article['published'])): ?>
                <time datetime="<?=mf_e($article['published'])?>"><?=mf_e(gmdate('F j, Y', strtotime($article['published'].' UTC')))?></time>
            <?php endif; ?>
            <p><?=mf_e($article['intro'])?></p>
        </header>
        <div class="editorial-body">
            <?php foreach ($article['sections'] as $section): ?>
                <section>
                    <h2><?=mf_e($section[0])?></h2>
                    <?php foreach (array_slice($section, 1) as $paragraph): ?>
                        <p><?=mf_e($paragraph)?></p>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
            <?php if (!empty($article['sources'])): ?>
                <section>
                    <h2>References</h2>
                    <ul>
                        <?php foreach ($article['sources'] as [$label, $url]): ?>
                            <li><a href="<?=mf_e($url)?>"><?=mf_e($label)?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
            <nav class="editorial-related" aria-label="More Mail Forge guides">
                <?php if (isset($article['related'])): ?>
                    <?php
                    $related = $article['related'];
                    $slug = basename(trim($related, '/'));
                    $relatedTitle = mf_free_tools()[$slug]['title'] ?? null;
                    foreach (mf_articles() as $guide) {
                        if ($guide['slug'] === $slug) {
                            $relatedTitle = $guide['title'];
                            break;
                        }
                    }
                    ?>
                    <?php if ($relatedTitle !== null): ?><a href="<?=mf_e($related)?>"><?=mf_e($relatedTitle)?></a><?php endif; ?>
                <?php endif; ?>
                <a href="/how-to-clean-email-list/">Clean a list from start to finish</a>
                <a href="/methodology/">See what Mail Forge checks</a>
                <a href="/articles/">Browse all articles</a>
            </nav>
        </div>
    </article>
    <?php return (string) ob_get_clean();
}

function mf_changelog_page(): string {
    return <<<'HTML'
    <div class="editorial-reading release-notes">
        <header class="editorial-intro">
            <h1>Mail Forge changelog</h1><p data-forge-release="summary"><strong>Last updated</strong> December 27, 2026 · <strong>Current version</strong> 2.1</p>
        </header>
        <div class="editorial-body">
            <article id="2026-12-27" class="release-entry" aria-labelledby="release-2-1">
                <header><h2 id="release-2-1">Version 2.1</h2><time datetime="2026-12-27">December 27, 2026</time></header>
                <ul><li>Compare Simple and Advanced on a fictional list and download a sample CSV.</li>
                <li>Review column selection, skipped entries, duplicates and the exact credit cost before confirming a list.</li>
                <li>Added guidance on job progress, incomplete results, CSV filters, retention and deletion.</li></ul>
            </article>
            <article id="2026-12-11" class="release-entry" aria-labelledby="release-2-0">
                <header>
                    <h2 id="release-2-0">Version 2.0</h2>
                    <time datetime="2026-12-11">December 11, 2026</time>
                </header>
                <ul>
                    <li>Lowered starting prices to $1.49 for Simple Check and $2.99 for Advanced Check.</li>
                    <li>Expanded both check types to eight pay-as-you-go packs, from 1,000 to 1,000,000 credits. Purchased credits never expire.</li>
                    <li>Updated the <a href="/pricing/">pricing calculator</a> to compare packs for up to 1,000,000 addresses.</li>
                    <li>Expanded the <a href="/free-tools/">free tools directory</a> to 89 tools with search, eight categories, worked examples and related guides.</li>
                    <li>Added email design tools for HTML previews, signatures, CSS, accessibility and contrast.</li>
                    <li>Added campaign cost, ROI, list growth and A/B testing calculators plus a UTM link builder.</li>
                    <li>Added local EML viewing and conversion, MIME decoding, contact file conversion, header redaction and time zone conversion.</li>
                    <li>Added MTA-STS, TLS-RPT and Null MX generators, a DMARC simulator and a DNS comparison tool.</li>
                    <li>Added browser tools for list comparison, suppression removal, CSV preparation and domain counts.</li>
                    <li>Added SPF and DMARC builders, DKIM inspection, DMARC report analysis and DNS policy checks.</li>
                    <li>Added header and bounce analysis, delivery metrics, inbox previews and message formatting tools.</li>
                    <li>Added filtered CSV downloads for saved results.</li>
                    <li>Published 24 guides on email authentication, delivery troubleshooting, customer email, and mail operations.</li>
                </ul>
            </article>
            <article id="2026-11-24" class="release-entry" aria-labelledby="release-1-6">
                <header>
                    <h2 id="release-1-6">Version 1.6</h2>
                    <time datetime="2026-11-24">November 24, 2026</time>
                </header>
                <ul>
                    <li>Rebuilt the article library with smaller headlines, topic groups, and a reading layout that fits phones.</li>
                    <li>Rewrote and expanded 12 articles and the list-cleaning walkthrough, then published six new articles.</li>
                    <li>Improved mobile navigation, page spacing, and the shared footer across Mail Forge.</li>
                    <li>Moved the tablet menu clear of Live Feedback and added a Contact form in the bottom-right corner.</li>
                    <li>Added this changelog to the site footer.</li>
                </ul>
            </article>
            <article id="2026-08-24" class="release-entry" aria-labelledby="release-1-0">
                <header>
                    <h2 id="release-1-0">Version 1.0</h2>
                    <time datetime="2026-08-24">August 24, 2026</time>
                </header>
                <p>Initial launch of Mail Forge, with individual email checks and bulk list verification.</p>
            </article>
        </div>
    </div>
    HTML;
}
