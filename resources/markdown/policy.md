# Privacy

Ad-supported businesses often track a lot of information about you to better serve advertisers. ActKind.online isn’t
like that. We have no ads and the business model is a simple donation based service where you give to help support this
community. We only collect enough information to run ActKind.online.

This help page outlines what kind of data is used by each major component of ActKind.online. It will be routinely
updated and the version history for the entire help site is available on GitHub.

## ActKind.online platform

You register with a name, email address, username. We store this information in a database on the ActKind.online
servers. We send email to your address such as donation receipts or other occasional notifications. If you do not upload
a profile photo, we use a hash of your email address to look up a profile photo on Gravatar.com if you have provided one
there.

ActKind.online does store a hash of your password so we can never recover it or send
it to you, all you will be able to do is to reset it. How the password is hashed may change as the standard for this
practice changes. There are also tokens on your account that may be used with third-party apps. We
use cookies to keep track of when you are signed in to ActKind.online.

Your time zone and IP address are sent from a web browser when visiting ActKind.online. We store the time zone with your
account and use it to adjust all the post times to your local time. We use the IP address to rate-limit a client when
there are too many requests in a short time period.

We use Laravel Nightwatch to monitor errors and performance, and our hosting provider, Laravel Cloud, keeps server
logs. These record requests to ActKind.online, including your IP address, browser type and country. When you are signed
in, the monitoring records also include your name, email address and account ID. We use this information only to run,
secure and fix the service.

ActKind.online does not currently collect or store your location. Adding a location to an act of kindness is a possible
future feature. If we add it, it will be optional: we will only store a location you explicitly provide, never one
worked out from your IP address or other sources. We expect to `fuzz` how it is displayed, depending on who is viewing
it and the privacy level you choose for that post, and we are looking at ways of gradually degrading its detail as time
goes by. We will update this policy before any such feature is released.

You can delete your account at any time, from your profile settings or the app. You choose whether the acts you have
entered, your comments and likes are deleted with it, or kept without your name. An account with a moderation record
(it has been reported, suspended or closed) is kept as evidence; email community@ActKind.online to ask for it to be
deleted.

If an account is closed for abuse, or deleted while it has been suspended or had reports upheld, we keep a scrambled
(keyed hash) form of its email address, the reason, the date and who invited it, so that the person cannot simply join
again. We do not keep their name or anything they posted in that record, and it is removed after two years.

We are planning on providing tools that you can use to download any information related to your account.

## Credit cards

ActKind.online uses Stripe for credit card processing. Credit card information is sent directly from your web browser to
Stripe. ActKind.online does not see or store your credit card number.

Stripe manages your billing information, including name, zip code, credit card number, and expiration date. Your
ActKind.online email address and username are stored on Stripe for sending receipt emails, and so that we can look up
your account to confirm or update something about your donations, usually from a support request, or to thank you for
helping to support us.
