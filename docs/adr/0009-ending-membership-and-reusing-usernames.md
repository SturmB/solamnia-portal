---
status: accepted
---

# Leaving and Removal block portal access immediately and share the same cleanup

Leaving is a Member ending their own Membership. Removal is the Admin ending
someone else's. Both start the same process once confirmed. A directory
outage must never leave a compromised portal account usable, and a failed
cleanup must never give the next person someone's account.

This supersedes the LLDAP-first ordering and failure behavior in
[ADR-0008](0008-portal-is-the-member-self-service-identity-front.md#leaving-deletes-from-lldap-first).
Its other decisions stand, including the current-password check for Leaving
and the protection of the sole Admin.

## Amendment (2026-12-26): manual cleanup across services

We expect few departures in a homelab of about a dozen people. The portal
handles access it controls and keeps a short checklist for the Admin to
finish the rest. Maintaining an integration and retry workflow for each
service would cost more than doing those steps by hand. We can automate
individual steps later if they become tedious.

## End access first

The Admin confirms Removal by checking the Member's name, email and username,
typing the username and supplying the Admin's own current password. The Admin
cannot remove themselves. There is no grace period or undo. A return requires
a new Invite.

On confirmation, record the departure, block portal access immediately and
invalidate all portal sessions and remembered logins. Do this before destructive
work or external cleanup. Keep the block in place through failures. Otherwise
a stale SSO session or the just-in-time provisioning in
[ADR-0004](0004-membership-is-an-lldap-group.md) could recreate the account.
Pending work, such as a queued Plex invitation, must not grant access again.

Keep one Departure per ended Membership, not per username. Record when and
how Membership ended and only the identity details needed to enforce the
block, finish cleanup and review retained data after the portal account is
gone. Repeated confirmation refers to the same Departure.

## Verify the directory entry before deleting it

Invite acceptance records the chosen username (#143). The first verified
SSO login binds the OIDC subject, but the Admin can remove a Member before
then. The Mailchimp import created only Subscribers; launch activation
(#154) uses the same Invite flow. There is no legacy Member roster to
reconstruct from historical Invites.

Look up the recorded username in LLDAP. Delete only if the returned ID
matches that username and the email matches the Departure email ignoring
case. For example, an interrupted email change could leave the directory
and portal with different addresses. A missing username, a mismatch or
a failed lookup leaves that step for Admin review. A confirmed absence
means there is no directory entry to delete. None of these outcomes delays
the portal block or independent cleanup.

## Finish cleanup across services

The portal removes the local account and Subscriber enrollment and attempts
LLDAP cleanup when it can verify ownership. Directory deletion alone cannot
prove that other sessions have ended.

Alert the Admin immediately via Pushover when access needs manual revocation.
Keep outstanding steps visible in an Admin-only Filament checklist even if
the alert fails. Include failed or uncertain LLDAP cleanup, Authelia sessions,
Plex shares and pending invitations, Mealie, Calibre-Web Automated and
Audiobookshelf. Verify instructions against the deployed services. The Admin
checks the original identity, revokes access and confirms each step. Show
what remains open separately from the portal block. No automatic retries
or new service integrations are required.

Plex shares can predate the portal and use a different email. Verify the
actual Plex account before revoking a share, even if the portal never sent
a Plex invitation. If unsure, confirm the Plex username privately or leave
the step open. The portal email alone is not proof of ownership.

## Keep shared contributions and review personal data

Shared recipes, ebooks and audiobooks stay available to Members. Transfer
ownership to a dedicated Solamnia service account where supported. Sharing
a contribution does not give a future holder of the username ownership of it.

Keep personal data such as bookmarks and listening progress private for at
least one year from departure unless the former Member contacts the Admin
for earlier deletion. Shared contributions are excluded by default. At one
year, the Admin manually reviews what to retain or delete. Handle verified
early deletion requests manually too. The review date never triggers
automatic deletion. Reminders and dedicated review tooling are deferred.

Email a standard confirmation after Leaving. For Removal, notify by default
unless the Admin opts out. Explain retention, shared contributions and how
to request earlier deletion without claiming all service access has ended.

## Release a username only when safe

Reserve the username while cleanup is incomplete or any service could still
associate a new holder with the old identity, access or private data. Check
Authelia's subject mapping as well as the directory and service accounts.
The Admin releases the name only after verifying that cleanup is complete
and retained data is safely separate. Neither checking off tasks nor waiting
a year proves that separation. A safe name need not wait for the data review.

A returning Member starts fresh with a new Invite. Restoring personal data
is deferred. A matching username or email never grants access to old data.
