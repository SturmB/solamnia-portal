---
status: accepted
---

# Leaving and Removal revoke access immediately and share the same cleanup

Leaving is a Member ending their own Membership. Removal is the Admin ending
someone else's. Both start the same process once confirmed. A directory
outage must never leave a compromised portal account usable, and a failed
cleanup must never give the next person someone's account.

This supersedes the LLDAP-first ordering and failure behavior in
[ADR-0008](0008-portal-is-the-member-self-service-identity-front.md#leaving-deletes-from-lldap-first).
Its other decisions stand, including the current-password check for Leaving
and the protection of the sole Admin.

## End access first

The Admin confirms Removal by checking the Member's name, email and username,
typing the username and supplying the Admin's own current password. The Admin
cannot remove themselves. There is no grace period or undo. A return requires
a new Invite.

Record the departure durably, block portal access and invalidate all portal
sessions immediately. Start revoking directory access, Authelia sessions and
access to each connected service. Keep the portal block in place through
failures. Otherwise a stale SSO session or the just-in-time provisioning in
[ADR-0004](0004-membership-is-an-lldap-group.md) could recreate the account.

Record the chosen username at Invite acceptance so the Admin can remove a
Member before their first sign-in. The first verified SSO login still binds
the OIDC subject. Verify identity before destructive work. If ownership is
unclear, send that step to the Admin and continue independent revocations.

## Finish cleanup across services

Track each service separately. Retry temporary failures a bounded number of
times. Alert the Admin via Pushover immediately when access needs manual
revocation, and when other retries run out. Filament shows outstanding work,
instructions, retries and explicit confirmation of manual steps. A retry
must remain tied to the original identity even if a username changes hands.

The initial scope covers LLDAP, Authelia, the portal, Newsletter enrollment,
Plex, Mealie, Calibre-Web Automated and Audiobookshelf. Verify what each
deployed service supports. Remove the portal account and Subscriber enrollment
while preserving the information needed to finish cleanup and review retained
data. A directory deletion alone cannot prove that other sessions have ended.

## Keep shared contributions and review personal data

Shared recipes, ebooks and audiobooks stay available to Members. Transfer
ownership to a dedicated Solamnia service account where supported. Sharing
a contribution does not give a future holder of the username ownership of it.

Keep personal data such as bookmarks and listening progress private for at
least one year from departure unless the former Member contacts the Admin
for earlier deletion. Shared contributions are excluded by default. At one
year, notify the Admin to decide whether to retain or delete the data.
The review date never triggers automatic deletion.

Email a confirmation after Leaving. For Removal, the Admin can turn off the
default notification or add a personal message. Both emails explain retention,
shared contributions and how to request earlier deletion.

## Release a username only when safe

Reserve the username while cleanup is incomplete or any service could still
associate a new holder with the old identity, access or private data. Check
Authelia's subject mapping as well as the directory and service accounts.
Once cleanup is complete and retained data is safely separate, release the
name even if the review date is still months away. A fixed waiting period
cannot establish that separation. Permanent retirement would also block names
that are safe to reuse.

When issuing a new Invite, the Admin can explicitly approve restoration for
a verified returning Member where services support it. They may reclaim their
old username if it is still available to them. Matching a username or email
alone never authorizes restoration.
