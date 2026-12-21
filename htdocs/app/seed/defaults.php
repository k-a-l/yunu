<?php
/**
 * Default content — used to seed the database on first run, and as the fallback the
 * public site renders from if the database is ever unreachable.
 * Only facts the owner provided: content creator, social media for a few organizations,
 * self-driven, and her three social profiles. Nothing invented.
 */
defined('YD') || exit;

return [
    'settings' => [
        'identity' => [
            'displayName' => 'Yuneesha Dhungana',
            'firstName'   => 'Yuneesha',
            'lastName'    => 'Dhungana',
            'alsoKnownAs' => 'Yunisha Dhungana',
            'roles'       => ['Content Creator', 'Social Media'],
            'tagline'     => 'Elegance in every frame. A story in every moment.',
        ],

        'content' => [
            'hero' => [
                'eyebrow'      => 'Hello, lovely — I’m',
                'introTagline' => 'Elegance in every frame.',
                'quoteA'       => 'Some people don’t need a spotlight.',
                'quoteB'       => 'They naturally become one.',
                'sub'          => 'A collection of moments, memories, and expressions.',
                'ctaPrimary'   => 'See her moments',
                'ctaSecondary' => 'Say hi',
                'cover'        => 'In marigold season',
            ],
            'phrases' => [
                'A little world of her own',
                'Beauty beyond the ordinary',
                'Moments that become memories',
                'Grace, naturally',
                'The art of being yourself',
            ],
            'about' => [
                'eyebrow' => 'A portrait in words',
                'title'   => 'Beyond the *frame.*',
                'body'    => 'Every photograph captures a moment, but some moments reveal something more. A personality, a feeling, a little glimpse of individuality.',
                'bodyEnd' => 'This is a collection of those moments.',
                'facts'   => [
                    ['label' => 'Name', 'value' => 'Yuneesha Dhungana'],
                    ['label' => 'Also written', 'value' => 'Yunisha Dhungana'],
                    ['label' => 'Craft', 'value' => 'Content creation'],
                    ['label' => 'Experience', 'value' => 'Social media for organizations'],
                    ['label' => 'Spirit', 'value' => 'Self-driven'],
                ],
            ],
            'craft' => [
                'kicker' => 'Work & spirit',
                'titleA' => 'In front of the lens.',
                'titleB' => 'Behind the feed.',
                'intro'  => 'A self-driven content creator — at home in front of the camera, and experienced in what happens after the photo is taken.',
                'items'  => [
                    ['emoji' => '📸', 'title' => 'Content Creator', 'desc' => 'Turning everyday moments into stories worth sharing — thoughtful visuals, honest captions and a voice that is entirely her own.'],
                    ['emoji' => '💬', 'title' => 'Social Media Management', 'desc' => 'Has handled social media for a few organizations — from planning posts to shaping how each one speaks and shows up online.'],
                    ['emoji' => '✨', 'title' => 'Self-Driven', 'desc' => 'Ideas start with her, and she sees them through — curious, independent and always creating.'],
                ],
            ],
            'gallery' => [
                'title' => 'Moments of *her.*',
                'intro' => 'Portraits, celebrations and quiet in-betweens — a few favorite frames, gathered in one place. Tap any photograph to see it in full.',
            ],
            'story' => [
                'lineA'   => 'Not every beautiful thing',
                'lineB'   => 'needs an explanation.',
                'caption' => 'Where the lake meets the sky',
            ],
            'social' => [
                'title' => 'Find me *elsewhere.*',
                'intro' => 'New moments, stories and everyday frames. Tap a card to visit a profile — or scan its code with your phone’s camera.',
            ],
            'note' => [
                'title'  => 'Leave a little *note.*',
                'intro'  => 'Say something kind — it goes straight to her inbox.',
                'button' => 'Send with love',
                'thanks' => 'Sent! Thank you for the kindness. 💕',
            ],
            'footer' => [
                'kicker' => 'Fin — for now',
                'thanks' => 'Thank you for *being here.*',
            ],
        ],

        // Which photo (by uid) appears where. Missing or hidden photos fall back gracefully.
        'slots' => [
            'hero'         => 'marigold',
            'aboutMain'    => 'blush',
            'aboutSupport' => 'monochrome',
            'story'        => 'lake',
            'craft'        => ['sunlit', 'candles', 'lake'],
        ],

        'categories' => [
            ['id' => 'portraits', 'label' => 'Portraits'],
            ['id' => 'moments', 'label' => 'Moments'],
            ['id' => 'memories', 'label' => 'Memories'],
            ['id' => 'favorites', 'label' => 'Favorites'],
        ],

        'seo' => [
            'title'       => 'Yuneesha Dhungana | Personal Portfolio',
            'description' => 'A visual collection of portraits, moments, and memories of Yuneesha (Yunisha) Dhungana — content creator. Elegance in every frame. A story in every moment.',
            'keywords'    => 'Yuneesha Dhungana, Yunisha Dhungana, content creator, social media, portfolio, portraits',
            'ogTitle'     => 'Yuneesha Dhungana — Elegance in every frame',
            'ogImage'     => 'assets/images/og-image.jpg',
            'indexable'   => true,
        ],

        'design' => [
            'template'     => 'blossom',
            'moodSwitcher' => true,
            'motion'       => 'full',     // full | calm | off
            'templates'    => [],         // per-mood overrides saved from the dashboard
        ],

        'companion' => [
            'enabled'      => true,
            'name'         => 'Yunu',
            'avatar'       => 'mochi',    // mochi | kitty | cloud
            'persona'      => 'sweet',    // sweet | playful | elegant
            'greeting'     => 'Hi! I’m {name} 🍓 Yuneesha’s little helper. Ask me anything about her or this site!', // {name} = the bot's name
            'provider'     => 'pollinations', // pollinations | key | offline
            'keyId'        => 0,
            'fallback'     => true,       // try Pollinations, then the built-in brain
            'knowledge'    => '',
            'quickReplies' => ['Who is Yuneesha?', 'What does she do?', 'Where can I follow her?', 'Tell me something sweet'],
            'voice'        => ['enabled' => true, 'autoSpeak' => false, 'pitch' => 1.25, 'rate' => 1.0, 'listen' => true],
            'limitPerHour' => 40,
        ],

        'protection' => [
            'rightClick' => true,
            'drag'       => true,
            'longPress'  => true,
            'keyboard'   => true,
            'print'      => true,
            'shield'     => true,
            'message'    => 'These photos belong to Yuneesha 💕 Please don’t copy them.',
            'watermark'  => ['enabled' => false, 'opacity' => 0.4, 'position' => 'br', 'scale' => 0.24],
        ],

        'crawlers' => [
            'blockAi' => true,
            'extra'   => '',
        ],

        'securitytxt' => [
            'contact'   => '',            // empty = this site's /contact note form
            'languages' => 'en, ne',
            'policy'    => '',
        ],

        'notes' => [
            'enabled' => true,
        ],

        // Hearts on photos and one for the whole site; counts can be changed in the dashboard.
        'likes' => [
            'enabled'    => true,   // older master switch (both kinds); kept for saved settings
            'photos'     => true,   // a heart on every photo (and double-tap to like)
            'site'       => true,   // one heart for the whole page
            'showCounts' => true,
            'demo'       => true,   // a one-time "tap to like" hint for first-time visitors
        ],

        // Collaborations with companies: the section on the site and the flash cards.
        'collabs' => [
            'enabled'    => true,
            'kicker'     => 'Collaborations',
            'title'      => 'Brands I’ve *worked with*',
            'intro'      => 'Companies I’ve collaborated with and the products I share. Tap one to see everything.',
            'disclosure' => 'Some links are referral links from the brands.',
            'place'      => 'end',        // top | hero | gallery | end (Collabs::PLACES)
            'products'   => 'featured',   // featured | all | none: products listed under the companies
            'picksTitle' => '',           // heading over those products ('' = Featured picks / Products)
            // Pop-ups for promoted (★) companies and products (everything visible while nothing
            // is promoted), in three designs that can each be switched on. mode: timed (moves on
            // by itself every `seconds`, with Skip) | stay (no timer, closed with ×); show: all |
            // brands (partnership tiles) | products; frequency: every | session | day | week;
            // delay in seconds after the page opens (0 = right away).
            'flash' => [
                'from'    => '',          // Y-m-d, optional, for all designs
                'to'      => '',
                'max'     => 5,           // items at most
                'stories' => ['enabled' => false, 'mode' => 'timed', 'seconds' => 6, 'delay' => 1, 'frequency' => 'session', 'show' => 'all'],
                'popup'   => ['enabled' => false, 'mode' => 'stay', 'seconds' => 8, 'delay' => 1, 'frequency' => 'session', 'show' => 'all'],
                'tile'    => ['enabled' => false, 'mode' => 'timed', 'seconds' => 7, 'delay' => 2, 'frequency' => 'session', 'show' => 'brands', 'side' => 'left'],
            ],
        ],

        // The Contact panel in every theme's menu. Empty email = not shown.
        'contact' => [
            'email' => '',
        ],

        // Install as an app (PWA) + offline mode. Empty names fall back to the identity.
        'pwa' => [
            'enabled'       => true,
            'installButton' => true,
            'name'          => '',
            'shortName'     => '',
        ],

        // Outgoing email for password resets (Dashboard → Email). The password is stored encrypted.
        'mail' => [
            'host' => '', 'port' => 587, 'secure' => 'tls', 'username' => '', 'password' => '', 'fromEmail' => '', 'fromName' => '',
        ],
    ],

    'socials' => [
        ['platform' => 'facebook', 'label' => 'Facebook', 'handle' => 'yunisha.dhungana.7', 'url' => 'https://www.facebook.com/yunisha.dhungana.7', 'line' => 'Say hello, and stay in touch', 'featured' => 0],
        ['platform' => 'instagram', 'label' => 'Instagram', 'handle' => '@___yunisha.d', 'url' => 'https://www.instagram.com/___yunisha.d', 'line' => 'Moments, as they happen', 'featured' => 1],
        ['platform' => 'tiktok', 'label' => 'TikTok', 'handle' => '@__yunisha.d', 'url' => 'https://www.tiktok.com/@__yunisha.d', 'line' => 'Little stories, in motion', 'featured' => 0],
    ],

    'photos' => require __DIR__ . '/photos.php',
];
