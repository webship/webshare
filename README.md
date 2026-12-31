# Webshare Module

Enabling effortless content sharing on popular social media platforms. It provides users with customizable share buttons for networks like Facebook, X, LinkedIn, and more, helping you amplify your content's reach with ease.

With an intuitive setup, the Webshare module allows site administrators to customize button design, placement, and behavior, ensuring seamless alignment with your website’s branding and user experience.

Key Features:

* Seamless integration with major social platforms.
* Customizable, responsive button styles.
* Flexible placement options, including inline or floating buttons.
* Optional analytics to track sharing activity and performance.

The Webshare module is perfect for blogs, news sites, and any content-driven website looking to boost audience engagement and increase social media visibility effortlessly.


## Networks

Main row, in this order: LinkedIn, X, Bluesky, Reddit, Hacker News, Mastodon, Email and Copy link. Behind the More button: Facebook, WhatsApp, Telegram and Threads. Plain share links only, no third-party scripts.

On phones that can share (the Web Share API), the bar shows a Share button first that opens the device share sheet, with LinkedIn, X and Copy link next to it.

The default list and order live in `WebshareService::defaultPlatforms()`. On a site, change the order, switch networks on and off, and pick the More and phone platforms at Administration » Configuration » Web services » Webshare.

## Display

The Webshare block has a Display setting:

* Floating bar: on the edge of the window on wide screens, at the bottom of the screen on phones.
* Share button: opens a menu of the links, or the device share sheet on phones.
* Row of buttons where the block is placed.

## Icons

The Reddit, Telegram, Bluesky, Threads and Mastodon glyphs come from [Simple Icons](https://simpleicons.org/) (CC0 1.0), set on a tile in the brand colour. The Hacker News and Email icons are drawn for this module and released with it under GPL-2.0-or-later.
